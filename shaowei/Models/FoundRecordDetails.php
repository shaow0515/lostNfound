<?php
// Module owner: Ng Shao Wei

declare(strict_types=1);

namespace App\Integration;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoundRecordDetails extends Model
{
    protected $table = 'found_item_details';
    protected $primaryKey = 'found_item_id';
    protected $connection = 'shared_claims';
    protected $guarded = [];
    protected $casts = ['payload' => 'array'];
    public $incrementing = false;
    public $timestamps = false;

    public function foundRecord(): BelongsTo
    {
        return $this->belongsTo(FoundRecord::class, 'found_item_id');
    }
}
