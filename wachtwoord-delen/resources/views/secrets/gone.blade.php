@extends('layouts.app')
@section('title', 'Niet meer beschikbaar')

@section('content')
    <h1 class="mb-3 text-2xl font-bold">Niet meer beschikbaar</h1>
    <p class="mb-6 text-slate-600">Deze link bestaat niet, is verlopen of is al gebruikt. Vraag de afzender om een nieuwe link.</p>
    <a href="{{ route('secrets.create') }}" class="font-medium text-sky-700 underline">Zelf een wachtwoord delen</a>
@endsection
