<?php
// Module owner: Ng Shao Wei

declare(strict_types=1);

namespace App\Integration;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FoundRecord extends Model
{
    protected $table = 'found_items';
    protected $connection = 'shared_claims';
    protected $guarded = [];

    public function details(): HasOne
    {
        return $this->hasOne(FoundRecordDetails::class, 'found_item_id');
    }
}
