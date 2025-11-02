@extends('layout')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-6">
  <h1 class="text-2xl font-semibold mb-4">My previous votes</h1>

  @if(session('error'))
    <div class="bg-red-500/10 border border-red-500/30 text-red-200 px-3 py-2 rounded mb-4">
      {{ session('error') }}
    </div>
  @endif

  @if($votes->count() === 0)
    <p class="text-slate-300">No votes yet.</p>
  @else
    <div class="divide-y divide-slate-700/50 rounded-lg overflow-hidden border border-slate-700/50">
      @foreach($votes as $v)
        <div class="p-3 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="px-2 py-1 rounded text-sm {{ $v->choice==='bull'?'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30':'bg-rose-500/15 text-rose-300 border border-rose-500/30' }}">
              {{ strtoupper($v->choice) }}
            </span>
            <span class="text-slate-300 text-sm">
              {{ $v->created_at->setTimezone('UTC')->format('Y-m-d H:i') }} UTC
            </span>
          </div>
        </div>
      @endforeach
    </div>

    <div class="mt-4">
      {{ $votes->onEachSide(1)->links() }}
    </div>
  @endif

  <div class="mt-6">
    <a href="{{ url('/') }}" class="text-indigo-300 hover:underline">← Back to home</a>
  </div>
</div>
@endsection

