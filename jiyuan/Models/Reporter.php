<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reporter extends Model
{
    protected $table = 'lost_reporters';
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['user_id', 'name'];

    public function reports(): HasMany
    {
        return $this->hasMany(LostReport::class, 'user_id', 'user_id');
    }
}
