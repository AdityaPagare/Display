<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;

class Device extends Model implements Authenticatable, JWTSubject
{
    use AuthenticatableTrait;

    protected $table = 'devices';

    protected $fillable = [
        'device_id',
        'name',
        'location',
        'department',
        'site',
        'status',
        'device_secret',
        'pairing_code',
        'pairing_code_expires_at',
        'paired_at',
        'duid',
        'mac_address',
        'model',
        'manufacturer',
        'serial',
        'firmware',
        'resolution',
        'platform',
        'last_content_url',
        'last_content_type',
        'content_started_at',
        'last_seen_at',
        'last_sequence_id',
        'jira_dashboard_id',
        'powerbi_report_id',
        'powerbi_workspace_id',
        'powerbi_report_name',
        'powerbi_embed_url',
        'sharepoint_site_id',
        'sharepoint_drive_id',
        'sharepoint_item_id',
        'sharepoint_file_name',
    ];

    protected $casts = [
        'paired_at' => 'datetime',
        'pairing_code_expires_at' => 'datetime',
        'content_started_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->gt(now()->subSeconds(90));
    }

    public function getIsWarningAttribute(): bool
    {
        if (!$this->last_seen_at || $this->status !== 'paired') {
            return false;
        }
        $secondsSinceLastSeen = $this->last_seen_at->diffInSeconds(now());
        return $secondsSinceLastSeen > 90 && $secondsSinceLastSeen <= 300;
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'type' => 'device',
            'device_id' => $this->device_id,
        ];
    }
}
