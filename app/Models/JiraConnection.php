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
}