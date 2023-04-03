<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMessageChannelMembersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('message_channel_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('message_channel_id');
            $table->string('channel_user_id');
            $table->foreignUuid('flok_user_id')->nullable();
            $table->string('phone');
            $table->string('name');
            $table->string('email');
            $table->boolean('is_admin')->default(0);
            $table->boolean('is_added_to_channel')->default(0);
            $table->boolean('is_active')->default(1);
            $table->softDeletes();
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
        Schema::dropIfExists('message_channel_members');
    }
}
