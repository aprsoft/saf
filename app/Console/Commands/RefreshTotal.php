<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RefreshTotal extends Command
{
    protected $signature = 'refresh';
    protected $description = 'Clear caches, regenerate caches, and clean logs & build assets';

    public function handle()
    {
        $this->info('🔹 Clearing Laravel caches...');
        $this->call('view:clear');
        $this->call('route:clear');
        $this->call('config:clear');
        $this->call('cache:clear');
        $this->call('optimize:clear');

        $this->info('🔹 Generating new caches...');
        $this->call('config:cache');
        $this->call('route:cache');
        $this->call('view:cache');

        $this->info('🔹 Cleaning laravel.log...');
        $logPath = storage_path('logs/laravel.log');

        if (File::exists($logPath)) {
            File::put($logPath, '');
        }

        $this->info('✅ Project fully refreshed!');
    }
}
