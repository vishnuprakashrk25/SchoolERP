<?php

namespace App\Services;

use App\Models\ClassTeacher;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ErpNotificationService
{
    private static function senderId(): ?int
    {
        return Auth::id();
    }

    public static function notifyUser($userId, string $title, string $body, array $data = [], string $type = 'general'): void
    {
        if (empty($userId)) {
            return;
        }
        try {
            PushNotificationService::sendToUser($userId, $title, $body, $data, $type, self::senderId());
        } catch (\Throwable $e) {
            Log::warning("ErpNotificationService::notifyUser failed [{$type}]: " . $e->getMessage());
        }
    }

    public static function notifyUsers(array $userIds, string $title, string $body, array $data = [], string $type = 'general'): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return;
        }
        try {
            PushNotificationService::sendToUsers($userIds, $title, $body, $data, $type, self::senderId());
        } catch (\Throwable $e) {
            Log::warning("ErpNotificationService::notifyUsers failed [{$type}]: " . $e->getMessage());
        }
    }

    public static function notifyRoles(array $roles, string $title, string $body, array $data = [], string $type = 'general', array $extraUserIds = []): void
    {
        try {
            $userIds = PushNotificationService::resolveUserIdsForRoles($roles);
            $userIds = array_merge($userIds, $extraUserIds);
            self::notifyUsers($userIds, $title, $body, $data, $type);
        } catch (\Throwable $e) {
            Log::warning("ErpNotificationService::notifyRoles failed [{$type}]: " . $e->getMessage());
        }
    }

    public static function notifyAdmins(string $title, string $body, array $data = [], string $type = 'general', array $extraUserIds = []): void
    {
        self::notifyRoles(['super-admin', 'admin'], $title, $body, $data, $type, $extraUserIds);
    }

    public static function notifyClassSection(
        ?int $classId,
        ?int $sectionId,
        string $title,
        string $body,
        array $data = [],
        string $type = 'general',
        bool $includeParents = true,
        bool $includeTeachers = false,
        bool $includeAdmins = false
    ): void {
        if (empty($classId)) {
            return;
        }
        try {
            $userIds = [];
            $students = Student::where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->get(['id', 'user_id']);

            $studentIds = $students->pluck('id')->all();
            $userIds = array_merge($userIds, $students->pluck('user_id')->filter()->all());

            if ($includeParents && !empty($studentIds)) {
                $userIds = array_merge($userIds, self::resolveParentUserIdsForStudents($studentIds));
            }

            if ($includeTeachers) {
                $userIds = array_merge($userIds, self::resolveClassTeacherUserIds($classId, $sectionId));
            }

            if ($includeAdmins) {
                $userIds = array_merge($userIds, PushNotificationService::resolveUserIdsForRoles(['super-admin', 'admin']));
            }

            self::notifyUsers($userIds, $title, $body, $data, $type);
        } catch (\Throwable $e) {
            Log::warning("ErpNotificationService::notifyClassSection failed [{$type}]: " . $e->getMessage());
        }
    }

    public static function notifyStudent(
        ?Student $student,
        string $title,
        string $body,
        array $data = [],
        string $type = 'general',
        bool $includeStudent = true,
        bool $includeParents = true,
        bool $includeClassTeacher = false,
        bool $includeAdmins = false
    ): void {
        if (!$student) {
            return;
        }
        try {
            $userIds = [];
            if ($includeStudent && $student->user_id) {
                $userIds[] = $student->user_id;
            }
            if ($includeParents) {
                $userIds = array_merge($userIds, self::resolveParentUserIdsForStudents([$student->id]));
            }
            if ($includeClassTeacher && $student->class_id) {
                $userIds = array_merge($userIds, self::resolveClassTeacherUserIds($student->class_id, $student->section_id));
            }
            if ($includeAdmins) {
                $userIds = array_merge($userIds, PushNotificationService::resolveUserIdsForRoles(['super-admin', 'admin']));
            }
            self::notifyUsers($userIds, $title, $body, $data, $type);
        } catch (\Throwable $e) {
            Log::warning("ErpNotificationService::notifyStudent failed [{$type}]: " . $e->getMessage());
        }
    }

    public static function resolveParentUserIdsForStudents(array $studentIds): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $parents = StudentParent::whereIn('student_id', $studentIds)
            ->get(['id', 'guardian_email']);

        if ($parents->isEmpty()) {
            return [];
        }

        $parentIds = $parents->pluck('id')->filter()->unique()->values()->all();
        $guardianEmails = $parents->pluck('guardian_email')
            ->filter(fn ($email) => !empty($email))
            ->unique()
            ->values()
            ->all();

        if (empty($parentIds) && empty($guardianEmails)) {
            return [];
        }

        $userIds = User::where(function ($q) use ($parentIds, $guardianEmails) {
            if (!empty($parentIds)) {
                $q->whereIn('parent_id', $parentIds);
            }
            if (!empty($guardianEmails)) {
                $method = !empty($parentIds) ? 'orWhereIn' : 'whereIn';
                $q->{$method}('email', $guardianEmails);
            }
        })->pluck('id')->all();

        return array_values(array_unique($userIds));
    }

    public static function resolveClassTeacherUserIds(?int $classId, ?int $sectionId = null): array
    {
        if (empty($classId)) {
            return [];
        }

        $teacherIds = ClassTeacher::where('class_id', $classId)
            ->when($sectionId, function ($q) use ($sectionId) {
                $q->where(function ($sq) use ($sectionId) {
                    $sq->where('section_id', $sectionId)->orWhereNull('section_id');
                });
            })
            ->pluck('teacher_id')
            ->filter()
            ->unique()
            ->all();

        if (empty($teacherIds)) {
            return [];
        }

        $staffUserIds = Staff::whereIn('id', $teacherIds)->whereNotNull('user_id')->pluck('user_id')->all();
        $teacherUserIds = Teacher::whereIn('id', $teacherIds)->whereNotNull('user_id')->pluck('user_id')->all();

        return array_values(array_unique(array_merge($staffUserIds, $teacherUserIds)));
    }
}
