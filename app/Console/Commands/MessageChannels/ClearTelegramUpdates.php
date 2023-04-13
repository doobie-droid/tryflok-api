<?php

namespace App\Console\Commands\MessageChannels;

use Illuminate\Console\Command;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;
use Illuminate\Support\Facades\Log;

class ClearTelegramUpdates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:clear-telegram-updates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'clear telegram updates';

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
            Log::info("begin clearing telegram updates");
            $telegram = new Telegram;
            $resp = $telegram->clearUpdates();
            if ($resp->ok == true) {
                Log::info("telegram updates cleared successfully");
            }            
        } catch (\Exception $exception) {
            throw $exception;
        }
    }
}
