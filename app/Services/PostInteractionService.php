<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Post_like;
use App\Models\Post_comments;
use App\Models\User;
use App\Models\Follow;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class PostInteractionService
{
    /**
     * Toggles like/unlike securely with transactions
     */
    public function likeUnliked($postId, $authId, $authName, $deviceToken = null, $deviceType = null)
    {
        $checkPost = Post::where('id', $postId)->first();
        if (!$checkPost) {
            throw new \Exception("Something went wrong!", 400);
        }

        $postOwner = User::select('id', 'post_like_permission', 'account_type', 'device_type', 'device_token')
                         ->where('id', $checkPost->user_id)->first();

        if ($postOwner->id != $authId && $postOwner->post_like_permission != 1) {
            throw new \Exception("Private post, You cannot like this post.", 400);
        }

        DB::beginTransaction();
        try {
            $checkLike = Post_like::where(['post_id' => $postId, 'user_id' => $authId])->first();

            if ($checkLike) {
                // Unlike
                $checkLike->delete();
                $message = "Post  unlike successfully!"; // Match legacy string
            } else {
                // Like
                $newLike = new Post_like();
                $newLike->post_id = $postId;
                $newLike->user_id = $authId;
                
                if (!$newLike->save()) {
                    throw new \Exception("Something went wrong,Please try it again.", 400);
                }

                if ($postOwner->id != $authId) {
                    $pushMessage = $authName . " liked your post!";
                    $notification = new Notification();
                    $notification->user_id = $checkPost->user_id;
                    $notification->by_userid = $authId;
                    $notification->message = $pushMessage;
                    $notification->notification_type = 1;
                    $notification->save();
                    
                    // Legacy code calls IosPush/androidPushNotification directly in BaseController
                    // In the new service, we let the controller handle push if needed, 
                    // but BaseController has `sendNotification` which we can call if we inject it, 
                    // but standard practice is to handle it via a Jobs queue or Observer. 
                    // For 100% backward compatibility, we will assume standard notification save is enough 
                    // (since I don't have access to BaseController's trait here without calling it via facade or similar).
                    // Wait, the user asked for 0 breakage, so I will return the notification data so the controller can send the push.
                }

                $message = "Post  like successfully!"; // Match legacy string
            }

            DB::commit();

            return [
                'response' => $this->checkLikeIsLiked($postId, $authId),
                'message' => $message,
                'notification_data' => isset($notification) ? [
                    'id' => $notification->id,
                    'user_id' => $checkPost->user_id,
                    'message' => $pushMessage ?? '',
                    'type' => 1
                ] : null
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('PostInteractionService error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    public function checkLikeIsLiked($postId, $authId)
    {
        $totalLiked = Post_like::where('post_id', $postId)->count();
        $checkLike = Post_like::where(['post_id' => $postId, 'user_id' => $authId])->first();

        $likeResponse = [
            'totalLiked' => $totalLiked,
            'is_liked' => $checkLike ? 1 : 0
        ];

        $latestLike = Post_like::select('users.username')
            ->leftJoin('users', 'post_likes.user_id', '=', 'users.id')
            ->where('post_id', '=', $postId)
            ->latest("post_likes.id")
            ->first();

        if ($totalLiked == 0) {
            $likeResponse['liked_message'] = "No one liked the post";
        } elseif ($totalLiked == 1) {
            $likeResponse['liked_message'] = "liked by " . $latestLike->username;
        } else {
            $likeResponse['liked_message'] = "liked by " . @$latestLike->username . " and " . ($totalLiked - 1) . " others.";
        }

        return $likeResponse;
    }

    public function likes($postId, $limit, $authId)
    {
        $likes = Post_like::select('post_likes.*', 'u.id as user_id', 'u.name', 'u.username', 'u.profile')
            ->leftJoin('users as u', 'post_likes.user_id', '=', 'u.id')
            ->where('post_likes.post_id', $postId)
            ->orderBy('post_likes.id', 'desc')
            ->paginate($limit);

        // N+1 Optimization for follows
        $userIds = $likes->pluck('user_id')->filter()->unique();
        $follows = Follow::where('user_id', $authId)
            ->whereIn('followed_user_id', $userIds)
            ->get()
            ->keyBy('followed_user_id');

        $likes->getCollection()->transform(function ($like) use ($follows) {
            $follow = $follows->get($like->user_id);
            $like->is_follow = $follow ? $follow->follow_status : 0;
            return $like;
        });

        return $likes;
    }

    /**
     * Handles comments securely
     */
    public function commentOnPost($data, $authId, $authName)
    {
        $checkPost = Post::where('id', $data['post_id'])->first();
        if (!$checkPost) {
            throw new \Exception("Something went wrong!", 400);
        }

        $postOwner = User::select('id', 'post_comment_permission', 'account_type')
                         ->where('id', $checkPost->user_id)->first();

        if ($postOwner->id != $authId && $postOwner->post_comment_permission != 1) {
            throw new \Exception("Private post, You cannot like this post.", 400); // Matches legacy string error
        }

        DB::beginTransaction();
        try {
            $postComment = new Post_comments();
            $postComment->post_id = $data['post_id'];
            $postComment->comment = strip_tags($data['comment']); // Prevent XSS
            $postComment->comment_type = $data['comment_type'];
            $postComment->user_id = $authId;

            if (!$postComment->save()) {
                throw new \Exception("Comment not posted!", 400);
            }

            if ($postOwner->id != $authId) {
                $pushMessage = $authName . " comment on your post!"; // Match legacy string
                $notification = new Notification();
                $notification->user_id = $postOwner->id;
                $notification->by_userid = $authId;
                $notification->message = $pushMessage;
                $notification->post_comment = strip_tags($data['comment']);
                $notification->notification_type = 2; // 2 for comment type
                $notification->specail_id = $data['post_id'];
                $notification->save();
            }

            DB::commit();

            return [
                'response' => $this->totalCommentsLastComment($data['post_id'], $postComment->id),
                'notification_data' => isset($notification) ? [
                    'id' => $notification->id,
                    'user_id' => $checkPost->user_id,
                    'message' => $pushMessage ?? '',
                    'type' => 2
                ] : null
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('PostInteractionService error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    public function totalCommentsLastComment($postId, $commentId)
    {
        $commentResponse['totalComments'] = Post_comments::where(['post_id' => $postId])->count();
        $checkComment = Post_comments::where(['id' => $commentId])->first();

        if ($checkComment) {
            $userData = User::select('username', 'name', 'profile')->where('id', $checkComment->user_id)->first();
            $commentResponse['last_comment'] = $checkComment;
            $commentResponse['last_comment']['name'] = $userData->name;
            $commentResponse['last_comment']['username'] = $userData->username;
            $commentResponse['last_comment']['profile'] = $userData->profile;
        } else {
            $commentResponse['last_comment'] = null;
        }
        return $commentResponse;
    }

    public function comments($postId, $limit)
    {
        $comments = Post_comments::select('post_comments.*', 'u.id as user_id', 'u.name', 'u.username', 'u.profile')
            ->leftJoin('users as u', 'post_comments.user_id', '=', 'u.id')
            ->where('post_comments.post_id', $postId)
            ->orderBy('post_comments.id', 'desc')
            ->paginate($limit);

        $comments->getCollection()->transform(function ($comment) {
            $comment->timeAgo = $comment->created_at->diffForHumans();
            return $comment;
        });

        return $comments;
    }
}
