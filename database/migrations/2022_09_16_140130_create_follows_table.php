<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFollowsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('user_id')->comment('login userid')->unsigned();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->bigInteger('followed_user_id')->comment('whose i want follow')->unsigned();
            $table->foreign('followed_user_id')->references('id')->on('users')->onDelete('cascade');
            $table->bigInteger('follow_status')->comment('1:follow,2:request');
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
        Schema::dropIfExists('follows');
        Schema::table("follow", function (Blueprint $table) {
            $table->dropColumn(['user_id']);
            $table->dropColumn(['followed_user_id']);
            $table->dropColumn(['follow_status']);
           
        });
    }
}
