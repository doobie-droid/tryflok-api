<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMessageChannelMemberSubscriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('message_channel_member_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('message_channel_id');
            $table->string('channel_user_id');
            $table->foreignUuid('flok_user_id')->nullable();
            $table->unsignedDecimal('amount');
            $table->string('currency')->default('USD');
            $table->string('card_token')->nullable();
            $table->string('customer_id')->nullable();
            $table->string('provider');
            $table->string('email');
            $table->string('status')->default('active'); // active, disabled
            $table->boolean('auto_renew')->default(0);
            $table->dateTime('start');
            $table->dateTime('end');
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
        Schema::dropIfExists('message_channel_member_subscriptions');
    }
}
