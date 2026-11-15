<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ParentTeacherMessage;
use App\Models\AttendanceExcuse;
use App\Models\HomeroomThought;
use App\User;
use Illuminate\Support\Facades\Auth;

class AcademicCollaborationService
{
    protected static $assignmentsChecked = false;
    protected static $messagesChecked = false;
    protected static $excusesChecked = false;
    protected static $thoughtsChecked = false;

    /**
     * Ensure baseline demo assignments exist in DB
     */
    public static function ensureBaselineAssignments()
    {
        if (self::$assignmentsChecked) {
            return;
        }
        self::$assignmentsChecked = true;

        if (Assignment::count() === 0) {
            $teacher = User::where('user_type', 'teacher')->first() ?? User::first();
            $teacherId = $teacher ? $teacher->id : 1;

            $a1 = Assignment::create([
                'teacher_id' => $teacherId,
                'class_name' => 'Grade 5-B',
                'subject_name' => 'General Science',
                'title' => 'Science Lab 3: Photosynthesis & Light Spectrum',
                'instructions' => 'Conduct experiment on wavelength absorption and document chloroplast reaction rates. Attach 2-page lab report with graphs.',
                'due_date' => now()->addDays(3),
                'points' => 100,
                'category' => 'Lab Report',
                'status' => 'active',
            ]);

            $a2 = Assignment::create([
                'teacher_id' => $teacherId,
                'class_name' => 'Grade 5-B',
                'subject_name' => 'English Language',
                'title' => 'English Reading: Chapter 8 Literary Analysis',
                'instructions' => 'Read Chapter 8 of To Kill a Mockingbird and answer questions 1-5 regarding narrative tone and character dialogue.',
                'due_date' => now()->addDays(5),
                'points' => 100,
                'category' => 'Homework',
                'status' => 'active',
            ]);

            $a3 = Assignment::create([
                'teacher_id' => $teacherId,
                'class_name' => 'Grade 5-B',
                'subject_name' => 'Mathematics',
                'title' => 'Math Problem Set: Algebraic Factorization',
                'instructions' => 'Complete exercises 4A through 4D on page 84. Step-by-step working required for all 12 problems.',
                'due_date' => now()->addDays(7),
                'points' => 50,
                'category' => 'Homework',
                'status' => 'active',
            ]);

            $student = User::where('user_type', 'student')->first() ?? User::first();
            if ($student) {
                AssignmentSubmission::create([
                    'assignment_id' => $a2->id,
                    'student_id' => $student->id,
                    'notes' => 'Completed all questions with textual citations from pages 92-108.',
                    'file_path' => 'English_Ch8_Analysis_Rohan.pdf',
                    'submitted_at' => now()->subDay(),
                    'score' => 94,
                    'grade' => 'A+',
                    'feedback' => 'Exceptional literary analysis and thoughtful citations. Well done!',
                    'status' => 'graded',
                    'graded_by' => $teacherId,
                    'graded_at' => now()->subHours(6),
                ]);
            }
        }
    }

