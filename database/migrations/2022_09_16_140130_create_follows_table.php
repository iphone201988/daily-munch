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
            $table->bigInteger('user_id')->comment('my id');
            $table->bigInteger('followed_user_id')->comment('whose i want follow');
            $table->bigInteger('follow_status')->comment('whose i want follow');
            $table->timestamps();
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
