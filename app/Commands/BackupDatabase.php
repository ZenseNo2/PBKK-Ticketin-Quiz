<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Backup database (NFR-014). Jadwalkan harian. */
class BackupDatabase extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'db:backup';
    protected $description = 'Simpan dump SQL ke writable/backups.';
    protected $usage       = 'db:backup [path-mysqldump]';

    public function run(array $params)
    {
        $db  = config('Database')->default;
        $dir = WRITEPATH . 'backups';
        is_dir($dir) || mkdir($dir, 0750, true);
        $file = $dir . '/tiketin-' . date('Ymd-His') . '.sql';
        $cmd  = [$params[0] ?? 'mysqldump', '-h', $db['hostname'], '-P', (string) $db['port'], '-u', $db['username'], '--single-transaction', $db['database']];
        $proc = proc_open($cmd, [1 => ['file', $file, 'w'], 2 => STDERR], $pipes, null, ['MYSQL_PWD' => $db['password']] + getenv());
        if (! is_resource($proc) || proc_close($proc) !== 0) {
            @unlink($file);
            CLI::error('Backup gagal. Pastikan mysqldump tersedia.');

            return EXIT_ERROR;
        }
        CLI::write('Backup: ' . $file, 'green');

        return EXIT_SUCCESS;
    }
}
