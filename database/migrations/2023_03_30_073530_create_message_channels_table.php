<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMessageChannelsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('message_channels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('group_channel_id');
            $table->string('group_name');
            $table->foreignUuid('user_id');
            $table->string('provider');
            $table->string('type')->default('group');
            $table->foreignUuid('price_id');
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
        Schema::dropIfExists('message_channels');
    }
}
