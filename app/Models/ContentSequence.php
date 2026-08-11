<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentSequence extends Model
{
    protected $table = 'content_sequences';

    protected $fillable = ['name', 'slide_duration_seconds'];

    public function items()
    {
        return $this->hasMany(ContentSequenceItem::class, 'content_sequence_id')->orderBy('order');
    }
}
