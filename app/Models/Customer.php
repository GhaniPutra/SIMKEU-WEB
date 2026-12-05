<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'event_id',
        'name',
        'phone',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
