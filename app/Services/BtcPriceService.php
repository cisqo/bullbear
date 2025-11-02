<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Arr;
use Carbon\Carbon;

class BtcPriceService
{
    /** Méta simple (utile si tu veux logger) */
    private ?string $lastProvider = null;
    private ?int    $lastStatus   = null;

    /**
     * Retourne un tableau de prix BTC aligné au timeframe demandé,
     * longueur et pas identiques à ceux de /series (labels).
     *
     * @return array<float|null>  // null si pas de donnée pour le bucket
     */
    public function getAlignedCloses(string $range): array
    {
        // 1) Grille (UTC) identique à /series
        [$from, $steps, $stepFn] = $this->gridFor($range);

        // 2) Fetch brut (CoinGecko) + cache
        $cacheKey = "btc:{$range}";
        $ttl = $this->ttlFor($range);

        $raw = Cache::remember($cacheKey, $ttl, function () use ($range) {
            return $this->fetchRawSeries($range); // [ [ts_ms, price], ... ]
        });

        // 3) Bucketisation -> clé exacte comme /series
        $buckets = $this->bucketize($range, $raw);

        // 4) Alignement à la longueur/ordre des labels de /series
        $out = [];
        for ($i = 0; $i < $steps; $i++) {
            $key = $stepFn($i);           // ex: "2025-10-21" / "2025-10-21 14:00:00"
            $out[] = $buckets[$key] ?? null;
        }

        // (facultatif) log court pour debug
        Log::info('BTC aligned', [
            'range'      => $range,
            'provider'   => $this->lastProvider,
            'status'     => $this->lastStatus,
            'raw_points' => is_array($raw) ? count($raw) : 0,
            'non_null'   => count(array_filter($out, fn($v) => $v !== null)),
        ]);

        return $out;
    }

    /** Grille temporelle (UTC) identique à /series */
    private function gridFor(string $range): array
    {
        if ($range === 'hourly') {
            // 24 dernières heures strictement à l'heure UTC
            $from = now()->utc()->subHours(23)->startOfHour();
            $steps = 24;
            $stepFn = fn($i) => $from->copy()->addHours($i)->format('Y-m-d H:00:00');
        } elseif ($range === 'weekly') {
            $from = now()->utc()->startOfWeek()->subWeeks(11)->startOfDay();
            $steps = 12;
            $stepFn = fn($i) => $from->copy()->addWeeks($i)->format('Y-\WW'); // ex: 2025-W42
        } elseif ($range === 'monthly') {
            $from = now()->utc()->startOfMonth()->subMonths(11);
            $steps = 12;
            $stepFn = fn($i) => $from->copy()->addMonths($i)->format('Y-m-01');
        } else { // daily (14 derniers jours)
            $from = now()->utc()->subDays(13)->startOfDay();
            $steps = 14;
            $stepFn = fn($i) => $from->copy()->addDays($i)->format('Y-m-d');
        }
        return [$from, $steps, $stepFn];
    }

    /** TTL cache par range */
    private function ttlFor(string $range): int
    {
        return match ($range) {
            'hourly'   => 120,  // 2 min
            'daily'    => 600,  // 10 min
            'weekly'   => 1800, // 30 min
            default    => 600,
        };
    }

    /**
     * Appel CoinGecko: /coins/bitcoin/market_chart
     * Retourne [ [ts_ms, price], ... ] ou [].
     */
    private function fetchRawSeries(string $range): array
    {
        // CoinGecko: sans "interval", on laisse l'API choisir :
        // - days ≤ 90  -> points "hourly"
        // - days > 90  -> points "daily"
        $days = match ($range) {
            'hourly'   => 2,   // ~48h de points "hourly" pour produire nos 24 dernières heures
            'daily'    => 30,  // "daily" ou "hourly" auto; on re-buckétise en jours
            'weekly'   => 120, // >90 => l'API passera en "daily", puis on agrège en semaines
            default    => 30,
        };

        try {
            $resp = Http::retry(2, 500)
                ->withHeaders([
                    'x-cg-demo-api-key' => config('services.coingecko.key', env('COINGECKO_API_KEY')),
                    'User-Agent' => 'BullBearApp/1.0',
                ])
                ->get('https://api.coingecko.com/api/v3/coins/bitcoin/market_chart', [
                    'vs_currency' => 'usd',
                    'days' => $days,
                    // 👇 IMPORTANT : pas de "interval"
                ]);

            $this->lastProvider = 'coingecko';
            $this->lastStatus   = $resp->status();

            if (!$resp->ok()) {
                Log::warning('BTC fetch failed (CoinGecko)', ['status' => $resp->status(), 'body' => $resp->body()]);
                return [];
            }

            $json = $resp->json();
            $prices = Arr::get($json, 'prices', []); // [ [ts_ms, price], ... ]
            return is_array($prices) ? $prices : [];
        } catch (\Throwable $e) {
            $this->lastProvider = 'coingecko';
            $this->lastStatus   = 0;
            Log::error('BTC fetch error (CoinGecko)', ['err' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Agrège les points provider dans nos "buckets" (UTC, mêmes clés que /series).
     * - minutely/hourly : bucket exact (startOfMinute / startOfHour).
     * - daily          : close du jour.
     * - weekly/monthly : moyenne simple des closes du bucket.
     */
    private function bucketize(string $range, array $raw): array
    {
        $out = [];

        foreach ($raw as $pair) {
            if (!is_array($pair) || count($pair) < 2) continue;
            [$ms, $price] = $pair;

            $t = Carbon::createFromTimestampMs((int)$ms)->utc();

            $key = match ($range) {
                'hourly'   => $t->copy()->startOfHour()->format('Y-m-d H:00:00'),
                'daily'    => $t->copy()->startOfDay()->format('Y-m-d'),
                'weekly'   => $t->copy()->startOfWeek()->format('Y-\WW'),
                default    => $t->copy()->startOfDay()->format('Y-m-d'),
            };

            if (!isset($out[$key])) {
                $out[$key] = [];
            }
            $out[$key][] = (float) $price;
        }

        // Reduce par bucket
        foreach ($out as $k => $arr) {
            if (in_array($range, ['weekly', 'monthly'], true)) {
                $out[$k] = array_sum($arr) / max(count($arr), 1); // moyenne
            } else {
                $out[$k] = end($arr); // "close" le plus récent du bucket
            }
        }

        return $out; // [ 'bucketKey' => floatClose, ... ]
    }
}
