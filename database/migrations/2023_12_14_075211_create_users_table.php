<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 255);
            $table->string('username', 255)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('password');
            $table->string('phone_code', 10)->nullable();
            $table->string('phone_number', 15)->nullable();
            $table->string('gender', 20);
            $table->string('zip_code', 255);
            $table->string('street_address', 255)->nullable();
            $table->string('city', 255);
            $table->string('state', 255);
            $table->text('profile_picture')->nullable();
            $table->string('thumb_image', 150);
            $table->date('dob');
            $table->string('lat', 30);
            $table->string('lng', 30);
            $table->integer('role_id');
            $table->text('description');
            $table->string('social_type', 30)->default('NONE');
            $table->string('social_id', 255)->nullable();
            $table->rememberToken();
            $table->string('default_lang', 5)->default('en');
            $table->boolean('notification_permissions')->default(true);
            $table->boolean('profile_seen')->default(true);
            $table->string('user_last_login', 40)->default('0');
            $table->boolean('is_default_password')->default(true);
            $table->boolean('is_password')->default(false);
            $table->boolean('is_online')->default(false);
            $table->boolean('email_verified')->default(false);
            $table->boolean('is_deleted')->default(false);
            $table->string('station_id', 50);
            $table->string('station_url', 200);
            $table->integer('current_chapter_id');
            $table->integer('current_group');
            $table->enum('status', ['0', '1', '2', '3'])->default('1')->comment('\'0 - Pending\',\'1 - Active\',\'2 - Inactive\',\'3 - Blocked\'');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable();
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
};
