<?php

namespace App\Models;

use Eloquent;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClassFeeStructureItem extends Eloquent
{
    use HasFactory;

    protected $fillable = [
        'class_fee_structure_id',
        'fee_component_id',
        'term_1_amount',
        'requirement_type',
        'billing_type',
        'is_included',
        'applicable_condition',
    ];

    protected $casts = [
        'term_1_amount' => 'decimal:2',
        'is_included' => 'boolean',
    ];

    public function structure()
    {
        return $this->belongsTo(ClassFeeStructure::class, 'class_fee_structure_id');
    }

    public function component()
    {
        return $this->belongsTo(FeeComponent::class, 'fee_component_id');
    }
}
