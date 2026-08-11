<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentSequenceItem extends Model
{
    protected $table = 'content_sequence_items';

    protected $fillable = ['content_sequence_id', 'filename', 'type', 'order'];

    public function sequence()
    {
        return $this->belongsTo(ContentSequence::class, 'content_sequence_id');
    }
}
