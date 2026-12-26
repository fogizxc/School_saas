<?php

namespace App\Helpers;

use App\Models\Exam;
use App\Models\ExamRecord;
use App\Models\Grade;
use App\Models\Mark;
use Illuminate\Database\Eloquent\Collection;

class Mk extends Qs
{
    public static function examIsLocked()
    {
        return self::getSetting('lock_exam');
    }

    public static function getRemarks()
    {
        return ['Average', 'Credit', 'Distinction', 'Excellent', 'Fail', 'Fair', 'Good', 'Pass', 'Poor', 'Very Good', 'Very Poor'];
    }

    /** ADD ORDINAL SUFFIX TO POSITION **/
    public static function getSuffix($number)
    {
        if ($number < 1) {
            return null;
        }

        $ends = ['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'];
        $suffix = ($number % 100 >= 11 && $number % 100 <= 13) ? 'th' : $ends[$number % 10];

        return $number . '<sup>' . $suffix . '</sup>';
    }

    /*Get Subject Total Per Term*/
    public static function getSubTotalTerm($st_id, $sub_id, $term, $class_id, $year)
    {
        $tex = 'tex' . $term;
        $val = Mark::where(['student_id' => $st_id, 'subject_id' => $sub_id, 'my_class_id' => $class_id, 'year' => $year])
            ->where($tex, '>', 0)
            ->value($tex);

        return $val !== null ? $val : '-';
    }

    private static function countByGradePrefixes(Collection $marks, array $prefixes): int
    {
        $like = Qs::likeOperator();
        $gradeIds = Grade::where(function ($q) use ($like, $prefixes) {
            foreach ($prefixes as $prefix) {
                $q->orWhere('name', $like, $prefix);
            }
        })->pluck('id')->all();

        return self::markGradeFilter($marks, $gradeIds);
    }

    public static function countDistinctions(Collection $marks)
    {
        return self::countByGradePrefixes($marks, ['A%', 'B%']);
    }

    public static function countPasses(Collection $marks)
    {
        return self::countByGradePrefixes($marks, ['D%', 'E%']);
    }

    public static function countCredits(Collection $marks)
    {
        return self::countByGradePrefixes($marks, ['C%']);
    }

    public static function countFailures(Collection $marks)
    {
        return self::countByGradePrefixes($marks, ['F%']);
    }

    public static function countStudents($exam_id, $class_id, $section_id, $year)
    {
        $d = ['exam_id' => $exam_id, 'my_class_id' => $class_id, 'section_id' => $section_id, 'year' => $year];
        return Mark::where($d)->distinct()->count('student_id');
    }

    protected static function markGradeFilter(Collection $marks, $gradeIDS)
    {
        return $marks->filter(function($mks) use ($gradeIDS){
            return in_array($mks->grade_id, $gradeIDS);
        })->count();
    }

    public static function countSubjectsOffered(Collection $mark)
    {
        return $mark->filter(function($mk) {
            return ($mk->tca + $mk->exm) > 0 ;
        })->count();
    }

    /*Get Exam Avg Per Term*/
    public static function getTermAverage($st_id, $term, $year)
    {
        $exam = self::getExamByTerm($term, $year);
        $d = ['exam_id' => $exam->id, 'student_id' => $st_id, 'year' => $year];

        if($term < 3){
            $exr = ExamRecord::where($d);
            $avg = $exr->first()->ave ?: NULL;
            return $avg > 0 ? round($avg, 1) : $avg;
        }

        $mk = Mark::where($d)->whereNotNull('tex3');
        $avg = $mk->select('tex3')->avg('tex3');
        return round($avg, 1);
    }

    public static function getTermTotal($st_id, $term, $year)
    {
        $exam = self::getExamByTerm($term, $year);
        $d = ['exam_id' => $exam->id, 'student_id' => $st_id, 'year' => $year];

        if($term < 3){
            return ExamRecord::where($d)->first()->total ?? NULL;
        }

        $mk = Mark::where($d)->whereNotNull('tex3');
        return $mk->select('tex3')->sum('tex3');
    }

    public static function getExamByTerm($term, $year)
    {
        $d = ['term' => $term, 'year' => $year];
        return Exam::where($d)->first();
    }

    public static function getGradeList($class_type_id)
    {
        $grades = Grade::where(['class_type_id' => $class_type_id])->orderBy('name')->get();

        if($grades->count() < 1){
            $grades = Grade::whereNull('class_type_id')->orderBy('name')->get();
        }
        return $grades;
    }

    /**
     * If Class/Section is Changed in Same Year,
     * Delete Marks/ExamRecord of Previous Class/Section
     *
     * @param int $st_id
     * @param int $class_id
     * @return bool
     * @static
     */
    public static function deleteOldRecord($st_id, $class_id)
    {
        $d = ['student_id' => $st_id, 'year' => self::getCurrentSession()];

        $marks = Mark::where('my_class_id', '<>', $class_id)->where($d);
        if ((clone $marks)->exists()) {
            ExamRecord::where('my_class_id', '<>', $class_id)->where($d)->delete();
            $marks->delete();
        }
        return true;
    }

}
