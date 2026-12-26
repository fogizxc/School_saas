<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'sku',
        'name',
        'category',
        'quantity',
        'unit_price',
        'reorder_level',
        'location',
        'updated_by',
    ];

    protected $casts = [
        'quantity'      => 'integer',
        'unit_price'    => 'decimal:2',
        'reorder_level' => 'integer',
    ];

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isLowStock(): bool
    {
        return (int) $this->quantity <= (int) $this->reorder_level;
    }
}
