<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class JobPilotBackupCommand extends Command
{
    protected $signature = 'jobpilot:backup';

    protected $description = 'Write a SQL backup of JobPilot tables into private storage';

    public function handle(): int
    {
        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/jobpilot-'.now()->format('Ymd-His').'.sql';

        $tables = [
            'users',
            'profiles',
            'settings',
            'run_logs',
            'job_listings',
            'job_scores',
            'approvals',
            'applications',
            'ai_calls',
        ];

        $sql = "-- JobPilot backup ".now()->toIso8601String()."\n";
        foreach ($tables as $table) {
            $rows = DB::table($table)->get();
            $sql .= "\n-- {$table} (".$rows->count()." rows)\n";
            foreach ($rows as $row) {
                $values = array_map(function ($value) {
                    if ($value === null) {
                        return 'NULL';
                    }

                    return "'".str_replace("'", "''", (string) $value)."'";
                }, (array) $row);
                $columns = implode(', ', array_map(fn ($column) => '`'.$column.'`', array_keys((array) $row)));
                $sql .= 'INSERT INTO `'.$table.'` ('.$columns.') VALUES ('.implode(', ', $values).");\n";
            }
        }

        File::put($path, $sql);
        $this->info('Backup written to '.$path);

        return self::SUCCESS;
    }
}
