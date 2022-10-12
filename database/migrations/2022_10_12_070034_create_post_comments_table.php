<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePostCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('post_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->bigInteger('user_id')->default(0);
            $table->text('comment')->nullable();
            $table->tinyInteger('comment_type')->comment('1:text,2:media')->default(0);
            $table->bigInteger('parent_post_comment_id')->default(0)->comment('0 normal comment,0>comment on parent');
            $table->integer('mention_id')->comment('user_id')->default(0);
            $table->tinyInteger('is_active')->default(1)->comment('0:inactive,1:active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('post_comments');
        Schema::table("post_comments", function (Blueprint $table) {
            $table->dropColumn(['post_id']);
            $table->dropColumn(['comment']);           
            $table->dropColumn(['comment_type']);           
            $table->dropColumn(['parent_post_comment_id']);           
            $table->dropColumn(['mention_id']);           
        });

    }
}
