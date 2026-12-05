<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'name',
        'description',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function promotions(): HasMany
    {
        return $this->hasMany(EventPromotion::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function acceptsCustomers(): bool
    {
        return $this->status === 'active'
            && $this->start_date->lte(today())
            && $this->end_date->gte(today());
    }
}
