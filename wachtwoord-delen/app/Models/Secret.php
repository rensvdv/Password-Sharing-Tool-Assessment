<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Secret extends Model
{
    protected $fillable = ['token_hash', 'ciphertext', 'remaining_views', 'expires_at'];

    protected $hidden = ['token_hash', 'ciphertext'];

    protected function casts(): array
    {
        return ['remaining_views' => 'integer', 'expires_at' => 'datetime'];
    }

    /** Niet verlopen en nog minstens een keer te bekijken. */
    public function scopeAvailable(Builder $query): void
    {
        $query
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn (Builder $q) => $q->whereNull('remaining_views')->orWhere('remaining_views', '>', 0));
    }

    public function scopeExpired(Builder $query): void
    {
        $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
    }
}
