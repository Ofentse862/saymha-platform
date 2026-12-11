<?php

namespace App\Console\Commands;

use Database\Seeders\DemonstrationSeeder;
use Illuminate\Console\Command;

class Demo extends Command
{
    protected $signature = 'saymha:demo {--remove : Remove demonstration records and accounts instead of creating them} {--password= : Password for the demonstration accounts (random if omitted)}';

    protected $description = 'Create or remove clearly marked illustrative records so the platform can be evaluated. Refuses to run in production.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Demonstration data is never created in production.');

            return self::FAILURE;
        }
        if ($this->option('remove')) {
            $r = DemonstrationSeeder::remove();
            $this->info("Removed {$r['records']} illustrative records and {$r['accounts']} demonstration accounts.");

            return self::SUCCESS;
        }
        $password = (string) ($this->option('password') ?: bin2hex(random_bytes(8)));
        (new DemonstrationSeeder)->run($password);
        $this->info('Illustrative records created. Demonstration accounts: learner@'.DemonstrationSeeder::DOMAIN.' and writer@'.DemonstrationSeeder::DOMAIN.' with password '.$password);

        return self::SUCCESS;
    }
}
