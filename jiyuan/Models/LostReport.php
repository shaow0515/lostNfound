<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Models;

use App\States\OpenState;
use App\States\ProcessingState;
use App\States\ReportState;
use App\States\WithdrawnState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LostReport extends Model
{
    protected $table = 'lost_reports';
    protected $fillable = ['title', 'category', 'description', 'location', 'lost_date'];
    protected $casts = ['lost_date' => 'date:Y-m-d'];
    protected $hidden = ['photo_path'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Reporter::class, 'user_id', 'user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ReportEvent::class, 'report_id')->orderBy('id');
    }

    public function state(): ReportState
    {
        return match ($this->status) {
            'Open' => new OpenState(),
            'Withdrawn' => new WithdrawnState(),
            'In progress', 'Recovered' => new ProcessingState(),
            default => throw new \LogicException('Unknown report state.'),
        };
    }

    public function withdraw(): void
    {
        $this->state()->withdraw($this);
    }

    public function publicData(): array
    {
        // API deliberately omits reporter identity, photograph and private history.
        return [
            'reportId' => $this->id, 'title' => $this->title, 'category' => $this->category,
            'description' => $this->description, 'location' => $this->location,
            'lostDate' => $this->lost_date->format('Y-m-d'), 'status' => $this->status,
            'updatedAt' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
