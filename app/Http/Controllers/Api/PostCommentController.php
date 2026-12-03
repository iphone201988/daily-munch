<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CommentOnPostRequest;
use App\Http\Requests\Api\PostIdRequest;
use App\Services\PostInteractionService;
use Illuminate\Support\Facades\Auth;

class PostCommentController extends BaseController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT     = 50;

    private PostInteractionService $postInteractionService;

    public function __construct(PostInteractionService $postInteractionService)
    {
        $this->postInteractionService = $postInteractionService;
    }

    public function commentOnPost(CommentOnPostRequest $request)
    {
        try {
            $result = $this->postInteractionService->commentOnPost(
                $request->all(),
                Auth::id(),
                Auth::user()->name
            );

            if ($result['notification_data']) {
                $nd = $result['notification_data'];
                $this->sendNotification($nd['id'], $nd['user_id'], $nd['message'], $nd['type']);
            }

            return $this->sendResponse($result['response'], 'Comment on post successfully!', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'PostCommentController::commentOnPost failed');
        }
    }

    public function comments(PostIdRequest $request)
    {
        try {
            $limit = min(
                max((int) $request->input('limit', self::DEFAULT_LIMIT), 1),
                self::MAX_LIMIT
            );

            $comments = $this->postInteractionService->comments($request->post_id, $limit);

            return $this->sendResponse($comments, 'Comments!', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'PostCommentController::comments failed');
        }
    }
}
