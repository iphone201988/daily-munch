<?php

namespace App\Services;

use App\Models\Follow;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Handles follow/unfollow actions and follow request approvals/rejections.
 */
class FollowService
{
    private const STATUS_UNFOLLOWED = 0;
    private const STATUS_FOLLOWED   = 1;
    private const STATUS_PENDING    = 2;

    private const ACCOUNT_PRIVATE = 2;

    private const NOTIFY_FOLLOWED         = 3;
    private const NOTIFY_FOLLOW_REQUEST   = 4;
    private const NOTIFY_REQUEST_ACCEPTED = 5;

    /**
     * Toggle follow/unfollow or cancel a pending follow request.
     *
     * @param  int     $followedUserId
     * @param  int     $authId
     * @param  string  $authName
     * @return array
     */
    public function followUnfollow($followedUserId, $authId, $authName)
    {
        DB::beginTransaction();

        try {
            $existingFollow = Follow::where([
                'user_id'          => $authId,
                'followed_user_id' => $followedUserId,
            ])->first();

            if ($existingFollow) {
                return $this->unfollowOrCancel($existingFollow);
            }

            return $this->createFollowAndNotify($followedUserId, $authId, $authName);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('FollowService::followUnfollow failed', [
                'auth_id'          => $authId,
                'followed_user_id' => $followedUserId,
                'error'            => $e->getMessage(),
                'trace'            => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Accept or reject a pending follow request.
     *
     * @param  int     $followerId
     * @param  int     $notificationId
     * @param  int     $isAccept
     * @param  int     $authId
     * @param  string  $authName
     * @return array
     */
    public function acceptDeclineFollowRequest($followerId, $notificationId, $isAccept, $authId, $authName)
    {
        DB::beginTransaction();

        try {
            $followRequest = Follow::where([
                'user_id'          => $followerId,
                'followed_user_id' => $authId,
                'follow_status'    => self::STATUS_PENDING,
            ])->first();

            if (!$followRequest) {
                throw new \Exception('Invalid data!.', 400);
            }

            if ((int) $isAccept !== 1) {
                return $this->rejectFollowRequest($followRequest, $notificationId);
            }

            return $this->acceptFollowRequest($followRequest, $followerId, $notificationId, $authId, $authName);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('FollowService::acceptDeclineFollowRequest failed', [
                'auth_id'     => $authId,
                'follower_id' => $followerId,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    private function unfollowOrCancel(Follow $follow): array
    {
        $message = $follow->follow_status == self::STATUS_FOLLOWED
            ? 'Unfollow successfully!'
            : 'Cancel request successfully!';

        if (!$follow->delete()) {
            throw new \Exception('Update unsucessfully!', 400);
        }

        DB::commit();

        return [
            'data'              => ['follow_status' => self::STATUS_UNFOLLOWED],
            'message'           => $message,
            'notification_data' => null,
        ];
    }

    private function createFollowAndNotify($followedUserId, $authId, $authName): array
    {
        $targetUser = User::find($followedUserId);
        if (!$targetUser) {
            throw new \Exception('User not found', 400);
        }

        $isPrivate        = $targetUser->account_type == self::ACCOUNT_PRIVATE;
        $followStatus     = $isPrivate ? self::STATUS_PENDING : self::STATUS_FOLLOWED;
        $followMessage    = $isPrivate ? 'Follow request has been send!' : 'Follow Successfully!';
        $notificationType = $isPrivate ? self::NOTIFY_FOLLOW_REQUEST : self::NOTIFY_FOLLOWED;
        $pushMessage      = $isPrivate
            ? $authName . ' has send you follow request!'
            : $authName . ' started following you!';

        $follow                   = new Follow();
        $follow->user_id          = $authId;
        $follow->followed_user_id = $followedUserId;
        $follow->follow_status    = $followStatus;

        if (!$follow->save()) {
            throw new \Exception('Not updated!,please try it again!', 400);
        }

        $notification = $this->createNotification($followedUserId, $authId, $pushMessage, $notificationType);

        DB::commit();

        return [
            'data'              => ['follow_status' => $follow->follow_status],
            'message'           => $followMessage,
            'notification_data' => $this->formatNotificationPayload(
                $notification->id,
                $followedUserId,
                $pushMessage,
                $notificationType
            ),
        ];
    }

    private function rejectFollowRequest(Follow $followRequest, $notificationId): array
    {
        if (!$followRequest->delete()) {
            throw new \Exception('Request not updated!.', 400);
        }

        Notification::find($notificationId)?->delete();
        DB::commit();

        return [
            'message'       => 'Follow request has beed rejected!.',
            'notifications' => [],
        ];
    }

    private function acceptFollowRequest(Follow $followRequest, $followerId, $notificationId, $authId, $authName): array
    {
        $followRequest->follow_status = self::STATUS_FOLLOWED;

        if (!$followRequest->save()) {
            throw new \Exception('Not update request!.', 400);
        }

        Notification::find($notificationId)?->delete();

        $acceptMessage  = $authName . ' accept your follow request!';
        $acceptNotif    = $this->createNotification($followerId, $authId, $acceptMessage, self::NOTIFY_REQUEST_ACCEPTED);

        $follower       = User::find($followerId);
        $followMessage  = ($follower ? $follower->name : '') . ' started following you!';
        $this->createNotification($authId, $followerId, $followMessage, self::NOTIFY_FOLLOWED);

        DB::commit();

        return [
            'message'       => 'Follow request accepted!.',
            'notifications' => [
                $this->formatNotificationPayload($acceptNotif->id, $followerId, $acceptMessage, self::NOTIFY_REQUEST_ACCEPTED),
                $this->formatNotificationPayload($acceptNotif->id, $followerId, $followMessage, self::NOTIFY_FOLLOWED),
            ],
        ];
    }

    private function createNotification($userId, $byUserId, $message, $type): Notification
    {
        $notification                    = new Notification();
        $notification->user_id           = $userId;
        $notification->by_userid         = $byUserId;
        $notification->message           = $message;
        $notification->notification_type = $type;
        $notification->save();

        return $notification;
    }

    private function formatNotificationPayload($id, $userId, $message, $type): array
    {
        return [
            'id'      => $id,
            'user_id' => $userId,
            'message' => $message,
            'type'    => $type,
        ];
    }
}
