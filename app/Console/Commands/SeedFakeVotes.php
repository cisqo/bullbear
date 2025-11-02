<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SeedFakeVotes extends Command
{
    protected $signature = 'seed:fakes {--hours=24} {--perhour=20}';
    protected $description = 'Génère des votes aléatoires Bull/Bear sur les dernières heures.';

    public function handle()
    {
        $hours = (int) $this->option('hours');
        $perHour = (int) $this->option('perhour');
        $now = Carbon::now();

        $total = 0;

        DB::table('votes')->truncate(); // 💥 reset pour test (supprime tout)
        $this->info('Table votes vidée.');

        for ($h = $hours; $h >= 0; $h--) {
            $timestamp = $now->copy()->subHours($h);

            for ($i = 0; $i < $perHour; $i++) {
                $choice = rand(0, 1) ? 'bull' : 'bear';

                // simulation légère de tendance : 55 % bull, 45 % bear
                if (rand(0, 100) < 55) {
                    $choice = 'bull';
                } else {
                    $choice = 'bear';
                }

                DB::table('votes')->insert([
                    'choice' => $choice,
                    'farcaster_fid' => null,
                    'fingerprint' => substr(md5(mt_rand()), 0, 16),
                    'created_at' => $timestamp->copy()->addMinutes(rand(0, 59)),
                    'updated_at' => $timestamp,
                ]);

                $total++;
            }
        }

        $this->info("✅ $total votes insérés sur $hours heures (~$perHour/h).");
        return 0;
    }
}
