<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'sender_id',
        'subject',
        'message',
        'status',
        'reviewed_at',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // Readable number shown to users instead of the raw id, e.g. MS-2611-0007
    public function getReferenceAttribute(): string
    {
        return 'MS-' . $this->created_at?->format('ym') . '-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }
}
