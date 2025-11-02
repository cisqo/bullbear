<?php

namespace App\Http\Controllers;

use App\Services\BtcPriceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class VoteController extends Controller
{
    // 1️⃣ Affiche la page principale
    public function index()
    {
        return view('bullbear'); // On créera cette vue à l'étape suivante
    }

    // 2️⃣ Reçoit le vote de l'utilisateur
    public function store(Request $request)
    {
        $data = $request->validate([
            'choice' => 'required|in:bull,bear',
        ]);

        $fp = hash('sha256', ($request->ip() ?? '0.0.0.0') . '|' . ($request->userAgent() ?? ''));

        // ⛔️ 1 vote max TOUTES catégories confondues sur la dernière HEURE
        $alreadyVotedThisHour = \App\Models\Vote::where('fingerprint', $fp)
            ->where('created_at', '>=', now()->subSeconds(10))
            ->exists();

        if ($alreadyVotedThisHour) {
            return response()->json([
                'ok' => false,
                'error' => 'one_per_hour',
                'message' => 'Limite atteinte : 1 vote par heure. Réessaie un peu plus tard.'
            ], 429);
        }

        \App\Models\Vote::create([
            'choice' => $data['choice'],
            'fingerprint' => $fp,
        ]);

        return response()->json(['ok' => true]);
    }

    // 3️⃣ Donne les statistiques
    public function stats()
    {
        // On compte combien de "bull" et combien de "bear"
        $bull = Vote::where('choice', 'bull')->count();
        $bear = Vote::where('choice', 'bear')->count();

        // On renvoie les deux chiffres en JSON
        return response()->json([
            'bull' => $bull,
            'bear' => $bear,
        ]);
    }



    public function series(Request $request)
    {
        // ranges possibles: minutely | hourly | daily | weekly | monthly
        $range = $request->get('range', 'daily');

        // 1) Définition de la fenêtre, du format SQLite et de la grille
        if ($range === 'hourly') {
            // 24 dernières heures, bornées en UTC à l'heure
            $from   = now()->utc()->subHours(23)->startOfHour();
            $format = "%Y-%m-%d %H:00:00";
            $steps  = 24;
            $stepFn = fn($i) => $from->copy()->addHours($i)->format('Y-m-d H:00:00'); // clé UTC
        } elseif ($range === 'daily') {
            $from = now()->utc()->subDays(13)->startOfDay();
            $format = "%Y-%m-%d";
            $steps = 14;
            $stepFn = fn($i) => $from->copy()->addDays($i)->format('Y-m-d'); // => clé UTC
        } elseif ($range === 'weekly') {
            $from = now()->utc()->startOfWeek()->subWeeks(11)->startOfDay();
            $format = "%Y-W%W";
            $steps = 12;
            $stepFn = fn($i) => $from->copy()->addWeeks($i)->format('Y-\WW');
        } elseif ($range === 'monthly') {
            $from = now()->utc()->startOfMonth()->subMonths(11);
            $format = "%Y-%m-01";
            $steps = 12;
            $stepFn = fn($i) => $from->copy()->addMonths($i)->format('Y-m-01');
        } else { // minutely
            $from = now()->utc()->subMinutes(59)->startOfMinute();
            $format = "%Y-%m-%d %H:%M:00";
            $steps = 60;
            $stepFn = fn($i) => $from->copy()->addMinutes($i)->format('Y-m-d H:i:00');
        }


        $bucketExpr = "strftime('$format', created_at)";

        // 2) Agrégations par bucket & par choice
        $rows = DB::table('votes')
            ->selectRaw("$bucketExpr as bucket, choice, COUNT(*) as c")
            ->where('created_at', '>=', $from)
            ->groupBy('bucket', 'choice')
            ->orderBy('bucket')
            ->get();

        // 3) Map bucket => ['bull' => n, 'bear' => n]
        $map = [];
        foreach ($rows as $r) {
            $b = $r->bucket;
            if (!isset($map[$b])) $map[$b] = ['bull' => 0, 'bear' => 0];
            $map[$b][$r->choice] = (int) $r->c;
        }

        // 4) Construire la grille complète + calcul % et volume
        $labels = [];
        $pct = [];
        $volume = [];

        for ($i = 0; $i < $steps; $i++) {
            $key = $stepFn($i);           // clé telle que strftime va la produire
            $labels[] = $key;

            $bull = $map[$key]['bull'] ?? 0;
            $bear = $map[$key]['bear'] ?? 0;
            $tot = $bull + $bear;

            $volume[] = $tot;
            // pct: null si aucun vote dans ce bucket (meilleure lisibilité du graphe)
            $pct[] = $tot > 0 ? round(($bull / $tot) * 100, 1) : null;
        }

        // 5) Réponse API: prête pour le nouveau graphe
        return response()->json([
            'labels' => $labels,  // timestamps (clefs buckets)
            'pct'    => $pct,     // % bullish (0..100 ou null si pas de votes)
            'volume' => $volume,  // nb total de votes par bucket
            // (on ajoutera 'btc' plus tard quand on branche l’API BTC)
        ]);
    }

    public function btcSeries(Request $request, BtcPriceService $svc)
    {
        $range = $request->get('range', 'daily');
        $data = $svc->getAlignedCloses($range); // array<float|null> longueur exacte du range
        return response()->json(['btc' => $data]);
    }

    public function myVotes(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->farcaster_fid) {
            // si pas d’auth, tu peux rediriger sur / ou afficher un message
            return redirect('/')->with('error', 'Connecte-toi pour voir ton historique.');
        }

        $votes = Vote::where('farcaster_fid', $user->farcaster_fid)
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        return view('me-votes', [
            'user' => $user,
            'votes' => $votes,
        ]);
    }

    public function share(Request $request)
    {
        $user = $request->user();
        return view('share', ['user' => $user]);
    }

    public function community(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->farcaster_fid) {
            return redirect('/')->with('error', 'Connecte-toi pour voir ta communauté.');
        }

        // —— Option Neynar (si tu as une clé) ——
        // On essaye d’obtenir la liste des FIDs suivis ; sinon on affiche un message.
        $followingFids = [];
        try {
            $apiKey = env('NEYNAR_API_KEY');
            if ($apiKey) {
                // ⚠️ endpoint illustratif (Neynar a plusieurs endpoints “social graph”)
                $resp = Http::withHeaders(['api_key' => $apiKey, 'Accept' => 'application/json'])
                    ->get('https://api.neynar.com/v2/farcaster/user/following', [
                        'fid' => $user->farcaster_fid,
                        'limit' => 200,
                    ]);
                if ($resp->ok()) {
                    $json = $resp->json();
                    // adapte selon la forme exacte renvoyée par l’API utilisée
                    $followingFids = collect($json['users'] ?? [])
                        ->pluck('fid')
                        ->filter()
                        ->map(fn($v) => (int)$v)
                        ->values()
                        ->all();
                }
            }
        } catch (\Throwable $e) {
            // silencieux : si l’API n’est pas dispo, on affiche juste un message dans la vue
        }

        $query = Vote::query();
        if (!empty($followingFids)) {
            $query->whereIn('farcaster_fid', $followingFids);
        } else {
            // si pas de clé Neynar → aucun résultat (ou on pourrait fallback global)
            $query->whereRaw('1=0');
        }

        $votes = $query->orderBy('created_at', 'desc')->paginate(25);

        return view('community', [
            'user' => $user,
            'votes' => $votes,
            'hasGraphApi' => !empty(env('NEYNAR_API_KEY')),
        ]);
    }
}
