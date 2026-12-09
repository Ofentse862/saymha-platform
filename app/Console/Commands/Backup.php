<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class Backup extends Command
{
    protected $signature = 'saymha:backup {--keep=14 : Number of recent backups to keep}';

    protected $description = 'Dump the database (and list uploaded files) into storage/app/private/backups. Run nightly from cron; copy the result off the server.';

    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        @mkdir($dir, 0750, true);
        $stamp = now()->format('Ymd-His');
        $conn = config('database.default');
        $cfg = config("database.connections.$conn");

        if ($cfg['driver'] === 'sqlite') {
            if (! is_file($cfg['database'])) {
                $this->error('The SQLite database is not a file; nothing to back up.');

                return self::FAILURE;
            }
            $dest = "$dir/db-$stamp.sqlite";
            copy($cfg['database'], $dest);
        } else {
            $dest = "$dir/db-$stamp.sql.gz";
            $cmd = sprintf('mysqldump --single-transaction --routines --host=%s --port=%s --user=%s %s | gzip > %s',
                escapeshellarg($cfg['host']), escapeshellarg((string) $cfg['port']), escapeshellarg($cfg['username']), escapeshellarg($cfg['database']), escapeshellarg($dest));
            $p = Process::fromShellCommandline($cmd, null, ['MYSQL_PWD' => $cfg['password']]);   // password via environment, never on the command line
            $p->run();
            if (! $p->isSuccessful() || ! is_file($dest) || filesize($dest) < 100) {
                $this->error('Database dump failed: '.trim($p->getErrorOutput()));
                @unlink($dest);

                return self::FAILURE;
            }
        }
        $this->info('Backup written: '.basename($dest));

        $files = glob("$dir/db-*");
        rsort($files);
        foreach (array_slice($files, (int) $this->option('keep')) as $old) {
            unlink($old);
        }

        return self::SUCCESS;
    }
}
