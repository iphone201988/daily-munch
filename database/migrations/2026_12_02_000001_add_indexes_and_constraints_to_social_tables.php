<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIndexesAndConstraintsToSocialTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('username', 'users_username_index');
        });

        // Remove duplicate likes before adding unique constraint (keep latest row per post_id + user_id)
        DB::statement('
            DELETE t1 FROM post_likes t1
            INNER JOIN post_likes t2
            WHERE t1.id < t2.id
              AND t1.post_id = t2.post_id
              AND t1.user_id = t2.user_id
        ');

        Schema::table('post_likes', function (Blueprint $table) {
            $table->unique(['post_id', 'user_id'], 'post_likes_post_id_user_id_unique');
        });

        // Remove duplicate follows before adding unique constraint (keep latest row per user_id + followed_user_id)
        DB::statement('
            DELETE t1 FROM follows t1
            INNER JOIN follows t2
            WHERE t1.id < t2.id
              AND t1.user_id = t2.user_id
              AND t1.followed_user_id = t2.followed_user_id
        ');

        Schema::table('follows', function (Blueprint $table) {
            $table->unique(['user_id', 'followed_user_id'], 'follows_user_id_followed_user_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_username_index');
        });

        Schema::table('post_likes', function (Blueprint $table) {
            $table->dropUnique('post_likes_post_id_user_id_unique');
        });

        Schema::table('follows', function (Blueprint $table) {
            $table->dropUnique('follows_user_id_followed_user_id_unique');
        });
    }
}
