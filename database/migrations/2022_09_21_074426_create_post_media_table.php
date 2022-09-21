<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePostMediaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('post_media', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('post_id')->unsigned(); 
            $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->integer('media_type')->default(1)->comment('1:image,2:video');
            $table->string('media_url')->nullable();
            $table->string('media_thumbnail')->nullable();
            $table->string('media_duration')->nullable();
            $table->tinyInteger('is_active')->default(1)->comment('1:active,0:inactive');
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
        Schema::dropIfExists('post_media');
    }
}
