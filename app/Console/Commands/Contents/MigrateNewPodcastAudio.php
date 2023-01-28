<?php

namespace App\Console\Commands\Contents;

use Illuminate\Console\Command;
use App\Models\Podcast as PodcastModel;
use App\Jobs\Content\MigrateUpdatesPodcastCollection as UpdatePodcastCollectionJob;
use Illuminate\Support\Facades\Log;

class MigrateNewPodcastAudio extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:migrate-new-podcast-audio';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate New Podcast Audio when Rss Link is Updated';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
         try{
            Log::info('Podcast Updates started');
            PodcastModel::where('number_of_episodes', '>=', 0)->chunk(1000, function ($podcasts) {
                foreach($podcasts as $podcast){
                    UpdatePodcastCollectionJob::dispatch([
                        'podcast'=>$podcast
                    ]);
                }
            });

        } catch (\Exception $exception) {
            throw $exception;
        }
    }
}
