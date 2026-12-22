<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantMessage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'sender',
        'content',
        'cited_records',
        'query_metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'cited_records' => 'array',
            'query_metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AssistantConversation::class, 'conversation_id');
    }
}
