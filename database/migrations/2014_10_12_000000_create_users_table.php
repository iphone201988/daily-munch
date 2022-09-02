<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('social_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->unique()->nullable();
            $table->string('password')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('profile')->nullable();
            $table->text('profile_bio')->nullable();
            $table->tinyInteger('has_email_verified')->default(0)->comment('0->not verified,1->verified');
            $table->timestamp('email_otp_expiry_time')->nullable();
            $table->string('email_verification_code')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password_reset_code')->nullable();
            $table->tinyInteger('password_link_status')->nullable();
            $table->timestamp('password_otp_expiry_time')->nullable();
            $table->integer('country_id')->default(0);
            $table->tinyInteger('account_created_type')->default(1)->comment('1-> for normal,2->social_login');
            $table->tinyInteger('account_type')->default(1)->comment('1:public,2:private');
            $table->tinyInteger('post_comment_permission')->default(1)->comment('1:allow,2:not allowed');
            $table->tinyInteger('post_like_permission')->default(1)->comment('1:allow,2:not allowed');
            $table->tinyInteger('login_type')->default(0)->comment('0:normal,1:Gmail,2:facebook,3:Apple');
            $table->tinyInteger('device_type')->default(1)->comment('1-> ios,2->andriod');
            $table->text('device_token')->nullable();
            $table->tinyInteger('Is_profile_completed')->default(0)->comment('0:no,1:yes');
            $table->rememberToken();
            $table->timestamps();
            $table->tinyInteger('is_active')->default(1)->comment('1->means active,0->inactive,2->block');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
}
