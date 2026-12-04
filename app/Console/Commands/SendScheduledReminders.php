<?php

namespace App\Console\Commands;

use App\Models\BookIssue;
use App\Models\Event;
use App\Models\ExamSchedule;
use App\Models\Homework;
use App\Models\LessonPlan;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\ErpNotificationService;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendScheduledReminders extends Command
{
    protected $signature = 'erp:send-reminders';
    protected $description = 'Send scheduled reminders for events, fees, homework, exams, library returns, and pending lesson plans';

    public function handle(): int
    {
        $now = Carbon::now();
        $today = $now->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();
        $inThreeDays = $now->copy()->addDays(3)->toDateString();

        $sent = 0;

        // 1. Event Reminders (1 day and 1 hour before start)
        $events1d = Event::whereBetween('start_date', [$now->copy()->addHours(23), $now->copy()->addHours(25)])->get();
        foreach ($events1d as $event) {
            $key = "reminder:event:1d:{$event->id}";
            if (Cache::add($key, true, now()->addDays(2))) {
                $this->dispatchEventReminder($event, 'Event Tomorrow', "Reminder: '{$event->title}' starts tomorrow.");
                $sent++;
            }
        }

        $events1h = Event::whereBetween('start_date', [$now->copy()->addMinutes(45), $now->copy()->addMinutes(75)])->get();
        foreach ($events1h as $event) {
            $key = "reminder:event:1h:{$event->id}";
            if (Cache::add($key, true, now()->addHours(6))) {
                $this->dispatchEventReminder($event, 'Event Starting Soon', "Reminder: '{$event->title}' starts in about 1 hour.");
                $sent++;
            }
        }

        // 2. Fee Due (3 days before) & Overdue Reminders
        $dueSoonFees = StudentFee::with('student:id,user_id,first_name,last_name')
            ->where('balance_amount', '>', 0)
            ->whereDate('due_date', $inThreeDays)
            ->get();
        $sent += $this->dispatchFeeReminders($dueSoonFees, '3d', $today, 'Fee Due Soon', 'Your fee payment of %s is due in 3 days (%s).');

        $overdueFees = StudentFee::with('student:id,user_id,first_name,last_name')
            ->where('balance_amount', '>', 0)
            ->whereDate('due_date', '<', $today)
            ->get();
        $sent += $this->dispatchFeeReminders($overdueFees, 'overdue', $today, 'Fee Payment Overdue', 'Your fee balance of %s was due on %s and is now overdue.');

        // 3. Homework Due Reminder (1 day before submission_date)
        $homeworks = Homework::with('subject:id,name')
            ->whereDate('submission_date', $tomorrow)
            ->get();
        foreach ($homeworks as $hw) {
            $key = "reminder:homework:1d:{$hw->id}";
            if (Cache::add($key, true, now()->addDays(2))) {
                $subjectName = $hw->subject?->name ?? 'Homework';
                ErpNotificationService::notifyClassSection(
                    $hw->class_id,
                    $hw->section_id,
                    'Homework Due Tomorrow',
                    "{$subjectName} homework is due tomorrow ({$tomorrow}).",
                    ['type' => 'homework_reminder', 'id' => $hw->id],
                    'homework'
                );
                $sent++;
            }
        }

        // 4. Exam Reminder (1 day before exam_date)
        $examSchedules = ExamSchedule::with(['exam:id,name', 'subject:id,name'])
            ->whereDate('exam_date', $tomorrow)
            ->get();
        foreach ($examSchedules as $sched) {
            $key = "reminder:exam:1d:{$sched->id}";
            if (Cache::add($key, true, now()->addDays(2))) {
                $subjectName = $sched->subject?->name ?? 'Subject';
                $examName = $sched->exam?->name ?? 'Exam';
                ErpNotificationService::notifyClassSection(
                    $sched->class_id,
                    $sched->section_id,
                    'Exam Tomorrow',
                    "{$examName} ({$subjectName}) is scheduled for tomorrow ({$tomorrow}).",
                    ['type' => 'exam_reminder', 'id' => $sched->id],
                    'exam',
                    true,
                    true
                );
                $sent++;
            }
        }

        // 5. Library Return Reminder (1 day before & overdue)
        $dueSoonIssues = BookIssue::with(['book:id,title', 'member:id,name,user_id,student_id'])
            ->where('status', '!=', 'returned')
            ->whereDate('due_date', $tomorrow)
            ->get();
        foreach ($dueSoonIssues as $issue) {
            $key = "reminder:library:1d:{$issue->id}";
            if (Cache::add($key, true, now()->addDays(2))) {
                $this->dispatchLibraryReminder($issue, 'Book Return Due Tomorrow', "Library book '" . ($issue->book?->title ?? 'Book') . "' is due tomorrow ({$tomorrow}).");
                $sent++;
            }
        }

        $overdueIssues = BookIssue::with(['book:id,title', 'member:id,name,user_id,student_id'])
            ->where('status', '!=', 'returned')
            ->whereDate('due_date', '<', $today)
            ->get();
        foreach ($overdueIssues as $issue) {
            $key = "reminder:library:overdue:{$issue->id}:{$today}";
            if (Cache::add($key, true, now()->addDay())) {
                $this->dispatchLibraryReminder($issue, 'Overdue Library Book', "Library book '" . ($issue->book?->title ?? 'Book') . "' was due on {$issue->due_date} and is overdue.");
                $sent++;
            }
        }

        // 6. Pending Lesson Plan Review Daily Digest
        $digestKey = "reminder:lesson_plan:digest:{$today}";
        if (Cache::add($digestKey, true, now()->addDay())) {
            $pendingCount = LessonPlan::where(function ($q) {
                $q->whereIn('status', ['pending', 'under_review', 'submitted'])
                  ->orWhereNull('reviewed_at');
            })->count();

            if ($pendingCount > 0) {
                ErpNotificationService::notifyRoles(
                    ['Admin', 'Super Admin', 'Principal'],
                    'Pending Lesson Plan Reviews',
                    "There are {$pendingCount} lesson plan(s) awaiting review.",
                    ['type' => 'lesson_plan_digest', 'count' => $pendingCount],
                    'lesson_plan'
                );
                $sent++;
            }
        }

        $this->info("Scheduled reminders processed. Dispatched {$sent} reminder batch(es).");
        return self::SUCCESS;
    }

    private function dispatchEventReminder(Event $event, string $title, string $body): void
    {
        $roles = is_array($event->roles) ? array_filter($event->roles) : [];
        if (empty($roles) || in_array('All', $roles, true) || in_array('all', $roles, true)) {
            PushNotificationService::sendToAll($title, $body, ['type' => 'event_reminder', 'id' => $event->id], 'event');
            return;
        }
        ErpNotificationService::notifyRoles($roles, $title, $body, ['type' => 'event_reminder', 'id' => $event->id], 'event');
    }

    private function dispatchFeeReminders($fees, string $bucket, string $today, string $title, string $format): int
    {
        if ($fees->isEmpty()) {
            return 0;
        }

        $studentIds = $fees->pluck('student_id')->filter()->unique()->values()->all();
        $parentMap = [];
        if (!empty($studentIds)) {
            $students = Student::with('parents:id,user_id,guardian_email')->whereIn('id', $studentIds)->get(['id', 'user_id']);
            foreach ($students as $st) {
                $parentMap[$st->id] = ErpNotificationService::resolveParentUserIdsForStudents([$st->id]);
            }
        }

        $count = 0;
        foreach ($fees as $fee) {
            $key = "reminder:fee:{$bucket}:{$fee->id}:{$today}";
            if (!Cache::add($key, true, now()->addDay())) {
                continue;
            }
            $targets = [];
            if ($fee->student?->user_id) {
                $targets[] = $fee->student->user_id;
            }
            if (!empty($parentMap[$fee->student_id])) {
                $targets = array_merge($targets, $parentMap[$fee->student_id]);
            }
            if (!empty($targets)) {
                $dueStr = $fee->due_date ? $fee->due_date->toDateString() : $today;
                ErpNotificationService::notifyUsers(
                    $targets,
                    $title,
                    sprintf($format, $fee->balance_amount, $dueStr),
                    ['type' => 'fee_reminder', 'id' => $fee->id, 'student_id' => $fee->student_id],
                    'fee'
                );
                $count++;
            }
        }
        return $count;
    }

    private function dispatchLibraryReminder(BookIssue $issue, string $title, string $body): void
    {
        $targets = [];
        if ($issue->member?->user_id) {
            $targets[] = $issue->member->user_id;
        }
        if ($issue->member?->student_id) {
            $targets = array_merge($targets, ErpNotificationService::resolveParentUserIdsForStudents([$issue->member->student_id]));
        }
        ErpNotificationService::notifyRoles(
            ['Admin', 'Super Admin', 'Librarian'],
            $title,
            $body,
            ['type' => 'library_reminder', 'id' => $issue->id],
            'library',
            $targets
        );
    }
}
