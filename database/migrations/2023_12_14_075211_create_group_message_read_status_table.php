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
        Schema::create('group_message_read_status', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('group_id');
            $table->integer('group_member_id');
            $table->integer('msg_id');
            $table->boolean('is_read')->default(false)->comment('-1=sent,0=delivered/unread,1=read');
            $table->dateTime('sent_at');
            $table->dateTime('delivered_at');
            $table->dateTime('read_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('group_message_read_status');
    }
};
