<?php
// Module owner: Ng Shao Wei.

declare(strict_types=1);

namespace App\Integration;

use Illuminate\Database\Eloquent\Model;

class FoundRecord extends Model
{
    protected $table = 'found_items';
    protected $connection = 'shared_claims';
    protected $guarded = [];
}
