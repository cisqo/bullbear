<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bull & Bear</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

  <style>
    :root{
      --bg: #0b1020;
      --card: #12172a;
      --text: #e5e7eb;     /* ✅ texte par défaut (dark) */
      --muted: #94a3b8;
      --line: #1f2540;
      --bull: #22c55e;
      --bear: #ef4444;
      --accent: #6477ff;
    }
    @media (prefers-color-scheme: light){
      :root{
        --bg: #f8fafc;
        --card: #ffffff;
        --text: #0f172a;   /* ✅ texte adapté en light */
        --muted: #475569;
        --line: #e5e7eb;
      }
    }

    *{ box-sizing: border-box }
    body{
      margin:0;
      background: radial-gradient(1200px 700px at 10% -20%, #101737 0%, transparent 60%), var(--bg);
      font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial;
      color: var(--text);   /* ✅ utilise la bonne couleur selon le thème */
      min-height: 100dvh;
      display: grid;
      place-items: center;
    }
    .wrap{ width: 100%; max-width: 960px; padding: 24px 16px; }

    h1{ margin:0 0 8px; font-size: clamp(28px, 4vw, 40px); letter-spacing: .3px; }
    .subtitle{ color: var(--muted); margin: 0 0 16px; }

    .panel{
      background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.01));
      border: 1px solid var(--line);
      border-radius: 16px; padding: 16px;
      box-shadow: 0 10px 30px rgba(0,0,0,.08);
    }

    /* === VUE 1 : plein écran “vote” === */
    .hero{
      min-height: calc(100dvh - 80px);
      display: grid;
      align-items: center;
      justify-items: center;
      gap: 24px;
      text-align: center;
    }
    .big-buttons{
      display: grid;
      grid-template-columns: repeat(2, minmax(240px, 1fr));
      gap: 16px;
      width: min(900px, 100%);
    }
    @media (max-width: 640px){
      .big-buttons{ grid-template-columns: 1fr; }
    }
    .btn{
      appearance: none; border: 1px solid var(--line);
      padding: clamp(18px, 4vw, 26px) clamp(18px, 4vw, 30px);
      border-radius: 16px; font-size: clamp(20px, 3.5vw, 28px); font-weight: 800;
      background: var(--card); color: var(--text); cursor: pointer;
      transition: transform .06s ease, box-shadow .2s ease, border-color .2s ease, background .2s ease;
      box-shadow: 0 10px 26px rgba(0,0,0,.12);
      display:flex; align-items:center; justify-content:center; gap:14px;
    }
    .btn:disabled{ opacity:.6; cursor:not-allowed; transform:none; }
    .btn:hover{ border-color: #7c85ff55; box-shadow: 0 14px 28px rgba(100,119,255,.18); }
    .btn:active{ transform: translateY(1px); }
    .btn-bull{
      background: linear-gradient(180deg, rgba(34,197,94,.16), rgba(34,197,94,.08));
      border-color: rgba(34,197,94,.45);
    }
    .btn-bear{
      background: linear-gradient(180deg, rgba(239,68,68,.18), rgba(239,68,68,.08));
      border-color: rgba(239,68,68,.5);
    }

    /* === VUE 2 : résultats === */
    .toolbar{ display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
    .grow{ flex:1 }
    .select{ position: relative; display:inline-block; }
    .select select{
      appearance:none; background: var(--card); color: var(--text); border:1px solid var(--line);
      padding:12px 42px 12px 14px; border-radius:12px; font-size:16px; font-weight:600; cursor:pointer;
      transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
      box-shadow: 0 6px 16px rgba(0,0,0,.07);
    }
    .select select:focus{ outline:none; border-color:#7c85ff88; box-shadow: 0 0 0 3px rgba(100,119,255,.2); }
    .select::after{
      content:""; position:absolute; right:12px; top:50%; transform:translateY(-50%);
      width: 10px; height: 10px; pointer-events:none;
      background: conic-gradient(from 225deg, var(--text) 0 25%, transparent 0 100%) -1px -1px / 12px 12px,
                  conic-gradient(from 45deg, var(--text) 0 25%, transparent 0 100%) -1px 5px / 12px 12px;
      opacity:.6;
    }
    .label{ color: var(--muted); font-size: 13px; font-weight: 700; margin-right:8px; }

    .stats{ display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px; margin-top:12px; }
    .stat{
      background: var(--card); border:1px solid var(--line); border-radius:14px; padding:12px 14px;
      display:flex; align-items:center; gap:8px; font-weight:800; font-size:16px;
    }
    .stat .tag{ font-weight:900; letter-spacing:.3px; padding:4px 8px; border-radius:999px; border:1px solid var(--line); }
    .stat.bull .tag{ color: var(--bull); border-color: rgba(34,197,94,.5); background: rgba(34,197,94,.12); }
    .stat.bear .tag{ color: var(--bear); border-color: rgba(239,68,68,.55); background: rgba(239,68,68,.12); }

    .chart-card{ margin-top:16px; }
    .muted{ color: var(--muted); font-size:.95rem; margin-top:8px; }

    /* util */
    .hidden{ display:none !important; }
  </style>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <script src="https://neynarxyz.github.io/siwn/raw/1.2.0/index.js" async></script>
</head>
<body>
  <div class="wrap">

<!-- ========== AUTH FARCASTER ========== -->
<div id="auth-area" style="margin-bottom:12px;">
  <!-- Bouton Sign-in Neynar -->
  <div
    class="neynar_signin"
    data-client_id="{{ config('services.neynar.client_id') }}"
    data-success-callback="onSignInSuccess"
    data-theme="dark">
  </div>
  <!-- Zone utilisateur connecté -->
  <div id="me" style="display:none; align-items:center; gap:8px; margin-top:8px;">
    <img id="me-pfp" src="" style="width:28px;height:28px;border-radius:50%">
    <span id="me-name"></span>
    <button id="btn-logout" class="btn-outline">Logout</button>
  </div>
</div>
<!-- ==================================== -->


    <h1>🐂 Bull vs 🐻 Bear</h1>
    <p class="subtitle">Choisis ton camp. Une fois voté, tu verras l’évolution.</p>

    <!-- VUE 1 : écran de vote (plein écran) -->
    <section id="view-vote" class="hero">
      <div class="big-buttons">
        <button class="btn btn-bull" id="btn-bull">🐂 Bull</button>
        <button class="btn btn-bear" id="btn-bear">🐻 Bear</button>
      </div>
      <p class="muted" id="status-vote"></p>
    </section>

    <!-- VUE 2 : résultats + timeframe -->
    <section id="view-results" class="panel hidden">
      <div class="toolbar">
        <strong>Merci d’avoir voté 🙌</strong>
        <div class="grow"></div>
        <div class="select">
          <span class="label">Timeframe</span>
          <select id="range">
            <option value="hourly">Hourly (24h)</option>
            <option value="daily" selected>Daily (14j)</option>
            <option value="weekly">Weekly (12 sem.)</option>

          </select>
        </div>
        <label class="label" style="display:inline-flex;align-items:center;gap:6px;margin-left:12px;">
        <input type="checkbox" id="chk-btc" checked> BTC
        </label>
        <label class="label" style="display:inline-flex;align-items:center;gap:6px;margin-left:8px;">
        <input type="checkbox" id="chk-vol" checked> Volume
        </label>
      </div>

      <div class="stats">
        <div class="stat bull"><span class="tag">BULL</span> <span id="bull">0</span></div>
        <div class="stat bear"><span class="tag">BEAR</span> <span id="bear">0</span></div>
      </div>

      <div class="panel chart-card">
        <canvas id="bb-chart" height="110"></canvas>
      </div>
      <div class="mt-6 flex items-center gap-3">
        <a href="{{ route('me.votes') }}" class="px-3 py-2 rounded-lg border border-slate-700/50 text-slate-200 hover:bg-slate-700/30">My previous votes</a>
        <a href="{{ route('share') }}" class="px-3 py-2 rounded-lg border border-slate-700/50 text-slate-200 hover:bg-slate-700/30">Share</a>
        <a href="{{ route('community') }}" class="px-3 py-2 rounded-lg border border-slate-700/50 text-slate-200 hover:bg-slate-700/30">My community</a>
      </div>
      <p class="muted" id="status"></p>
    </section>
  </div>

  <script>
  async function refreshMe() {
    const res = await fetch('/auth/me');
    const j = await res.json();
    const loginBtn = document.getElementById('btn-farcaster-login');
    const me = document.getElementById('me');
    if (j.authenticated) {
      loginBtn.style.display = 'none';
      me.style.display = 'inline-flex';
      document.getElementById('me-name').textContent = j.username ? `@${j.username}` : `FID ${j.fid}`;
      if (j.pfp_url) document.getElementById('me-pfp').src = j.pfp_url;
    } else {
      loginBtn.style.display = 'inline-block';
      me.style.display = 'none';
    }
  }
  refreshMe();

  // Ouvre la modale SIWN Neynar
  document.getElementById('btn-farcaster-login').addEventListener('click', () => {
    const el = document.createElement('div');
    el.className = 'neynar_signin';
    el.dataset.clientId = "{{ config('services.neynar.client_id') }}";
    el.dataset.successCallback = 'onSignInSuccess';
    el.dataset.theme = 'dark';
    document.body.appendChild(el);
  });

  // Callback succès → on envoie au backend pour créer la session
  async function onSignInSuccess(data) {
    try {
      const res = await fetch('/auth/farcaster/callback', {
        method: 'POST',
        headers: {
          'Content-Type':'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
          fid: data.fid,
          signer_uuid: data.signer_uuid,
          username: data.user?.username,
          display_name: data.user?.display_name,
          pfp_url: data.user?.pfp_url,
        }),
      });
      if (!res.ok) throw new Error(await res.text());
      await refreshMe();
    } catch (e) {
      console.error(e);
      alert('Login Farcaster échoué');
    }
  }

  // Logout
  document.getElementById('btn-logout').addEventListener('click', async () => {
    await fetch('/auth/logout', {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
    });
    await refreshMe();
  });
</script>

  <script>
    // DOM
    const viewVote = document.getElementById('view-vote');
    const viewResults = document.getElementById('view-results');
    const statusVoteEl = document.getElementById('status-vote');
    const statusEl = document.getElementById('status');
    const bullEl = document.getElementById('bull');
    const bearEl = document.getElementById('bear');
    const rangeEl = document.getElementById('range');
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Chart
    let chart = null;

   


    // Helpers vue
    function showVoteView(){
      viewVote.classList.remove('hidden');
      viewResults.classList.add('hidden');
    }
    function showResultsView(){
      viewResults.classList.remove('hidden');
      viewVote.classList.add('hidden');
    }

    // Local memory: mémorise le vote pendant 1h
    const LS_KEY = 'bb_voted_at';
    function hasVotedWithinHour() {
      const t = localStorage.getItem(LS_KEY);
      if (!t) return false;
      const diff = Date.now() - parseInt(t, 10);
      return diff < 60 * 60 * 1000; // 1h
    }
    function rememberVoteNow(){
      localStorage.setItem(LS_KEY, String(Date.now()));
    }

    // API calls
    async function refreshStats() {
      try {
        const r = await fetch('/stats');
        if (!r.ok) throw new Error('HTTP ' + r.status);
        const data = await r.json();
        bullEl.textContent = data.bull ?? 0;
        bearEl.textContent = data.bear ?? 0;
      } catch (e) {
        statusEl.textContent = 'Impossible de charger les stats : ' + e.message;
      }
    }


    // DualFill : remplit vert (0->courbe) et rouge (courbe->100), mais
// uniquement sur des SEGMENTS de 2 points ou plus. Aucun remplissage pour
// les points isolés ou quand toute la série est vide.
const DualFill = {
  id: 'dualFill',
  beforeDatasetDraw(chart, args) {
    const ds = chart.data.datasets[args.index];
    if (!ds || ds.label !== '% Bullish') return;

    const { ctx, chartArea, scales } = chart;
    const yAxis = scales[ds.yAxisID || 'yPct'];
    if (!yAxis) return;

    const topY = yAxis.getPixelForValue(100);
    const botY = yAxis.getPixelForValue(0);
    const points = args.meta?.data || [];
    if (!points.length) return;

    // Compte des points "définis" (non skip)
    const defined = points.filter(p => p && !p.skip);
    if (defined.length < 2) return; // ⬅️ pas de remplissage si < 2 points

    // Découper en segments contigus (ignore les gaps)
    const segments = [];
    let seg = [];
    for (const p of points) {
      if (!p || p.skip || Number.isNaN(p.x) || Number.isNaN(p.y)) {
        if (seg.length > 1) segments.push(seg);
        seg = [];
      } else {
        seg.push(p);
      }
    }
    if (seg.length > 1) segments.push(seg);

    if (!segments.length) return; // encore une sécurité

    ctx.save();

    // (A) Remplissage ROUGE: de la courbe vers 100%
    ctx.fillStyle = 'rgba(239,68,68,0.22)';
    for (const s of segments) {
      ctx.beginPath();
      // bande au-dessus (ligne horizontale à 100%)
      ctx.moveTo(s[0].x, topY);
      for (const p of s) ctx.lineTo(p.x, topY);
      // revenir en suivant la courbe (à l'envers)
      for (let i = s.length - 1; i >= 0; i--) ctx.lineTo(s[i].x, s[i].y);
      ctx.closePath();
      ctx.fill();
    }

    // (B) Remplissage VERT: de la courbe vers 0%
    ctx.fillStyle = 'rgba(34,197,94,0.25)';
    for (const s of segments) {
      ctx.beginPath();
      // tracer la courbe
      ctx.moveTo(s[0].x, s[0].y);
      for (const p of s) ctx.lineTo(p.x, p.y);
      // fermer au bas (0%)
      ctx.lineTo(s[s.length - 1].x, botY);
      ctx.lineTo(s[0].x, botY);
      ctx.closePath();
      ctx.fill();
    }

    ctx.restore();
  }
};


    async function loadSeries(range = 'daily') 
    {
      try {
        const r = await fetch('/series?range=' + encodeURIComponent(range));
        if (!r.ok) throw new Error('HTTP ' + r.status);
        const data = await r.json(); // { labels, pct, volume }

        // 👉 récupère BTC aligné
        const rb = await fetch('/btc-series?range=' + encodeURIComponent(range));
        let btc = [];
        if (rb.ok) {
          const bj = await rb.json();        // { btc: [...] }
          btc = bj.btc || [];
        }

        const ctx = document.getElementById('bb-chart');
        const showBTC = document.getElementById('chk-btc').checked;
        const showVol = document.getElementById('chk-vol').checked;

        const datasets = [
          {
            label: '% Bullish',
            data: data.pct,
            yAxisID: 'yPct',
            spanGaps: false,
            tension: 0.25,
            borderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBorderWidth: 1,
            pointBackgroundColor: 'rgba(34,197,94,1)',
            pointBorderColor: 'rgba(34,197,94,1)',
            borderColor: 'rgba(34,197,94,1)',
          },
          {
            type: 'bar',
            label: 'Volume',
            data: data.volume,
            yAxisID: 'yVol',
            backgroundColor: 'rgba(148,163,184,0.08)',
            borderWidth: 0,
            hidden: !showVol
          },
          {
            label: 'BTC (close)',
            data: btc,                       // 👈 injecte la série BTC
            yAxisID: 'yBtc',
            borderWidth: 2,
            pointRadius: 0,
            tension: 0.15,
            borderColor: 'rgba(234,179,8,1)',       // jaune
            backgroundColor: 'rgba(234,179,8,0.15)',
            fill: false,
  hidden: !document.getElementById('chk-btc').checked
          }
        ];

        const config = {
          type: 'line',
          data: { labels: data.labels, datasets },
          options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            scales: {
              yPct: {
                position: 'left', min: 0, max: 100,
                ticks: { callback: v => v + '%' },
                grid: { color: 'rgba(148,163,184,0.2)' }
              },
              yVol: {
                position: 'right', beginAtZero: true,
                grid: { drawOnChartArea: false },
                ticks: { precision: 0 }
              },
              yBtc: {
                position: 'right',
                display: (btc && btc.some(v => v !== null)), // 👈 affiche si on a des points
                grid: { drawOnChartArea: false }
              },
              x: { ticks: { autoSkip: true, maxTicksLimit: 12 } }
            },
            plugins: {
              legend: { position: 'bottom' },
              tooltip: { mode: 'index', intersect: false }
            }
          },
          plugins: [DualFill] // ton plugin actuel de remplissage
        };

        if (chart) chart.destroy();
        chart = new Chart(ctx, config);
      } catch (e) {
        statusEl.textContent = 'Impossible de charger la série : ' + e.message;
      }
    }


    async function vote(choice) {
      statusVoteEl.textContent = 'Envoi du vote...';
      document.getElementById('btn-bull').disabled = true;
      document.getElementById('btn-bear').disabled = true;
      try {
        const r = await fetch('/vote', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ choice })
        });
        if (!r.ok) {
          if (r.status === 429) {
            const data = await r.json().catch(() => ({}));
            throw new Error(data.message || 'Trop de votes, patiente un peu.');
          }
          throw new Error('HTTP ' + r.status);
        }

        // succès : on bascule sur la vue résultats
        rememberVoteNow();
        showResultsView();
        statusEl.textContent = 'Merci ! Vote enregistré.';
        await refreshStats();
        await loadSeries(rangeEl ? rangeEl.value : 'hourly');
      } catch (e) {
        statusVoteEl.textContent = 'Oups : ' + e.message;
      } finally {
        document.getElementById('btn-bull').disabled = false;
        document.getElementById('btn-bear').disabled = false;
      }
    }

    // Events
    document.getElementById('btn-bull').addEventListener('click', () => vote('bull'));
    document.getElementById('btn-bear').addEventListener('click', () => vote('bear'));
    // Quand on change le timeframe (daily/hourly/weekly/monthly)
    document.getElementById('range').addEventListener('change', (e) => {
      loadSeries(e.target.value);
    });

    // Quand on (dés)active la case BTC
    document.getElementById('chk-btc').addEventListener('change', () => {
      if (!chart) return;
      const dsIndex = chart.data.datasets.findIndex(d => d.label.startsWith('BTC'));
      if (dsIndex >= 0) {
        chart.data.datasets[dsIndex].hidden = !document.getElementById('chk-btc').checked;
        chart.update();
      }
    });

    // Quand on (dés)active la case Volume
    document.getElementById('chk-vol').addEventListener('change', () => {
      if (!chart) return;
      const dsIndex = chart.data.datasets.findIndex(d => d.label === 'Volume');
      if (dsIndex >= 0) {
        chart.data.datasets[dsIndex].hidden = !document.getElementById('chk-vol').checked;
        chart.update();
      }
    });


    // Init : si on a voté dans l'heure -> montrer résultats, sinon -> plein écran vote
    (async function init() {
      if (hasVotedWithinHour()) {
        showResultsView();
        await refreshStats();
        await loadSeries('daily');
      } else {
        showVoteView();
      }
    })();
  </script>
</body>
</html>
