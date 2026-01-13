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
        Schema::create('message', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('other_user_id')->comment('if conversation_id=-1 means its group message otherwise its simple chat message');
            $table->text('msg')->nullable();
            $table->text('thumb_image');
            $table->text('other_data');
            $table->enum('message_type', ['TEXT', 'VIDEO', 'AUDIO', 'IMAGE', 'LOCATION']);
            $table->string('audio_duration', 20);
            $table->string('type', 10);
            $table->integer('conversation_id')->index('conversation_id')->comment('-1=Group message,else contain conversation id');
            $table->boolean('is_read')->default(false)->comment('-1=sent,0=delivered/unread,1=read');
            $table->integer('deleted_user_id')->nullable()->default(0)->comment('-1=deleted by both users,0=not deleted by anyone,if id exist then deleted by that particular user id');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['conversation_id'], 'conversation_id_2');
            $table->index(['conversation_id'], 'conversation_id_3');
            $table->index(['conversation_id'], 'conversation_id_4');
            $table->index(['conversation_id'], 'conversation_id_5');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('message');
    }
};
