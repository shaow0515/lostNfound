<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Notification entity (shared with Module 1; local mirror for the demo API).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module1\Models;

use App\Core\Model;

class Notification extends Model
{
    protected static string $table = 'notifications';

    protected static array $fillable = [
        'user_id',
        'request_id',
        'title',
        'message',
        'type',
        'related_reference',
        'is_read',
    ];

    protected static array $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'is_read' => 'bool',
    ];

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->is_read = 1;
            $this->save();
        }
    }
}
