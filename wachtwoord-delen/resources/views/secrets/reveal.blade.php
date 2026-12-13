@extends('layouts.app')
@section('title', 'Wachtwoord')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">Het wachtwoord</h1>

    <div class="flex gap-2">
        <input id="secret" type="text" readonly value="{{ $password }}" class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono">
        <button type="button" data-copy="secret" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Kopieer</button>
    </div>

    <p class="mt-4 text-sm text-slate-600">
        @if ($remaining === null)
            Deze link kan onbeperkt opnieuw worden gebruikt, zolang hij niet verlopen is.
        @elseif ($remaining === 0)
            Dit was het laatste gebruik. Het wachtwoord is nu van de server gewist.
        @else
            Deze link kan nog {{ $remaining }} keer worden gebruikt.
        @endif
    </p>
@endsection
