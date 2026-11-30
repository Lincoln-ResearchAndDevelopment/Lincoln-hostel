<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomAssignmentHistory extends Model
{
    use \App\Models\Concerns\BelongsToCampus;

    protected $fillable = [
        'student_id', 'room_id', 'bed_id', 'hostel_id', 'room_label', 'hostel_name',
        'bed_label', 'semester', 'action', 'performed_by', 'batch',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
