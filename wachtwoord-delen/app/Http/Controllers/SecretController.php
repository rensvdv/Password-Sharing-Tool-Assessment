<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSecretRequest;
use App\Services\SecretService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SecretController extends Controller
{
    public function __construct(private SecretService $secrets) {}

    public function create(): View
    {
        return view('secrets.create', ['lifetimes' => SecretService::LIFETIMES]);
    }

    public function store(StoreSecretRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $token = $this->secrets->create(
            $data['password'],
            $data['expires_in'],
            $request->boolean('unlimited') ? null : (int) $data['max_views'],
        );

        return redirect()->route('secrets.create')->with('link', route('secrets.show', $token));
    }

    public function show(string $token): View|Response
    {
        return $this->secrets->isAvailable($token)
            ? view('secrets.show', ['token' => $token])
            : $this->gone();
    }

    public function reveal(string $token): View|Response
    {
        $result = $this->secrets->reveal($token);

        return $result ? view('secrets.reveal', $result) : $this->gone();
    }

    private function gone(): Response
    {
        return response()->view('secrets.gone', status: 404);
    }
}
