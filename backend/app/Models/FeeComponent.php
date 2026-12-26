<?php

namespace App\Models;

use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FeeComponent extends Eloquent
{
    use HasFactory, BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'school_id',
        'name',
        'code',
        'category',
        'requirement_type',
        'billing_type',
        'default_amount',
        'is_active',
        'description',
    ];

    protected $casts = [
        'default_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Standard master catalogue presets for new schools.
     */
    public static function getDefaultCatalogue(): array
    {
        return [
            [
                'name' => 'Tuition Fee',
                'code' => 'TUI',
                'category' => 'academic',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 15000.00,
                'description' => 'Standard classroom tuition and instructional delivery',
            ],
            [
                'name' => 'Examination Fee',
                'code' => 'EXAM',
                'category' => 'academic',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 2000.00,
                'description' => 'Termly assessments, examination materials, and continuous evaluation',
            ],
            [
                'name' => 'Development Levy',
                'code' => 'DEV',
                'category' => 'infrastructure',
                'requirement_type' => 'mandatory',
                'billing_type' => 'annual_one_time',
                'default_amount' => 8000.00,
                'description' => 'Annual institutional infrastructure, campus expansion, and capital development',
            ],
            [
                'name' => 'ICT & Computer Lab',
                'code' => 'ICT',
                'category' => 'infrastructure',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 2500.00,
                'description' => 'Digital learning infrastructure, computer hardware, and internet connectivity',
            ],
            [
                'name' => 'Library & Resource Fee',
                'code' => 'LIB',
                'category' => 'academic',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 1500.00,
                'description' => 'Physical and digital library access, journal subscriptions, and learning resources',
            ],
            [
                'name' => 'Sports & Co-Curricular',
                'code' => 'SPT',
                'category' => 'extracurricular',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 1500.00,
                'description' => 'Athletics, inter-house sports competitions, physical education, and club activities',
            ],
            [
                'name' => 'Science Lab Levy',
                'code' => 'LAB',
                'category' => 'academic',
                'requirement_type' => 'conditional',
                'billing_type' => 'recurring',
                'default_amount' => 3000.00,
                'description' => 'Practical consumables, chemical reagents, and lab maintenance for science classes',
            ],
            [
                'name' => 'Utility & Maintenance',
                'code' => 'UTL',
                'category' => 'facilities',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 2000.00,
                'description' => 'Electricity, clean water supply, campus hygiene, and facility upkeep',
            ],
            [
                'name' => 'Admission & Registration Fee',
                'code' => 'ADM',
                'category' => 'administrative',
                'requirement_type' => 'mandatory',
                'billing_type' => 'admission_only',
                'default_amount' => 10000.00,
                'description' => 'One-time registration, student ID card, and file setup for new admissions',
            ],
            [
                'name' => 'Transport Facility',
                'code' => 'TRN',
                'category' => 'transport',
                'requirement_type' => 'conditional',
                'billing_type' => 'recurring',
                'default_amount' => 6000.00,
                'description' => 'Dedicated daily school bus pick-and-drop service',
            ],
            [
                'name' => 'Hostel & Boarding Fee',
                'code' => 'HST',
                'category' => 'hostel',
                'requirement_type' => 'conditional',
                'billing_type' => 'recurring',
                'default_amount' => 25000.00,
                'description' => 'Residential boarding accommodation, meals, laundry, and round-the-clock pastoral care',
            ],
        ];
    }

    /**
     * Initialize catalogue for a specific school.
     */
    public static function seedSchoolCatalogue(int $schoolId): void
    {
        foreach (self::getDefaultCatalogue() as $item) {
            self::firstOrCreate(
                ['school_id' => $schoolId, 'code' => $item['code']],
                array_merge($item, ['school_id' => $schoolId, 'is_active' => true])
            );
        }
    }

    public function items()
    {
        return $this->hasMany(ClassFeeStructureItem::class, 'fee_component_id');
    }
}
