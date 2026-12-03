<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Guarantees 0% change in the JSON schema for the legacy API.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // Get all native eloquent attributes
        $data = parent::toArray($request);

        // Map custom appended attributes to ensure they are always present in the JSON response
        $data['is_follow'] = $this->is_follow ?? 0;
        
        // total_post_likes and total_post_comments might be automatically appended by withCount(), 
        // but we explicitly define them here to be absolutely safe.
        $data['total_post_likes'] = $this->total_post_likes ?? 0;
        $data['total_post_comments'] = $this->total_post_comments ?? 0;
        
        $data['is_liked'] = $this->is_liked ?? 0;
        
        $data['post_comment_permission'] = $this->post_comment_permission ?? null;
        $data['post_like_permission'] = $this->post_like_permission ?? null;
        
        // Ensure timeAgo uses the post's created_at, fixing the legacy user registration date bug
        $data['timeAgo'] = $this->created_at ? $this->created_at->diffForHumans() : null;

        // Global feed specific field
        if (isset($this->liked_message)) {
            $data['liked_message'] = $this->liked_message;
        }

        // Post detail specific field
        if (isset($this->post_comments_custom)) {
            // Mapping to 'post_comments' to match the legacy key, even though the relationship might be 'comments'
            $data['post_comments'] = $this->post_comments_custom;
        }

        return $data;
    }
}
