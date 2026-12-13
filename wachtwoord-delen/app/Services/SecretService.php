<?php

namespace App\Services;

use App\Models\Secret;
use Carbon\CarbonInterface;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;

class SecretService
{
    public const LIFETIMES = [
        '1min' => '1 minuut',
        '1h' => '1 uur',
        '1d' => '1 dag',
        '1w' => '1 week',
        '1m' => '1 maand',
        'never' => 'Onbeperkte tijd',
    ];

    /**
     * Slaat het wachtwoord versleuteld op en geeft het token voor de link terug.
     * Het token zelf wordt nergens bewaard.
     */
    public function create(string $password, string $lifetime, ?int $maxViews): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        Secret::create([
            'token_hash' => $this->hash($token),
            'ciphertext' => $this->encrypter($token)->encryptString($password),
            'remaining_views' => $maxViews,
            'expires_at' => $this->expiresAt($lifetime),
        ]);

        return $token;
    }

    /** Controleert of de link nog werkt, zonder iets te verbruiken. */
    public function isAvailable(string $token): bool
    {
        return Secret::available()->where('token_hash', $this->hash($token))->exists();
    }

    /**
     * Verbruikt een keer en geeft het wachtwoord terug, of null als de link niet (meer) werkt.
     *
     * @return array{password: string, remaining: int|null}|null
     */
    public function reveal(string $token): ?array
    {
        return DB::transaction(function () use ($token) {
            $hash = $this->hash($token);

            // Eerst schrijven: dit vergrendelt het record, zodat twee gelijktijdige
            // verzoeken niet allebei het laatste gebruik krijgen. NULL - 1 blijft NULL.
            $claimed = Secret::available()
                ->where('token_hash', $hash)
                ->update(['remaining_views' => DB::raw('remaining_views - 1')]);

            if ($claimed === 0) {
                return null;
            }

            $secret = Secret::where('token_hash', $hash)->firstOrFail();

            $result = [
                'password' => $this->encrypter($token)->decryptString($secret->ciphertext),
                'remaining' => $secret->remaining_views,
            ];

            if ($secret->remaining_views === 0) {
                $secret->delete();
            }

            return $result;
        });
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** De sleutel hangt af van het token uit de link en van de APP_KEY. */
    private function encrypter(string $token): Encrypter
    {
        $appKey = config('app.key');

        if (str_starts_with($appKey, 'base64:')) {
            $appKey = base64_decode(substr($appKey, 7));
        }

        return new Encrypter(hash_hkdf('sha256', $token, 32, 'secret', $appKey), 'aes-256-gcm');
    }

    private function expiresAt(string $lifetime): ?CarbonInterface
    {
        return match ($lifetime) {
            '1min' => now()->addMinute(),
            '1h' => now()->addHour(),
            '1d' => now()->addDay(),
            '1w' => now()->addWeek(),
            '1m' => now()->addMonthNoOverflow(),
            'never' => null,
        };
    }
}
