<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class StudentTransferCertificate extends Model
{
    use BelongsToSchool;

    protected $table = 'student_transfer_certificates';

    protected $fillable = [
        'school_id',
        'student_id',
        'certificate_no',
        'certificate_type',
        'reason_for_leaving',
        'conduct_rating',
        'library_cleared',
        'fees_cleared',
        'issued_date',
        'signed_by_principal',
        'principal_remarks',
        'verification_code',
    ];

    public function student()
    {
        return $this->belongsTo(StudentRecord::class, 'student_id');
    }
}
