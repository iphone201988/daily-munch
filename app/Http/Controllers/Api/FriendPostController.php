<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\FriendPostRequest;
use App\Services\FriendPostService;
use Illuminate\Support\Facades\Auth;

class FriendPostController extends BaseController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT     = 50;

    private FriendPostService $friendPostService;

    public function __construct(FriendPostService $friendPostService)
    {
        $this->friendPostService = $friendPostService;
    }

    public function friendsPost(FriendPostRequest $request)
    {
        $limit = min(
            max((int) $request->input('limit', self::DEFAULT_LIMIT), 1),
            self::MAX_LIMIT
        );
        $search = $request->input('search');
        $myId   = Auth::id();

        try {
            if (!empty($search)) {
                $followerFollowings = $this->friendPostService->followerFollowings($myId, $search, $limit);

                return response()->json([
                    'message'            => 'friends post',
                    'followerFollowings' => $followerFollowings,
                    'friendsPost'        => null,
                ], 200);
            }

            $friendsPost = $this->friendPostService->friendsPost($myId, $limit);

            return response()->json([
                'message'            => 'friends post',
                'followerFollowings' => null,
                'friendsPost'        => $friendsPost,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'FriendPostController::friendsPost failed');
        }
    }
}
