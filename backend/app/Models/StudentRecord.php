<?php

namespace App\Models;

use App\User;
use Eloquent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class StudentRecord extends Eloquent
{
    use HasFactory, BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'session', 'user_id', 'my_class_id', 'section_id', 'my_parent_id', 'dorm_id', 'dorm_room_no', 'adm_no', 'year_admitted', 'admission_date', 'roll_number', 'father_name', 'father_phone', 'mother_name', 'mother_phone', 'whatsapp_opt_out', 'student_status', 'emergency_contact_name', 'emergency_contact_phone', 'guardian1_occupation', 'guardian2_name', 'guardian2_phone', 'guardian2_relation', 'guardian2_email', 'guardian2_occupation', 'transport_required', 'transport_route', 'hostel_required', 'medical_alert', 'notes', 'wd', 'wd_date', 'grad', 'grad_date', 'house', 'age', 'school_id', 'promotion_status', 'grace_notes',
        'immunization_checklist', 'dietary_restrictions', 'authorized_pickup_info', 'compartment_subject_id', 'compartment_score',
        'apaar_id', 'pen_number', 'social_category',
    ];

    protected $casts = [
        'whatsapp_opt_out' => 'boolean',
        'transport_required' => 'boolean',
        'hostel_required' => 'boolean',
        'grad' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function my_parent()
    {
        return $this->belongsTo(User::class);
    }

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function dorm()
    {
        return $this->belongsTo(Dorm::class);
    }

    public function transportAllocation()
    {
        return $this->hasOne(TransportAllocation::class, 'student_record_id');
    }

    public function transferCertificates()
    {
        return $this->hasMany(StudentTransferCertificate::class, 'student_id');
    }

    public function credentialDispatches()
    {
        return $this->hasMany(CredentialDispatch::class, 'student_record_id');
    }
}