    /**
     * Ensure baseline parent-teacher messages exist
     */
    public static function ensureBaselineMessages()
    {
        if (self::$messagesChecked) {
            return;
        }
        self::$messagesChecked = true;

        if (ParentTeacherMessage::count() < 4) {
            $parent = User::where('user_type', 'parent')->first();
            $teacher = User::where('user_type', 'teacher')->first();
            $student = User::where('user_type', 'student')->first();

            if (ParentTeacherMessage::where('subject', 'Upcoming Parent-Teacher Interactive Conference')->count() === 0) {
                ParentTeacherMessage::create([
                    'parent_id' => $parent ? $parent->id : 1,
                    'teacher_id' => $teacher ? $teacher->id : 1,
                    'student_id' => $student ? $student->id : 1,
                    'recipient_name' => 'Mrs. Davis (Homeroom Teacher)',
                    'subject' => 'Upcoming Parent-Teacher Interactive Conference',
                    'message' => 'We would love to schedule a slot during the 10:00 AM - 11:30 AM morning window if still available. Thank you!',
                    'reply' => null,
                    'status' => 'pending',
                    'created_at' => now()->subMinutes(15),
                ]);
            }

            if (ParentTeacherMessage::where('subject', 'Science Fair Project Materials Question')->count() === 0) {
                ParentTeacherMessage::create([
                    'parent_id' => $parent ? $parent->id : 1,
                    'teacher_id' => $teacher ? $teacher->id : 1,
                    'student_id' => $student ? $student->id : 1,
                    'recipient_name' => 'Mrs. Davis (Science Teacher)',
                    'subject' => 'Science Fair Project Materials Question',
                    'message' => 'Hello Mrs. Davis, Leo mentioned needing specific LEDs for the photosynthesis model. Does the school lab supply these or should we purchase them?',
                    'reply' => 'Certainly! The school laboratory will provide all standard 5V LED modules and circuit boards during Wednesday workshop sessions.',
                    'status' => 'replied',
                    'replied_at' => now()->subHours(2),
                    'created_at' => now()->subHours(3),
                ]);
            }

            if (ParentTeacherMessage::where('subject', 'Mathematics Progress & Term Review')->count() === 0) {
                ParentTeacherMessage::create([
                    'parent_id' => $parent ? $parent->id : 1,
                    'teacher_id' => $teacher ? $teacher->id : 1,
                    'student_id' => $student ? $student->id : 1,
                    'recipient_name' => 'Mrs. Davis (Class Teacher)',
                    'subject' => 'Mathematics Progress & Term Review',
                    'message' => 'Marcus really enjoyed solving yesterday’s geometry assignment. We wanted to confirm if the upcoming chapter test will include coordinate geometry?',
                    'reply' => 'Yes Elena! Area, perimeter, and basic coordinates are included. Marcus has shown solid mastery in our practice drills.',
                    'status' => 'replied',
                    'replied_at' => now()->subDay(),
                    'created_at' => now()->subDays(1),
                ]);
            }

            if (ParentTeacherMessage::where('subject', 'Literature Unit Reading List Inquiry')->count() === 0) {
                ParentTeacherMessage::create([
                    'parent_id' => $parent ? $parent->id : 1,
                    'teacher_id' => $teacher ? $teacher->id : 1,
                    'student_id' => $student ? $student->id : 1,
                    'recipient_name' => 'Mrs. Davis (Literature Teacher)',
                    'subject' => 'Literature Unit Reading List Inquiry',
                    'message' => 'Could you please share the recommended literature books for Grade 5-B for the upcoming term so we can prepare early?',
                    'reply' => null,
                    'status' => 'pending',
                    'created_at' => now()->subDays(2),
                ]);
            }

            if (ParentTeacherMessage::where('subject', 'Chess Tournament Absence Notification')->count() === 0) {
                ParentTeacherMessage::create([
                    'parent_id' => $parent ? $parent->id : 1,
                    'teacher_id' => $teacher ? $teacher->id : 1,
                    'student_id' => $student ? $student->id : 1,
                    'recipient_name' => 'Mrs. Davis (Class Teacher)',
                    'subject' => 'Chess Tournament Absence Notification',
                    'message' => 'Tariq will be participating in the inter-school championship this Friday. We have submitted the official consent form.',
                    'reply' => 'Wonderful news! We will ensure his attendance is recorded as school-duty excused and congratulate him in homeroom.',
                    'status' => 'replied',
                    'replied_at' => now()->subDays(3),
                    'created_at' => now()->subDays(4),
                ]);
            }
        }
    }

    /**
     * Ensure baseline attendance excuses exist
     */
    public static function ensureBaselineExcuses()
    {
        if (self::$excusesChecked) {
            return;
        }
        self::$excusesChecked = true;

        if (AttendanceExcuse::count() === 0) {
            $student = User::where('user_type', 'student')->first();
            $parent = User::where('user_type', 'parent')->first();

            AttendanceExcuse::create([
                'student_id' => $student ? $student->id : 1,
                'submitted_by' => $parent ? $parent->id : 1,
                'excuse_date' => now()->subDays(2)->toDateString(),
                'reason' => 'Medical dental procedure',
                'remarks' => 'Doctor clinic note attached. Student Leo Jenkins had wisdom tooth extraction and was excused for Thursday afternoon.',
                'status' => 'approved',
                'reviewed_by' => 1,
                'reviewed_at' => now()->subDays(1),
            ]);

            AttendanceExcuse::create([
                'student_id' => $student ? $student->id : 1,
                'submitted_by' => $parent ? $parent->id : 1,
                'excuse_date' => now()->addDays(1)->toDateString(),
                'reason' => 'Annual Orthodontist Consultation',
                'remarks' => 'Requesting partial leave from 1:30 PM for scheduled specialist checkup. Will catch up on tutorial clinic.',
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Ensure baseline homeroom thoughts exist
     */
    public static function ensureBaselineThoughts()
    {
        if (self::$thoughtsChecked) {
            return;
        }
        self::$thoughtsChecked = true;

        if (HomeroomThought::count() === 0) {
            $teacher = User::where('user_type', 'teacher')->first();

            HomeroomThought::create([
                'teacher_id' => $teacher ? $teacher->id : 1,
                'class_name' => 'Grade 5-B',
                'quote' => 'Curiosity is the wick in the candle of learning. Every question asked brings you one step closer to discovery.',
                'author' => 'Mrs. Davis • Homeroom Teacher',
                'date_for' => now()->toDateString(),
                'is_active' => true,
            ]);
        }
    }
}
