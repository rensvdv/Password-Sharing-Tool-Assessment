@extends('layouts.app')
@section('title', 'Wachtwoord bekijken')

@section('content')
    <h1 class="mb-3 text-2xl font-bold">Er is een wachtwoord met je gedeeld</h1>
    <p class="mb-6 text-slate-600">Bekijk het pas als je het meteen kunt opslaan. Elke keer tonen telt als een gebruik van de link.</p>

    <form method="POST" action="{{ route('secrets.reveal', $token) }}">
        @csrf
        <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">Toon wachtwoord</button>
    </form>
@endsection
