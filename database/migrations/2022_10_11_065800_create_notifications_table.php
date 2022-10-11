<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotificationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->comment('userid to whom notificaions will be shown');
            $table->bigInteger('by_userid')->comment('notificatoin created by userid');
            $table->bigInteger('specail_id')->nullable();
            $table->text('message')->nullable();
            $table->tinyInteger('status')->default(1)->comment('1:active,0:inactive');
            $table->tinyInteger('notification_seen')->default(0)->comment('0:not seen,1:seen'); 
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
        Schema::dropIfExists('notifications');
        Schema::table("notifications", function (Blueprint $table) {
            $table->dropColumn(['user_id']);
            $table->dropColumn(['by_userid']);           
            $table->dropColumn(['specail_id']);           
            $table->dropColumn(['message']);           
            $table->dropColumn(['status']);           
        });
    }
}
