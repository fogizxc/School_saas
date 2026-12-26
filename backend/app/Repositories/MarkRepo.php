<?php

namespace App\Repositories;

use App\Models\Grade;
use App\Models\Mark;

class MarkRepo
{
    public function getGrade($total, $class_type_id)
    {
        if($total < 1) { return NULL; }

        $grades = Grade::where(['class_type_id' => $class_type_id])->get();

        if($grades->count() > 0){
            $gr = $grades->where('mark_from', '<=', $total)->where('mark_to', '>=', $total);
            return $gr->count() > 0 ? $gr->first() : $this->getGrade2($total);
        }
        return $this->getGrade2($total);
    }

    public function getGrade2($total)
    {
        $grades = Grade::whereNull('class_type_id')->get();
        if($grades->count() > 0){
            return $grades->where('mark_from', '<=', $total)->where('mark_to', '>=', $total)->first();
        }
        return NULL;
    }

    public function getSubTotalTerm($st_id, $sub_id, $term, $class_id, $year)
    {
        $tex = 'tex' . $term;

        return Mark::where([
            'student_id' => $st_id,
            'subject_id' => $sub_id,
            'my_class_id' => $class_id,
            'year' => $year,
        ])->where($tex, '>', 0)->value($tex);
    }

    public function getExamTotalTerm($exam, $st_id, $class_id, $year)
    {
        $d = ['student_id' => $st_id, 'exam_id' => $exam->id, 'my_class_id' => $class_id, 'year' => $year];

        $tex = 'tex' . $exam->term;
        return Mark::where($d)->sum($tex);
    }

    public function getExamAvgTerm($exam, $st_id, $class_id, $sec_id, $year)
    {
        $d = ['student_id' => $st_id, 'exam_id' => $exam->id, 'my_class_id' => $class_id, 'section_id' => $sec_id, 'year' => $year];

        $tex = 'tex' . $exam->term;
        $avg = Mark::where($d)->where($tex, '>', 0)->avg($tex);

        return round((float) $avg, 1);
    }

    public function getSubCumTotal($tex3, $st_id, $sub_id, $class_id, $year)
    {
        $tex1 = $this->getSubTotalTerm($st_id, $sub_id, 1, $class_id, $year);
        $tex2 = $this->getSubTotalTerm($st_id, $sub_id, 2, $class_id, $year);
        return $tex1 + $tex2 + $tex3;
    }

    public function getSubCumAvg($tex3, $st_id, $sub_id, $class_id, $year)
    {
        $count = 0;
        $tex1 = $this->getSubTotalTerm($st_id, $sub_id, 1, $class_id, $year);
        $count = $tex1 ? $count + 1 : $count;
        $tex2 = $this->getSubTotalTerm($st_id, $sub_id, 2, $class_id, $year);
        $count = $tex2 ? $count + 1 : $count;
        $count = $tex3 ? $count + 1 : $count;
        $total = $tex1 + $tex2 + $tex3;

        return ($total > 0) ? round($total/$count, 1) : 0;
    }

    public function getSubjectMark($exam, $class_id, $sub_id, $st_id, $year)
    {
        $d = ['exam_id' => $exam->id, 'my_class_id' => $class_id, 'subject_id' => $sub_id, 'student_id' => $st_id, 'year' => $year];
        $tex = 'tex' . $exam->term;

        return Mark::where($d)->value($tex);
    }

    public function getSubPos($st_id, $exam, $class_id, $sub_id, $year)
    {
        $d = ['exam_id' => $exam->id, 'my_class_id' => $class_id, 'subject_id' => $sub_id, 'year' => $year];
        $tex = 'tex' . $exam->term;

        $sub_mk = $this->getSubjectMark($exam, $class_id, $sub_id, $st_id, $year);
        $sub_mks = Mark::where($d)->whereNotNull($tex)->orderByDesc($tex)->pluck($tex);

        return $sub_mks->count() > 0 ? $sub_mks->search($sub_mk) + 1 : null;
    }

    public function countExSubjects($exam, $st_id, $class_id, $year)
    {
        $d = ['exam_id' => $exam->id, 'my_class_id' => $class_id, 'student_id' => $st_id, 'year' => $year];
        $tex = 'tex' . $exam->term;

        if ($exam->term == 3) {
            unset($d['exam_id']);
        }

        return Mark::where($d)->whereNotNull($tex)->count();
    }

    public function getClassAvg($exam, $class_id, $year)
    {
        $d = ['exam_id' => $exam->id, 'my_class_id' => $class_id, 'year' => $year];
        $tex = 'tex' . $exam->term;

        return round((float) Mark::where($d)->avg($tex), 1);
    }

    public function getPos($st_id, $exam, $class_id, $sec_id, $year)
    {
        $d = ['student_id' => $st_id, 'exam_id' => $exam->id, 'my_class_id' => $class_id, 'section_id' => $sec_id, 'year' => $year];
        $tex = 'tex' . $exam->term;

        $my_mk = Mark::where($d)->sum($tex);

        unset($d['student_id']);
        $studentIds = Mark::where($d)->distinct()->pluck('student_id');
        if ($studentIds->isEmpty()) {
            return 1;
        }

        $all_mks = Mark::where('exam_id', $exam->id)
            ->where('my_class_id', $class_id)
            ->where('year', $year)
            ->whereIn('student_id', $studentIds)
            ->selectRaw("student_id, COALESCE(SUM({$tex}), 0) as total_score")
            ->groupBy('student_id')
            ->pluck('total_score')
            ->all();

        rsort($all_mks);
        return array_search($my_mk, $all_mks) + 1;
    }

    public function getSubjectIDs($data)
    {
        return Mark::distinct()->where($data)->pluck('subject_id');
    }

    public function getStudentIDs($data)
    {
        return Mark::distinct()->where($data)->pluck('student_id');
    }

}
