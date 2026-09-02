<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SharePointConnection extends Model
{
    protected $table = 'sharepoint_connections';

    protected $fillable = [
        'access_token',
        'refresh_token',
        'tenant_id',
        'account_name',
        'account_email',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /**
     * There's only ever one SharePoint connection for this app instance,
     * same pattern as PowerBiConnection::current().
     */
    public static function current(): ?self
    {
        return static::query()->latest('id')->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Return a valid AAD access token, refreshing via Microsoft's
     * OAuth token endpoint if the cached one has expired.
     */
    public function getValidAccessToken(): ?string
    {
        if (!$this->isExpired() || !$this->refresh_token) {
            return $this->access_token;
        }

        $response = \Illuminate\Support\Facades\Http::asForm()->post(
            "https://login.microsoftonline.com/{$this->tenant_id}/oauth2/v2.0/token",
            [
                'grant_type' => 'refresh_token',
                'client_id' => config('services.sharepoint.client_id'),
                'client_secret' => config('services.sharepoint.client_secret'),
                'refresh_token' => $this->refresh_token,
                'scope' => config('services.sharepoint.scope'),
            ]
        );

        if ($response->failed()) {
            \Log::warning('[SharePoint] Token refresh failed', ['response' => $response->json()]);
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
