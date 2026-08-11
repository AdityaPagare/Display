<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentSchedule extends Model
{
    protected $table = 'content_schedules';

    protected $fillable = [
        'name',
        'type',
        'content_url',
        'content_sequence_id',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'days_of_week',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'days_of_week' => 'array',
    ];

    public function devices()
    {
        return $this->belongsToMany(Device::class, 'content_schedule_device', 'content_schedule_id', 'device_id', 'id', 'device_id')
            ->withTimestamps();
    }

    public function sequence()
    {
        return $this->belongsTo(ContentSequence::class, 'content_sequence_id');
    }
}
