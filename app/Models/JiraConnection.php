<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JiraConnection extends Model
{
    protected $fillable = [
        'access_token',
        'refresh_token',
        'cloud_id',
        'site_url',
        'site_name',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /**
     * There's only ever one Jira connection for this app instance.
     */
    public static function current(): ?self
    {
        return static::query()->latest('id')->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
    
    public function getValidAccessToken(): ?string
    {
        if (!$this->isExpired() || !$this->refresh_token) {
            return $this->access_token;
        }

        $response = \Illuminate\Support\Facades\Http::asJson()->post(
            config('services.jira.token_url'),
            [
                'grant_type' => 'refresh_token',
                'client_id' => config('services.jira.client_id'),
                'client_secret' => config('services.jira.client_secret'),
                'refresh_token' => $this->refresh_token,
            ]
        );

        if ($response->failed()) {
            \Log::warning('[Jira] Token refresh failed', ['response' => $response->json()]);
            return $this->access_token;
        }

        $tokens = $response->json();

        $this->update([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? $this->refresh_token,
            'expires_at' => isset($tokens['expires_in'])
                ? now()->addSeconds((int) $tokens['expires_in'])
                : null,
        ]);

        return $this->access_token;
    }
}