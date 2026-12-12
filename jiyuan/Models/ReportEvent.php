<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportEvent extends Model
{
    protected $table = 'lost_report_events';
    protected $fillable = ['action', 'message'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(LostReport::class, 'report_id');
    }
}
