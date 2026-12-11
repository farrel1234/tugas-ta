<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\VisitorLog;
use App\Services\NimProdiMapper;
use Illuminate\Console\Command;

class BackfillProdiCommand extends Command
{
    protected $signature = 'library:backfill-prodi';

    protected $description = 'Mengisi otomatis kolom prodi pada tabel users dan visitor_logs berdasarkan kode NIM Polibatam';

    public function handle(): int
    {
        $updatedUsers = 0;
        User::query()->orderBy('id')->chunkById(200, function ($users) use (&$updatedUsers) {
            foreach ($users as $user) {
                if (($user->role ?? 'mahasiswa') === 'admin' && empty($user->nim)) {
                    continue;
                }

                $resolved = NimProdiMapper::resolve($user->nim, $user->prodi);
                if ($user->prodi !== $resolved) {
                    $user->prodi = $resolved;
                    $user->saveQuietly();
                    $updatedUsers++;
                }
            }
        });

        $updatedLogs = 0;
        VisitorLog::with('user:id,nim,prodi')->orderBy('id')->chunkById(200, function ($logs) use (&$updatedLogs) {
            foreach ($logs as $log) {
                $resolved = $log->user
                    ? NimProdiMapper::resolve($log->user->nim, $log->user->prodi)
                    : NimProdiMapper::resolve($log->scanned_code, $log->prodi);

                if ($log->prodi !== $resolved) {
                    $log->prodi = $resolved;
                    $log->saveQuietly();
                    $updatedLogs++;
                }
            }
        });

        $this->info("Backfill selesai: {$updatedUsers} user & {$updatedLogs} visitor_logs diperbarui.");

        return self::SUCCESS;
    }
}
