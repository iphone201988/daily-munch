<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PostIdRequest;
use App\Services\PostInteractionService;
use Illuminate\Support\Facades\Auth;

class LikeUnlikeController extends BaseController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT     = 50;

    private PostInteractionService $postInteractionService;

    public function __construct(PostInteractionService $postInteractionService)
    {
        $this->postInteractionService = $postInteractionService;
    }

    public function likeUnliked(PostIdRequest $request)
    {
        try {
            $result = $this->postInteractionService->likeUnliked(
                $request->post_id,
                Auth::id(),
                Auth::user()->name
            );

            if ($result['notification_data']) {
                $nd = $result['notification_data'];
                $this->sendNotification($nd['id'], $nd['user_id'], $nd['message'], $nd['type']);
            }

            return $this->sendResponse($result['response'], $result['message'], 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'LikeUnlikeController::likeUnliked failed');
        }
    }

    public function likes(PostIdRequest $request)
    {
        try {
            $limit = min(
                max((int) $request->input('limit', self::DEFAULT_LIMIT), 1),
                self::MAX_LIMIT
            );

            $likes = $this->postInteractionService->likes(
                $request->post_id,
                $limit,
                Auth::id()
            );

            return $this->sendResponse($likes, 'Likes!', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'LikeUnlikeController::likes failed');
        }
    }
}
