<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePodcastsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('podcasts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('digiverse_id')->references('id')->on('collections')->onDelete('cascade');
            $table->string('rss_link')->unique();
            $table->integer('number_of_episodes')->nullable();
            $table->string("cover_asset_id")->references('id')->on('assets')->nullable();
            $table->integer('most_recent_episode_date');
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
        Schema::dropIfExists('podcasts');
    }
}
