<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Ensure core system roles exist (Super admin, Admin, Principal, Teacher, Parents)
        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole      = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $principalRole  = Role::firstOrCreate(['name' => 'principal', 'guard_name' => 'web']);
        $teacherRole    = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);
        $parentRole     = Role::firstOrCreate(['name' => 'parent', 'guard_name' => 'web']);
        $staffRole      = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
        $studentRole    = Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        $driverRole     = Role::firstOrCreate(['name' => 'driver', 'guard_name' => 'web']);

        // 2. Comprehensive School ERP Permissions (synced with live DB)
        $permissions = [
            // Transport & Routes (web + sanctum)
            ['name' => 'view_transport', 'guard_name' => 'web'],
            ['name' => 'view_assigned_routes', 'guard_name' => 'web'],
            ['name' => 'view_vehicles', 'guard_name' => 'web'],
            ['name' => 'view_student_transport_list', 'guard_name' => 'web'],
            ['name' => 'manage_vehicles', 'guard_name' => 'web'],
            ['name' => 'manage_routes', 'guard_name' => 'web'],
            ['name' => 'view_transport', 'guard_name' => 'sanctum'],
            ['name' => 'view_assigned_routes', 'guard_name' => 'sanctum'],
            ['name' => 'view_vehicles', 'guard_name' => 'sanctum'],
            ['name' => 'view_student_transport_list', 'guard_name' => 'sanctum'],
            ['name' => 'manage_vehicles', 'guard_name' => 'sanctum'],
            ['name' => 'manage_routes', 'guard_name' => 'sanctum'],

            // Core Admission, Reports, Academics, Fees (web + sanctum)
            ['name' => 'manage_admission', 'guard_name' => 'web'],
            ['name' => 'view_reports', 'guard_name' => 'web'],
            ['name' => 'manage_academics', 'guard_name' => 'web'],
            ['name' => 'manage_fees', 'guard_name' => 'web'],
            ['name' => 'manage_admission', 'guard_name' => 'sanctum'],
            ['name' => 'view_reports', 'guard_name' => 'sanctum'],
            ['name' => 'manage_academics', 'guard_name' => 'sanctum'],
            ['name' => 'manage_fees', 'guard_name' => 'sanctum'],
            ['name' => 'manage_academic_years', 'guard_name' => 'web'],
            ['name' => 'manage_academic_years', 'guard_name' => 'sanctum'],

            // Settings & Dashboard Widgets
            ['name' => 'manage_general_settings', 'guard_name' => 'web'],
            ['name' => 'students_widget', 'guard_name' => 'web'],
            ['name' => 'parents_widget', 'guard_name' => 'web'],
            ['name' => 'staffs_widget', 'guard_name' => 'web'],
            ['name' => 'teachers_widget', 'guard_name' => 'web'],
            ['name' => 'add_event', 'guard_name' => 'web'],
            ['name' => 'delete_event', 'guard_name' => 'web'],
            ['name' => 'edit_event', 'guard_name' => 'web'],
            ['name' => 'general_settings', 'guard_name' => 'web'],
            ['name' => 'academic_year', 'guard_name' => 'web'],
            ['name' => 'sidebar_list_page', 'guard_name' => 'web'],

            // Students
            ['name' => 'students_list', 'guard_name' => 'web'],
            ['name' => 'students_lnfo', 'guard_name' => 'web'],
            ['name' => 'add_student', 'guard_name' => 'web'],
            ['name' => 'edit_student', 'guard_name' => 'web'],
            ['name' => 'delete_student', 'guard_name' => 'web'],
            ['name' => 'view_student', 'guard_name' => 'web'],
            ['name' => 'disable_student', 'guard_name' => 'web'],
            ['name' => 'students_attendance', 'guard_name' => 'web'],
            ['name' => 'disabled_students', 'guard_name' => 'web'],
            ['name' => 'students_report', 'guard_name' => 'web'],
            ['name' => 'students_attendance_report', 'guard_name' => 'web'],
            ['name' => 'manage_students_parents', 'guard_name' => 'web'],

            // Staff & HR
            ['name' => 'staff_list', 'guard_name' => 'web'],
            ['name' => 'add_staff', 'guard_name' => 'web'],
            ['name' => 'human_resource', 'guard_name' => 'web'],
            ['name' => 'view_staff', 'guard_name' => 'web'],
            ['name' => 'edit_staff', 'guard_name' => 'web'],
            ['name' => 'delete_staff', 'guard_name' => 'web'],
            ['name' => 'disable_staff', 'guard_name' => 'web'],

            // System & Roles
            ['name' => 'manage_sidebar', 'guard_name' => 'web'],
            ['name' => 'settings_section', 'guard_name' => 'web'],
            ['name' => 'manage_roles_permissions', 'guard_name' => 'web'],

            // Student Categories
            ['name' => 'student_category_list', 'guard_name' => 'web'],
            ['name' => 'add_student_category', 'guard_name' => 'web'],
            ['name' => 'edit_student_category', 'guard_name' => 'web'],
            ['name' => 'delete_student_category', 'guard_name' => 'web'],

            // Remarks & Incidents
            ['name' => 'remarks_point', 'guard_name' => 'web'],
            ['name' => 'list_incidents', 'guard_name' => 'web'],
            ['name' => 'add_incident', 'guard_name' => 'web'],
            ['name' => 'assign_incident', 'guard_name' => 'web'],
            ['name' => 'edit_incident', 'guard_name' => 'web'],
            ['name' => 'delete_incident', 'guard_name' => 'web'],
            ['name' => 'student_incident_report', 'guard_name' => 'web'],
            ['name' => 'incident_wise_report', 'guard_name' => 'web'],

            // Academics & Timetable
            ['name' => 'timetable', 'guard_name' => 'web'],
            ['name' => 'academic_categories', 'guard_name' => 'web'],
            ['name' => 'academics', 'guard_name' => 'web'],
            ['name' => 'manage_subjects', 'guard_name' => 'web'],
            ['name' => 'manage_classes', 'guard_name' => 'web'],
            ['name' => 'manage_sections', 'guard_name' => 'web'],
            ['name' => 'timetable_edit', 'guard_name' => 'web'],
            ['name' => 'timetable_delete', 'guard_name' => 'web'],
            ['name' => 'add_timetable', 'guard_name' => 'web'],
            ['name' => 'manage_optional_subjects', 'guard_name' => 'web'],
            ['name' => 'manage_assign_subject', 'guard_name' => 'web'],
            ['name' => 'assign_subject', 'guard_name' => 'web'],
            ['name' => 'edit_assign_subject', 'guard_name' => 'web'],
            ['name' => 'delete_assign_subject', 'guard_name' => 'web'],

            // Study Material & Homework
            ['name' => 'manage_assignment', 'guard_name' => 'web'],
            ['name' => 'manage_syllabus', 'guard_name' => 'web'],
            ['name' => 'manage_other_downloads_study_material', 'guard_name' => 'web'],
            ['name' => 'manage_upload_study_materials', 'guard_name' => 'web'],
            ['name' => 'manage_study_material', 'guard_name' => 'web'],
            ['name' => 'manage_homework', 'guard_name' => 'web'],
            ['name' => 'homework_report', 'guard_name' => 'web'],
            ['name' => 'homework_evaluation_report', 'guard_name' => 'web'],

            // Transport, Library, Hostel, Bulk Print
            ['name' => 'manage_transport', 'guard_name' => 'web'],
            ['name' => 'manage_library', 'guard_name' => 'web'],
            ['name' => 'manage_hostel', 'guard_name' => 'web'],
            ['name' => 'manage_bulk_print', 'guard_name' => 'web'],
            ['name' => 'manage_tranport_routes', 'guard_name' => 'web'],
            ['name' => 'manage_assign_vehicles', 'guard_name' => 'web'],

            // Examinations
            ['name' => 'manage_examination', 'guard_name' => 'web'],
            ['name' => 'manage_exam_type', 'guard_name' => 'web'],
            ['name' => 'manage_exam_setup', 'guard_name' => 'web'],
            ['name' => 'manage_exam_schedule', 'guard_name' => 'web'],
            ['name' => 'manage_exam_attendance', 'guard_name' => 'web'],
            ['name' => 'manage_marks_register', 'guard_name' => 'web'],
            ['name' => 'manage_marks_grade', 'guard_name' => 'web'],
            ['name' => 'manage_send_marks_by_sms', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate([
                'name'       => $perm['name'],
                'guard_name' => $perm['guard_name'],
            ]);
        }

        $allPermissions = Permission::where('guard_name', 'web')->get();

        // 3. Super Admin & Admin get full access
        $superAdminRole->syncPermissions($allPermissions);
        $adminRole->syncPermissions($allPermissions);

        // 4. Principal Default Permissions
        $principalRole->syncPermissions([
            'students_list',
            'view_student',
            'add_student',
            'edit_student',
            'manage_admission',
            'manage_academics',
            'manage_classes',
            'manage_sections',
            'manage_subjects',
            'timetable',
            'students_attendance',
            'manage_examination',
            'manage_exam_schedule',
            'manage_marks_register',
            'manage_fees',
            'view_staff',
            'add_event',
            'edit_event',
            'view_reports',
        ]);

        // 5. Default permissions for Teacher
        $teacherRole->syncPermissions([
            'students_list',
            'view_student',
            'students_attendance',
            'timetable',
            'manage_assignment',
            'manage_homework',
            'manage_study_material',
            'manage_marks_register',
        ]);

        // 6. Default permissions for Driver
        $driverRole->syncPermissions([
            'view_transport',
            'view_assigned_routes',
            'view_vehicles',
            'view_student_transport_list',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
