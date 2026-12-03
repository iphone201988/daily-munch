<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Post_like;
use App\Models\Post_comments;
use App\Models\User;
use App\Models\Follow;
use App\Models\Feeling;
use Illuminate\Support\Facades\DB;

class FriendPostService
{
    /**
     * Get paginated friend posts
     */
    public function friendsPost($authId, $limit)
    {
        $friendPosts = $this->fetchFriendPostsQuery($authId, $limit);
        return $this->hydrateFeedRelationships($friendPosts, $authId);
    }

    /**
     * Get paginated list of followers and followings based on search
     */
    public function followerFollowings($authId, $search, $limit)
    {
        $followerFollowings = $this->fetchFollowerFollowingsQuery($authId, $search, $limit);
        return $this->hydrateFollowStatus($followerFollowings, $authId);
    }

    // ====================================================================================
    // PRIVATE HELPER FUNCTIONS
    // ====================================================================================

    /**
     * Core DB query for fetching friend posts
     */
    private function fetchFriendPostsQuery($authId, $limit)
    {
        return Post::join('follows', 'follows.followed_user_id', '=', 'posts.user_id')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->where('follows.user_id', $authId)
            ->where('follows.follow_status', 1)
            ->where('users.is_hide_friend_activity', 1)
            ->where('users.undiscoverable', 1)
            ->with(['post_media', 'post_user' => function ($query) {
                $query->select(['id', 'name', 'username', 'profile', 'post_comment_permission', 'post_like_permission']);
            }])
            ->select('posts.*')
            ->orderBy('posts.id', 'desc')
            ->paginate($limit);
    }

    /**
     * Bulk fetch relationships for feed to eradicate N+1 loop
     */
    private function hydrateFeedRelationships($friendPosts, $authId)
    {
        $postIds = $friendPosts->pluck('id')->toArray();
        $userIds = $friendPosts->pluck('user_id')->unique()->toArray();
        $feelingIds = $friendPosts->pluck('feeling_before')->merge($friendPosts->pluck('feeling_after'))->filter()->unique()->toArray();

        $follows = Follow::where('user_id', $authId)->whereIn('followed_user_id', $userIds)->get()->keyBy('followed_user_id');
        $feelings = Feeling::whereIn('id', $feelingIds)->pluck('name', 'id');
        
        $likesCount = Post_like::select('post_id', DB::raw('count(*) as total'))->whereIn('post_id', $postIds)->groupBy('post_id')->pluck('total', 'post_id');
        $commentsCount = Post_comments::select('post_id', DB::raw('count(*) as total'))->whereIn('post_id', $postIds)->groupBy('post_id')->pluck('total', 'post_id');
        $userLikes = Post_like::where('user_id', $authId)->whereIn('post_id', $postIds)->pluck('post_id')->toArray();
        
        $latestLikes = DB::table('post_likes')
            ->select('post_likes.post_id', 'users.username', 'post_likes.id')
            ->join('users', 'post_likes.user_id', '=', 'users.id')
            ->whereIn('post_likes.post_id', $postIds)
            ->whereIn('post_likes.id', function($query) use ($postIds) {
                $query->select(DB::raw('MAX(id)'))
                      ->from('post_likes')
                      ->whereIn('post_id', $postIds)
                      ->groupBy('post_id');
            })
            ->get()
            ->keyBy('post_id');

        $friendPosts->getCollection()->transform(function ($post) use ($follows, $feelings, $likesCount, $commentsCount, $userLikes, $latestLikes) {
            $post->is_follow = $this->resolveFollowStatus($follows, $post->user_id);
            
            $post->feeling_before_name = $feelings->get($post->feeling_before, null);
            $post->feeling_after_name = $feelings->get($post->feeling_after, null);

            $totalLikes = $likesCount->get($post->id, 0);
            $post->total_post_likes = $totalLikes;
            $post->total_post_comments = $commentsCount->get($post->id, 0);
            $post->is_liked = in_array($post->id, $userLikes) ? 1 : 0;
            $post->liked_message = $this->buildLikedMessage($totalLikes, $latestLikes->get($post->id));

            if ($post->post_user) {
                $post->post_comment_permission = $post->post_user->post_comment_permission;
                $post->post_like_permission = $post->post_user->post_like_permission;
            }

            $post->timeAgo = $post->created_at->diffForHumans();
            return $post;
        });

        return $friendPosts;
    }

    /**
     * Core DB query for followers/followings search
     */
    private function fetchFollowerFollowingsQuery($authId, $search, $limit)
    {
        return Follow::join('users as U', function() {})
            ->whereRaw('(CASE
                    WHEN user_id = ' . $authId . ' THEN followed_user_id = U.id
                    WHEN followed_user_id = ' . $authId . ' THEN user_id = U.id
                    END )' )
            ->select('follows.*', 'U.name', 'U.username', 'U.profile')
            ->where(function ($query) use ($authId) {
                $query->where('user_id', "=",  $authId);
                $query->orWhere('followed_user_id', "=",  $authId);
            })
            ->where('U.username', 'like', "%$search%")
            ->where('follows.follow_status', 1)
            ->where('U.is_hide_friend_activity', 1)
            ->where('U.undiscoverable', 1)
            ->paginate($limit);
    }

    /**
     * Hydrate reciprocal follow status for searches
     */
    private function hydrateFollowStatus($followerFollowings, $authId)
    {
        $userIds = $followerFollowings->pluck('followed_user_id')->unique()->toArray();
        $isFollowMap = Follow::where('user_id', $authId)->whereIn('followed_user_id', $userIds)->get()->keyBy('followed_user_id');
        $isFollowingMap = Follow::where('followed_user_id', $authId)->whereIn('user_id', $userIds)->get()->keyBy('user_id');

        $followerFollowings->getCollection()->transform(function ($item) use ($isFollowMap, $isFollowingMap) {
            $item->is_follow = $this->resolveFollowStatus($isFollowMap, $item->followed_user_id);
            $item->is_following = $this->resolveFollowStatus($isFollowingMap, $item->followed_user_id);
            return $item;
        });

        return $followerFollowings;
    }

    private function resolveFollowStatus($map, $userId)
    {
        $f = $map->get($userId);
        return $f ? $f->follow_status : 0;
    }

    private function buildLikedMessage($totalLikes, $latest)
    {
        if ($totalLikes == 0) {
            return "No one liked the post";
        } elseif ($totalLikes == 1) {
            return "liked by " . ($latest ? $latest->username : "");
        }
        return "liked by " . ($latest ? $latest->username : "") . " and " . ($totalLikes - 1) . " others.";
    }
}
