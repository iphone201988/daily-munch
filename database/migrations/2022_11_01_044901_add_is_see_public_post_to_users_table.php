<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsSeePublicPostToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->tinyInteger('is_see_public_post')->default(1)->after('post_like_permission')->comment('1:yes,2 no allow to seen');
            $table->tinyInteger('is_hide_friend_activity')->default(1)->after('is_see_public_post')->comment('1:no,2:hide');
            $table->tinyInteger('undiscoverable')->default(1)->after('is_hide_friend_activity')->comment('1:discoverable,2:undiscoverable');
            //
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
            $table->dropColumn('is_see_public_post');
            $table->dropColumn('is_hide_friend_activity');
            $table->dropColumn('undiscoverable');
            //
        });
    }
}
