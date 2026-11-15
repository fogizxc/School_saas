<?php

namespace App\Models;

use App\User;
use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClassFeeStructure extends Eloquent
{
    use HasFactory, BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'school_id',
        'my_class_id',
        'year',
        'version',
        'status',
        'instalment_count',
        'recurring_total',
        'annual_total',
        'total_annual_fee',
        'admission_fee_total',
        'published_by',
        'published_at',
        'notes',
    ];

    protected $casts = [
        'instalment_count' => 'integer',
        'version' => 'integer',
        'recurring_total' => 'decimal:2',
        'annual_total' => 'decimal:2',
        'total_annual_fee' => 'decimal:2',
        'admission_fee_total' => 'decimal:2',
        'published_at' => 'datetime',
    ];

    public function my_class()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function items()
    {
        return $this->hasMany(ClassFeeStructureItem::class, 'class_fee_structure_id');
    }

    public function instalments()
    {
        return $this->hasMany(FeeStructureInstalment::class, 'class_fee_structure_id')->orderBy('instalment_number');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }
}
