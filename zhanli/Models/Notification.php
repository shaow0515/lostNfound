<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifications';
    protected $fillable = [
        'user_id', 'source_module', 'source_event_id', 'event_type', 'title', 'message',
        'reference_type', 'reference_id', 'delivery_status', 'delivered_at', 'read_at',
    ];
    protected $casts = ['delivered_at' => 'datetime', 'read_at' => 'datetime'];

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function publicData(): array
    {
        return [
            'notificationId' => $this->id,
            'eventType' => $this->event_type,
            'title' => $this->title,
            'message' => $this->message,
            'referenceType' => $this->reference_type,
            'referenceId' => $this->reference_id,
            'deliveryStatus' => $this->delivery_status,
            'deliveredAt' => $this->delivered_at?->format('Y-m-d H:i:s'),
            'readAt' => $this->read_at?->format('Y-m-d H:i:s'),
            'createdAt' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
