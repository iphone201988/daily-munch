<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Post_media;
use App\Models\Post_like;
use App\Models\Post_comments;
use App\Models\Follow;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PostService
{
    /**
     * Get a specific user's posts.
     */
    public function getUserPosts($userId, $limit, $authId)
    {
        $followRecord   = Follow::where(['user_id' => $authId, 'followed_user_id' => $userId])->first();
        $isFollowStatus = $followRecord ? $followRecord->follow_status : 0;
        $postUser       = User::find($userId);

        if (!$postUser) {
            throw new \Exception("User not found.", 404);
        }

        $posts = $this->applyPostAggregates(
            Post::where('user_id', $userId)
                ->where('posts.is_active', 1)
                ->with(['post_media']),
            $authId
        )
            ->orderBy('id', 'desc')
            ->paginate($limit);

        // Map the aggregates so the Resource can format them natively
        $posts->getCollection()->transform(function ($post) use ($isFollowStatus, $postUser) {
            $post->is_follow = $isFollowStatus;
            return $this->hydratePostMeta($post, $postUser);
        });

        return $posts;
    }

    /**
     * Get global feed posts.
     */
    public function getGlobalPosts($limit, $user, $authId)
    {
        $posts = $this->fetchGlobalPostsQuery($limit, $user, $authId);

        // Preload follow statuses and latest likes for all posts in this feed to avoid N+1 inside loop
        $userIds = $posts->pluck('user_id')->unique();
        $follows = Follow::where('user_id', $authId)->whereIn('followed_user_id', $userIds)->pluck('follow_status', 'followed_user_id');

        $postIds = $posts->pluck('id');
        $latestLikes = $postIds->isNotEmpty()
            ? Post_like::select('post_likes.post_id', 'users.username')
                ->leftJoin('users', 'post_likes.user_id', '=', 'users.id')
                ->whereIn('post_likes.id', function ($query) use ($postIds) {
                    $query->select(DB::raw('MAX(id)'))
                        ->from('post_likes')
                        ->whereIn('post_id', $postIds)
                        ->groupBy('post_id');
                })
                ->pluck('username', 'post_id')
            : collect();

        $posts->getCollection()->transform(function ($post) use ($follows, $latestLikes) {
            return $this->formatGlobalPostItem($post, $follows, $latestLikes);
        });

        return $posts;
    }

    public function createPost(array $data, $mediaFiles, $videoFiles, $thumbnails, $authId)
    {
        DB::beginTransaction();

        $send_post = new Post();
        $send_post->user_id = $authId;

        if (isset($data['title'])) {
            $send_post->title = strip_tags($data['title']);
        }
        if (isset($data['description'])) {
            $send_post->description = strip_tags($data['description']);
        }

        $send_post->feeling_before = $data['feeling_before'];
        $send_post->feeling_after = $data['feeling_after'];

        if (isset($data['feeling_before_info'])) {
            $send_post->feeling_before_info = strip_tags($data['feeling_before_info']);
        }
        if (isset($data['feeling_after_info'])) {
            $send_post->feeling_after_info = strip_tags($data['feeling_after_info']);
        }

        if (!$send_post->save()) {
            DB::rollBack();
            throw new \Exception("Post not uploaded successfully!", 400);
        }

        $this->handleMediaUploads($send_post->id, $mediaFiles, $videoFiles, $thumbnails);

        DB::commit();
        return true;
    }

    public function updatePost($postId, array $data, $mediaIds, $mediaFiles, $videoFiles, $thumbnails, $authId)
    {
        $getPost = Post::find($postId);

        if (!$getPost) {
            throw new \Exception("Invalid post!", 400);
        }

        if ($getPost->user_id != $authId) {
            throw new \Exception("You are not authorized!", 403);
        }

        DB::beginTransaction();

        if (isset($data['title'])) {
            $getPost->title = strip_tags($data['title']);
        }
        if (isset($data['description'])) {
            $getPost->description = strip_tags($data['description']);
        }
        if (isset($data['feeling_before'])) {
            $getPost->feeling_before = $data['feeling_before'];
        }
        if (isset($data['feeling_after'])) {
            $getPost->feeling_after = $data['feeling_after'];
        }
        if (isset($data['feeling_before_info'])) {
            $getPost->feeling_before_info = strip_tags($data['feeling_before_info']);
        }
        if (isset($data['feeling_after_info'])) {
            $getPost->feeling_after_info = strip_tags($data['feeling_after_info']);
        }

        if (!$getPost->save()) {
            DB::rollBack();
            throw new \Exception("Not uploaded successfully!", 400);
        }

        if ($mediaIds) {
            $mediaArr = explode(',', $mediaIds);
            Post_media::where('post_id', $postId)->whereNotIn('id', $mediaArr)->delete();
        }

        $this->handleMediaUploads($postId, $mediaFiles, $videoFiles, $thumbnails);

        DB::commit();
        return true;
    }

    public function getPostDetail($postId, $authId)
    {
        $post = Post::where(['is_active' => 1, 'id' => $postId])
            ->with([
                'post_media',
                'post_user' => function ($query) {
                    $query->select(['id', 'name', 'username', 'profile', 'post_comment_permission', 'post_like_permission']);
                }
            ])
            ->withCount([
                'likes as total_post_likes',
                'comments as total_post_comments',
                'likes as is_liked_count' => function ($query) use ($authId) {
                    $query->where('user_id', $authId);
                }
            ])
            ->first();

        if (!$post) {
            throw new \Exception("Invalid post!", 404);
        }

        // Fetch follow status
        $followRecord       = Follow::where(['user_id' => $authId, 'followed_user_id' => $post->user_id])->first();
        $post->is_follow    = $followRecord ? $followRecord->follow_status : 0;
        $post->is_liked     = $post->is_liked_count > 0 ? 1 : 0;
        unset($post->is_liked_count);

        // liked message
        $latestLike = Post_like::select('users.username')
            ->leftJoin('users', 'post_likes.user_id', '=', 'users.id')
            ->where('post_id', $post->id)
            ->latest("post_likes.id")
            ->first();

        if ($post->total_post_likes == 0) {
            $post->liked_message = "No one liked the post";
        } elseif ($post->total_post_likes == 1) {
            $post->liked_message = "liked by " . ($latestLike ? $latestLike->username : '');
        } else {
            $post->liked_message = "liked by " . ($latestLike ? $latestLike->username : '') . " and " . ($post->total_post_likes - 1) . " others.";
        }

        // post comments (last 2)
        $post_comments = Post_comments::select('post_comments.*', 'users.username', 'users.profile')
            ->join('users', 'post_comments.user_id', '=', 'users.id')
            ->where('post_comments.post_id', $post->id)
            ->orderBy('post_comments.id', 'desc')
            ->take(2)
            ->get();

        foreach ($post_comments as $comment) {
            $comment->timeAgo = $comment->created_at->diffForHumans();
        }

        $post->post_comments_custom = $post_comments;

        if ($post->post_user) {
            $post->post_comment_permission = $post->post_user->post_comment_permission;
            $post->post_like_permission = $post->post_user->post_like_permission;
        }

        return $post;
    }

    public function deletePost($postId, $authId)
    {
        $post = Post::where(['id' => $postId, 'is_active' => 1])->first();
        if (!$post) {
            throw new \Exception("Invalid post!", 404);
        }

        if ($post->user_id != $authId) {
            throw new \Exception("You are not authorized to delete the post!", 403);
        }

        $post->is_active = 0;
        if (!$post->save()) {
            throw new \Exception("Post not deleted!", 500);
        }

        return true;
    }

    public function getMyFoodBlogs($authId)
    {
        $postDates = Post::select(DB::raw("(DATE_FORMAT(created_at, '%Y-%m-%d')) as post_date"))
            ->where(['user_id' => $authId, 'is_active' => 1])
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d')"))
            ->orderBy('post_date', 'desc')
            ->paginate(10);

        $today_date = Carbon::now()->format('Y-m-d');
        $postUser = User::find($authId);

        // Preload all posts for the paginated dates in 1 query to avoid N+1 inside loop
        $dates = $postDates->pluck('post_date')->all();
        $postsByDate = collect();
        if (!empty($dates)) {
            $postsByDate = $this->applyPostAggregates(
                Post::where('is_active', 1)
                    ->where('user_id', $authId)
                    ->whereIn(DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d')"), $dates)
                    ->with(['post_media']),
                $authId
            )
                ->orderBy('id', 'desc')
                ->get()
                ->groupBy(function ($post) {
                    return $post->created_at->format('Y-m-d');
                });
        }

        $postDates->getCollection()->transform(function ($postDateObj) use ($today_date, $postUser, $postsByDate) {

            $user_posts = $postsByDate->get($postDateObj->post_date, collect());

            $user_posts->transform(function ($post) use ($postUser) {
                return $this->hydratePostMeta($post, $postUser);
            });

            if ($postDateObj->post_date == $today_date) {
                $postDateObj->post_date = "Today";
            }

            $postDateObj->post_data = \App\Http\Resources\Api\PostResource::collection($user_posts);
            return $postDateObj;
        });

        return $postDates;
    }

    // ====================================================================================
    // PRIVATE HELPER FUNCTIONS
    // ====================================================================================

    private function fetchGlobalPostsQuery($limit, $user, $authId)
    {
        $FollowList = Follow::join('users as u', 'follows.followed_user_id', '=', 'u.id')
            ->where(['follows.user_id' => $authId, 'follows.follow_status' => 1, 'u.undiscoverable' => 1, 'is_hide_friend_activity' => 1])
            ->distinct()
            ->pluck('followed_user_id');

        if ($user['is_see_public_post'] == 2) {
            $query = Post::select('posts.*')->join('users', 'posts.user_id', '=', 'users.id')
                ->where(function ($q) use ($FollowList) {
                    $q->whereIn('users.id', $FollowList)
                        ->orWhereIn('users.id', [1]);
                });
        } else {
            $query = Post::select('posts.*')->join('users', 'posts.user_id', '=', 'users.id')
                ->whereRaw("(users.id != '" . $authId . "' and users.is_hide_friend_activity = 1 and users.undiscoverable = 1) or (users.id = '" . $authId . "')");
        }

        return $query->where('posts.is_active', 1)
            ->with([
                'post_media',
                'post_user' => function ($q) {
                    $q->select(['id', 'name', 'username', 'profile', 'post_comment_permission', 'post_like_permission']);
                }
            ])
            ->withCount([
                'likes as total_post_likes',
                'comments as total_post_comments',
                'likes as is_liked_count' => function ($q) use ($authId) {
                    $q->where('user_id', $authId);
                }
            ])
            ->orderBy('posts.id', 'desc')
            ->paginate($limit);
    }

    private function formatGlobalPostItem($post, $follows, $latestLikes = [])
    {
        $post->is_follow = $follows[$post->user_id] ?? 0;

        $latestUsername = $latestLikes[$post->id] ?? '';

        if ($post->total_post_likes == 0) {
            $post->liked_message = "No one liked the post";
        } elseif ($post->total_post_likes == 1) {
            $post->liked_message = "liked by " . $latestUsername;
        } else {
            $post->liked_message = "liked by " . $latestUsername . " and " . ($post->total_post_likes - 1) . " others.";
        }

        return $this->hydratePostMeta($post, $post->post_user);
    }

    private function applyPostAggregates($query, $authId)
    {
        return $query->withCount([
            'likes as total_post_likes',
            'comments as total_post_comments',
            'likes as is_liked_count' => function ($q) use ($authId) {
                $q->where('user_id', $authId);
            }
        ]);
    }

    private function hydratePostMeta($post, $postUser = null)
    {
        $post->is_liked = $post->is_liked_count > 0 ? 1 : 0;
        unset($post->is_liked_count);

        if ($postUser) {
            $post->post_comment_permission = $postUser->post_comment_permission;
            $post->post_like_permission = $postUser->post_like_permission;
        }

        return $post;
    }

    private function handleMediaUploads($postId, $mediaFiles, $videoFiles, $thumbnails)
    {
        if (!function_exists('uploadPostMedia')) {
            require_once app_path('UploadImage_helper.php');
        }

        if ($mediaFiles) {
            foreach ($mediaFiles as $media) {
                $media_url = uploadPostMedia($media, 1);
                if ($media_url['status'] == 200) {
                    $post_media = new Post_media();
                    $post_media->post_id = $postId;
                    $post_media->media_type = 1;
                    $post_media->media_url = $media_url['message'];
                    if (!$post_media->save()) {
                        DB::rollBack();
                        throw new \Exception("Failed to save media.", 500);
                    }
                } else {
                    DB::rollBack();
                    throw new \Exception("Failed to upload image media.", 500);
                }
            }
        }

        if ($videoFiles) {
            foreach ($videoFiles as $i => $video) {
                $thumbnail = $thumbnails[$i] ?? null;
                $media_url = uploadPostMedia($video, 2);
                $thumbnail_url = $thumbnail ? uploadPostMedia($thumbnail, 5) : ['status' => 400];

                if ($media_url['status'] == 200 && $thumbnail_url['status'] == 200) {
                    $post_media = new Post_media();
                    $post_media->post_id = $postId;
                    $post_media->media_type = 2;
                    $post_media->media_url = $media_url['message'];
                    $post_media->media_thumbnail = $thumbnail_url['message'];
                    if (!$post_media->save()) {
                        DB::rollBack();
                        throw new \Exception("Failed to save video media.", 500);
                    }
                } else {
                    DB::rollBack();
                    throw new \Exception("Failed to upload video media.", 500);
                }
            }
        }
    }
}
