@extends('layouts.app')
@section('title', 'Wachtwoord delen')

@section('content')
    <h1 class="mb-6 text-2xl font-bold">Wachtwoord veilig delen</h1>

    @if (session('link'))
        <div class="mb-8 rounded-md border border-emerald-300 bg-emerald-50 p-4">
            <label for="link" class="block text-sm font-medium">Je link is aangemaakt. Kopieer hem nu, hij wordt maar een keer getoond.</label>
            <div class="mt-2 flex gap-2">
                <input id="link" type="text" readonly value="{{ session('link') }}" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <button type="button" data-copy="link" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Kopieer</button>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('secrets.store') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium">Wachtwoord</label>
            <input id="password" name="password" type="password" maxlength="1000" autocomplete="off" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="expires_in" class="block text-sm font-medium">Link is geldig voor</label>
            <select id="expires_in" name="expires_in" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                @foreach ($lifetimes as $value => $label)
                    <option value="{{ $value }}" @selected(old('expires_in', '1d') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('expires_in') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="max_views" class="block text-sm font-medium">Aantal keer te bekijken (1 tot 99)</label>
            <div class="mt-1 flex items-center gap-4">
                <input id="max_views" name="max_views" type="number" min="1" max="99" value="{{ old('max_views', 1) }}" class="w-24 rounded-md border border-slate-300 px-3 py-2 disabled:bg-slate-100 disabled:text-slate-400">
                <label class="flex items-center gap-2 text-sm">
                    <input id="unlimited" name="unlimited" type="checkbox" value="1" @checked(old('unlimited'))> Onbeperkt
                </label>
            </div>
            @error('max_views') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <p id="forever-warning" hidden class="rounded-md bg-amber-50 p-3 text-sm text-amber-800">
            Let op: met "Nooit" en "Onbeperkt" samen wordt dit wachtwoord nooit automatisch gewist.
        </p>

        <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">Maak link</button>
    </form>
@endsection
