<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';
    public $timestamps = false;
    protected $guarded = ['*'];
    protected $casts = ['created_at' => 'datetime'];
}
