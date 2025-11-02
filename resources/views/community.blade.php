@extends('layout')

@section('content')
<div class="max-w-xl mx-auto px-4 py-6">
  <h1 class="text-2xl font-semibold mb-4">Share</h1>

  <p class="text-slate-300 mb-4">
    Tell Farcaster how you feel today — copy a prefilled message and post it.
  </p>

  <div class="space-y-3">
    <button id="btn-share-bull" class="w-full px-4 py-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-medium">
      I’m bullish — what about you?
    </button>
    <button id="btn-share-bear" class="w-full px-4 py-3 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-medium">
      I’m bearish — what about you?
    </button>
  </div>

  <p id="share-status" class="text-sm text-slate-400 mt-4"></p>

  <div class="mt-6">
    <a href="{{ url('/') }}" class="text-indigo-300 hover:underline">← Back to home</a>
  </div>
</div>

<script>
function copyText(t) {
  navigator.clipboard.writeText(t).then(() => {
    document.getElementById('share-status').textContent = 'Copied to clipboard. Open Warpcast and paste!';
  }).catch(() => {
    document.getElementById('share-status').textContent = 'Copy failed. You can select and copy manually.';
  });
}
document.getElementById('btn-share-bull').addEventListener('click', () => copyText('I’m bullish — what about you? #BullBear'));
document.getElementById('btn-share-bear').addEventListener('click', () => copyText('I’m bearish — what about you? #BullBear'));
</script>
@endsection
