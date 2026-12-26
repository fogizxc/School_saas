<?php

namespace App\Http\Controllers\MyParent;
use App\Http\Controllers\Controller;
use App\Models\StudentDailyAttendance;
use App\Repositories\StudentRepo;
use Illuminate\Support\Facades\Auth;

class MyController extends Controller
{
    protected $student;
    public function __construct(StudentRepo $student)
    {
        $this->student = $student;
    }

    public function children()
    {
        $students = $this->student->getRecord(['my_parent_id' => Auth::id()])->with(['my_class', 'section'])->get();
        $userIds = $students->pluck('user_id')->filter()->all();
        $attByStudent = !empty($userIds)
            ? StudentDailyAttendance::withoutGlobalScopes()
                ->whereIn('student_id', $userIds)
                ->selectRaw("student_id, COUNT(*) as total_days, SUM(CASE WHEN status IN ('present', 'excused') THEN 1 ELSE 0 END) as present_days")
                ->groupBy('student_id')
                ->toBase()
                ->get()
                ->keyBy('student_id')
            : collect();

        $attendanceStanding = [];
        foreach ($students as $st) {
            $stats = $attByStudent->get($st->user_id);
            $total = (int) ($stats->total_days ?? 0);
            if ($total === 0) {
                $attendanceStanding[$st->id] = ['label' => 'Not marked yet', 'class' => 'text-muted'];
                continue;
            }

            $present = (int) ($stats->present_days ?? 0);
            $rate = (int) round(($present / $total) * 100);
            [$tier, $cls] = match (true) {
                $rate >= 90 => ['Excellent', 'text-success'],
                $rate >= 75 => ['Good Standing', 'text-info'],
                default => ['Needs Attention', 'text-warning'],
            };
            $attendanceStanding[$st->id] = ['label' => $rate . '% (' . $tier . ')', 'class' => $cls];
        }

        return view('pages.parent.children', [
            'students' => $students,
            'attendanceStanding' => $attendanceStanding,
        ]);
    }

}
