# School ERP Backend API

RESTful backend for the School ERP platform built with **Laravel 10** and **PHP 8.1+**.

---

## Tech Stack

- **Framework:** Laravel 10 (`laravel/framework: ^10.10`)
- **Language:** PHP `^8.1`
- **Authentication:** Laravel Sanctum (`laravel/sanctum: ^3.3`) + TOTP Two-Factor Authentication (`pragmarx/google2fa-laravel: ^3.0`) + Cloudflare Turnstile (`ryangjchandler/laravel-cloudflare-turnstile: ^1.1`)
- **RBAC:** Spatie Laravel Permission (`spatie/laravel-permission: ^6.24`)
- **API Documentation:** L5-Swagger / OpenAPI (`darkaonline/l5-swagger: ^8.6`)
- **Integrations & Utilities:**
  - Google API Client (`google/apiclient: ^2.19`) for Google Calendar sync
  - QR Code generation (`simplesoftwareio/simple-qrcode: ^4.2`) for ID cards & certificates
  - Firebase Cloud Messaging (FCM v1) + in-app database notifications

---

## Project Directory Structure

```text
erp-school/
├── app/
│   ├── Console/
│   │   ├── Kernel.php                          # Hourly scheduler for erp:send-reminders
│   │   └── Commands/
│   │       ├── CreateSuperAdminCommand.php     # CLI helper to create Super Admin users
│   │       ├── SendScheduledReminders.php      # erp:send-reminders (Events, Fees, Homework, Exams, Library, Lesson Plans)
│   │       └── SendTestEmailCommand.php        # SMTP test command
│   ├── Exceptions/
│   │   └── Handler.php
│   ├── Http/
│   │   ├── Kernel.php
│   │   ├── Controllers/
│   │   │   ├── Controller.php
│   │   │   └── Api/                            # All REST API controllers (82 controllers)
│   │   │       ├── Admission/                  # AdmissionQueryController
│   │   │       ├── FrontOffice/                # ComplaintController, PhoneCallLogController, PostalController
│   │   │       └── *.php                       # Core, Academic, People, Exams, Fees, Library, Transport, Hostel, E-Learning, Utils
│   │   ├── Middleware/
│   │   │   ├── ForceJsonResponse.php
│   │   │   ├── LogUserActivity.php
│   │   │   ├── TwoFactorMiddleware.php
│   │   │   └── ... (standard Laravel middleware)
│   │   ├── Requests/
│   │   │   ├── ApiFormRequest.php
│   │   │   ├── StoreAdmissionRequest.php
│   │   │   ├── ExamResult/
│   │   │   ├── GeneralSetting/
│   │   │   └── StudentFee/
│   │   └── Resources/
│   │       └── AdmissionQueryResource.php
│   ├── Models/                                 # Eloquent models (including Models/Admission/)
│   ├── Notifications/
│   │   └── ResetPasswordNotification.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   ├── AuthServiceProvider.php
│   │   ├── BroadcastServiceProvider.php
│   │   ├── EventServiceProvider.php
│   │   └── RouteServiceProvider.php
│   ├── Services/
│   │   ├── AccountNotificationService.php      # Account/credential email & alert helpers
│   │   ├── ActivityLoggerService.php           # User activity audit logging
│   │   ├── ErpNotificationService.php          # Exception-safe module notification router
│   │   ├── FeeAssignmentService.php            # Student fee structure assignment logic
│   │   ├── PushNotificationService.php         # Batched DB inserts + non-blocking pooled FCM v1 dispatch
│   │   └── StudentPhotoService.php             # Student/guardian photo handling
│   └── live sql/                               # SQL snapshots/updates for live DB reference
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RoleSeeder.php
│       ├── PermissionSeeder.php
│       ├── SidebarMenuSeeder.php
│       ├── StudentCategoryAndClassMappingSeeder.php
│       ├── ExaminationSeeder.php
│       ├── LessonPlanSeeder.php
│       ├── LibrarySeeder.php
│       ├── TransportDormitorySeeder.php
│       ├── IdCardSeeder.php
│       ├── DummyDataSeeder.php
│       └── MasterDummyDataSeeder.php
├── public/
├── resources/
├── routes/
│   ├── api.php                                 # Primary REST API routes
│   ├── channels.php
│   ├── console.php
│   └── web.php
├── storage/
└── tests/
    └── Feature/
        └── RealTimeNotificationsTest.php
```

---

## Functional Modules (`app/Http/Controllers/Api/`)

| Domain | Controllers |
| --- | --- |
| **Core & Security** | `AuthController`, `TwoFactorController`, `RoleController`, `UserController`, `UserActivityController`, `GeneralSettingsController`, `BranchController`, `SaasController`, `SidebarMenuController`, `DashboardController`, `GlobalSearchController` |
| **People & Profiles** | `StudentController`, `StudentParentController`, `StudentCategoryController`, `StudentDocumentController`, `StudentMultiClassController`, `TeacherController`, `StaffController`, `StaffDepartmentController` |
| **Academic Infrastructure** | `AcademicYearController`, `AcademicCategoryController`, `ClassController`, `SectionController`, `ClassRoomController`, `SubjectController`, `ClassSubjectController`, `ClassTeacherController`, `TimetableController` |
| **Attendance & Behaviour** | `StudentAttendanceController`, `StaffAttendanceController`, `IncidentController`, `StudentIncidentController`, `BehaviourSettingController` |
| **Homework & Lesson Plans** | `HomeworkController`, `LessonPlanController` |
| **Examinations & Marks** | `ExamController`, `ExamTypeController`, `ExamSetupController`, `ExamScheduleController`, `ExamAttendanceController`, `ExamMarkController`, `ExamResultController`, `MarkGradeController`, `SendMarksSmsController` |
| **Fees & Payments** | `FeeGroupController`, `FeeTypeController`, `FeeStructureController`, `StudentFeeController`, `PaymentController` |
| **Library** | `BookController`, `BookCategoryController`, `LibrarySubjectController`, `LibraryMemberController`, `BookIssueController` |
| **Transport** | `RouteController`, `VehicleController`, `AssignVehicleController` |
| **Hostel / Dormitory** | `DormitoryController`, `DormitoryRoomController`, `RoomTypeController` |
| **Front Office & Admission** | `FrontOffice/ComplaintController`, `FrontOffice/PhoneCallLogController`, `FrontOffice/PostalController`, `Admission/AdmissionQueryController` |
| **E-Learning & Content** | `AssignmentController`, `AssignmentSubmissionController`, `StudyMaterialController`, `DownloadContentController`, `DownloadContentTypeController`, `SharedContentController`, `VideoController` |
| **Communication & Utilities** | `NotificationController`, `MessageController`, `MessageThreadController`, `EventController`, `GoogleCalendarController`, `TodoController`, `FileController`, `IdCardController`, `CertificateTemplateController`, `GeneratedCertificateController`, `BulkPrintLogController` |

---

## Real-Time Notifications & Scheduled Reminders

- **In-App + FCM v1 Push (`PushNotificationService` & `ErpNotificationService`)**:
  - Batched in-app inserts (`Notification::insert()` in chunks of 500) and single-query `DeviceToken` lookups.
  - Non-blocking FCM v1 delivery via `app()->terminating(...)` and concurrent `Http::pool(...)` batches (25 per pool).
  - Bulk endpoints (`/students/bulk`, `/staff/bulk`, `/exam-schedules/bulk`) emit summary notifications instead of per-row spam.
- **Scheduled Reminders (`php artisan erp:send-reminders`)**:
  - Scheduled hourly in `app/Console/Kernel.php` (`withoutOverlapping()`), deduplicated via `Cache::add()`:
    1. **Events:** 1 day and 1 hour before `start_date`
    2. **Fees:** 3 days before `due_date` and daily when overdue (`balance_amount > 0`)
    3. **Homework:** 1 day before `submission_date`
    4. **Exams:** 1 day before `exam_date`
    5. **Library Returns:** 1 day before `due_date` and daily when overdue
    6. **Lesson Plans:** Daily pending-review digest to `Admin` / `Super Admin` / `Principal`

---

## Local Setup & Deployment

```bash
# 1. Install dependencies
composer install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Run migrations and seeders
php artisan migrate
php artisan db:seed

# 4. Generate Swagger API docs (optional)
php artisan l5-swagger:generate

# 5. Clear caches after deployment
php artisan optimize:clear
```

### Production Cron (Required for Scheduled Reminders)

```cron
* * * * * cd /path/to/erp-school && php artisan schedule:run >> /dev/null 2>&1
```

### Key Environment Variables

- `APP_URL`, `APP_TIMEZONE` (default `Asia/Kolkata`)
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `FRONTEND_URL`, `CORS_ALLOWED_ORIGINS`, `SANCTUM_STATEFUL_DOMAINS`
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`
- `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`

---

## Database Schema & SQL Relationships (`erp_school`)

The MySQL database (`erp_school`) consists of **76 tables** across 10 functional domains.

> **Legend:** `PK` = Primary Key, `UK` = Unique Key, `FK` = Enforced SQL Foreign Key, `->` = Logical/Eloquent Reference (indexed or application-level relation).

### Entity-Relationship Overview (Mermaid)

#### 1. Core System, RBAC, Users & Branches
```mermaid
erDiagram
    branches ||--o{ users : "branch_id"
    branches ||--o{ classes : "branch_id"
    branches ||--o{ student_groups : "branch_id"
    branches ||--o{ routes : "branch_id"
    branches ||--o{ vehicles : "branch_id"
    branches ||--o{ dormitories : "branch_id"
    branches ||--o{ dormitory_rooms : "branch_id"

    users ||--o| user_profiles : "user_id"
    users ||--o{ device_tokens : "user_id"
    users ||--o{ notifications : "user_id / sender_id"
    users ||--o{ todos : "user_id"
    users ||--o{ events : "user_id"
    users ||--o{ files : "uploaded_by"
    users ||--o{ bulk_print_logs : "generated_by"
    users ||--o{ messages : "sender_id / receiver_id"
    users ||--o{ message_threads : "created_by"

    roles ||--o{ role_has_permissions : "role_id"
    permissions ||--o{ role_has_permissions : "permission_id"
    permissions ||--o{ model_has_permissions : "permission_id"
    roles ||--o{ model_has_roles : "role_id"
    sidebar_menus ||--o{ sidebar_sub_menus : "sidebar_menu_id"
```

#### 2. Academics, Students, Parents & Staff
```mermaid
erDiagram
    academic_years ||--o{ classes : "academic_year_id"
    academic_years ||--o{ students : "academic_year_id"
    academic_years ||--o{ student_academics : "academic_year_id"
    academic_years ||--o{ student_attendances : "academic_year_id"
    academic_years ||--o{ exams : "academic_year_id"

    academic_categories ||--o{ classes : "academic_category_id"
    academic_categories ||--o{ students : "academic_category_id"
    student_categories ||--o{ classes : "category_id"
    student_categories ||--o{ students : "category_id"
    student_groups ||--o{ students : "student_group_id"

    classes ||--o{ sections : "class_id"
    classes ||--o{ students : "class_id"
    sections ||--o{ students : "section_id"

    users ||--o| students : "user_id"
    students ||--o{ student_parents : "student_id"
    students ||--o{ student_academics : "student_id"
    students ||--o{ student_documents : "student_id"
    students ||--o{ student_emergency_contacts : "student_id"
    students ||--o{ student_multi_class : "student_id"
    students ||--o{ student_attendances : "student_id"
    students ||--o{ student_incidents : "student_id"

    staff ||--o{ class_teachers : "teacher_id"
    staff ||--o{ class_subjects : "teacher_id"
    staff ||--o{ class_routines : "teacher_id"
    staff ||--o{ lesson_plans : "teacher_id"
    staff ||--o{ staff_attendances : "staff_id"
    subjects ||--o{ class_subjects : "subject_id"
    subjects ||--o{ optional_subjects : "subject_id"
    subjects ||--o{ class_routines : "subject_id"
    class_rooms ||--o{ class_routines : "room_id"
```

#### 3. Fees, Installments & Payments
```mermaid
erDiagram
    fee_groups ||--o{ fee_types : "fee_group_id"
    fee_types ||--o{ fee_type_class_amounts : "fee_type_id"
    classes ||--o{ fee_type_class_amounts : "class_id"

    fee_structures ||--o{ fee_structure_items : "fee_structure_id"
    fee_types ||--o{ fee_structure_items : "fee_type_id"
    fee_structures ||--o{ fee_installments : "fee_structure_id"

    students ||--o{ student_fees : "student_id"
    fee_structures ||--o{ student_fees : "fee_structure_id"
    student_fees ||--o{ student_fee_items : "student_fee_id"
    fee_installments ||--o{ student_fee_items : "fee_installment_id"

    student_fees ||--o{ payments : "student_fee_id"
    payments ||--o{ fee_payment_items : "payment_id"
    student_fee_items ||--o{ fee_payment_items : "student_fee_item_id"
```

#### 4. Exams, Homework, Lesson Plans, Library, Transport & Hostel
```mermaid
erDiagram
    exams ||--o{ exam_schedules : "exam_id"
    exams ||--o{ exam_attendances : "exam_id"
    exams ||--o{ exam_marks : "exam_id"
    students ||--o{ exam_results : "student_id"
    exam_setups ||--o{ exam_marks : "exam_setup_id"

    homeworks ||--o{ homework_submissions : "homework_id"
    students ||--o{ homework_submissions : "student_id"
    lesson_plans ||--o{ lesson_plan_schedules : "lesson_plan_id"

    book_categories ||--o{ books : "category_id"
    book_categories ||--o{ library_subjects : "category_id"
    library_subjects ||--o{ books : "subject_id"
    books ||--o{ book_issues : "book_id"
    library_members ||--o{ book_issues : "library_member_id"
    students ||--o{ library_members : "student_id"
    staff ||--o{ library_members : "staff_id"

    routes ||--o{ assign_vehicles : "route_id"
    vehicles ||--o{ assign_vehicles : "vehicle_id"
    routes ||--o{ students : "route_id"
    vehicles ||--o{ students : "vehicle_id"

    dormitories ||--o{ dormitory_rooms : "dormitory_id"
    room_types ||--o{ dormitory_rooms : "room_type_id"
    dormitories ||--o{ students : "dormitory_id"
    dormitory_rooms ||--o{ students : "room_id"
```

---

### Complete Table & Column Reference

#### Core System, Auth & RBAC
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `branches` | `id` (PK), `code` (UK) | `name`, `phone?`, `email?`, `address?`, `status` | Referenced by `users`, `classes`, `routes`, `vehicles`, `dormitories`, `dormitory_rooms`, `student_groups` |
| `users` | `id` (PK), `email` (UK) | `branch_id?`, `name`, `full_name?`, `password`, `two_factor_secret?`, `two_factor_recovery_codes?`, `two_factor_confirmed_at?`, `is_active?`, `google_access_token?`, `google_refresh_token?`, `google_token_expires_at?` | `branch_id` -> FK(`branches.id`) |
| `user_profiles` | `id` (PK) | `user_id`, `phone?`, `address?`, `photo?` | `user_id` -> FK(`users.id`) |
| `password_reset_tokens` | `email` (PK) | `token`, `created_at?` | — |
| `personal_access_tokens` | `id` (PK), `token` (UK) | `tokenable_type`, `tokenable_id`, `name`, `abilities?`, `last_used_at?`, `expires_at?` | Polymorphic `tokenable` (`users`) |
| `roles` | `id` (PK) | `name`, `guard_name` | Referenced by `role_has_permissions`, `model_has_roles` |
| `permissions` | `id` (PK) | `name`, `guard_name` | Referenced by `role_has_permissions`, `model_has_permissions` |
| `role_has_permissions` | `(permission_id, role_id)` (PK) | `permission_id`, `role_id`, `deleted_at?` | `permission_id` -> FK(`permissions.id`), `role_id` -> FK(`roles.id`) |
| `model_has_roles` | `(role_id, model_type, model_id)` (PK) | `role_id`, `model_type`, `model_id` | `role_id` -> FK(`roles.id`) |
| `model_has_permissions` | `(permission_id, model_type, model_id)` (PK) | `permission_id`, `model_type`, `model_id` | `permission_id` -> FK(`permissions.id`) |
| `sidebar_menus` | `id` (PK) | `section`, `title`, `icon?`, `path?`, `permission_id?`, `permission?`, `order`, `is_active` | `permission_id` -> `permissions.id` |
| `sidebar_sub_menus` | `id` (PK) | `sidebar_menu_id`, `title`, `path?`, `permission_id?`, `permission?`, `order`, `is_active` | `sidebar_menu_id` -> FK(`sidebar_menus.id`) |
| `general_settings` | `id` (PK) | `school_name?`, `site_title?`, `logo?`, `favicon?`, `pdf_logo?`, `academic_year_id?`, `currency?`, `currency_symbol?`, `time_zone?`, `date_format?`, `new_fees_module?`, `due_fees_login_restriction?` | `academic_year_id` -> `academic_years.id` |
| `failed_jobs` | `id` (PK), `uuid` (UK) | `connection`, `queue`, `payload`, `exception`, `failed_at` | — |
| `migrations` | `id` (PK) | `migration`, `batch` | — |

#### People: Students, Parents & Staff
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `students` | `id` (PK), `admission_no` (UK), `student_code` (UK) | `user_id?`, `class_id?`, `section_id?`, `academic_year_id?`, `category_id?`, `academic_category_id?`, `student_group_id?`, `roll_no?`, `first_name?`, `last_name?`, `full_name?`, `dob?`, `gender?`, `phone?`, `emergency_phone?`, `email?`, `photo?`, `status`, `is_disabled`, `route_id?`, `vehicle_id?`, `dormitory_id?`, `room_id?`, `apaar_id?`, `pen_no?` | `user_id` -> FK(`users.id`), `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `academic_year_id` -> FK(`academic_years.id`), `category_id` -> FK(`student_categories.id`), `academic_category_id` -> FK(`academic_categories.id`), `student_group_id` -> FK(`student_groups.id`), `route_id` -> FK(`routes.id`), `vehicle_id` -> FK(`vehicles.id`), `dormitory_id` -> FK(`dormitories.id`), `room_id` -> FK(`dormitory_rooms.id`) |
| `student_parents` | `id` (PK) | `student_id`, `father_name?`, `father_phone?`, `father_email?`, `mother_name?`, `mother_phone?`, `mother_email?`, `guardian_name?`, `guardian_phone?`, `guardian_email?`, `guardian_relation?`, `guardian_is?` | `student_id` -> FK(`students.id`) |
| `student_academics` | `id` (PK) | `student_id`, `class_id`, `section_id?`, `roll_no?`, `academic_year_id` | `student_id` -> FK(`students.id`), `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `academic_year_id` -> FK(`academic_years.id`) |
| `student_documents` | `id` (PK) | `student_id`, `title`, `file` | `student_id` -> FK(`students.id`) |
| `student_emergency_contacts` | `id` (PK) | `student_id`, `name`, `relation?`, `phone` | `student_id` -> FK(`students.id`) |
| `student_categories` | `id` (PK) | `name`, `description?`, `class_ids?`, `class_pattern?`, `stream?`, `min_class_level?`, `max_class_level?`, `is_auto_assign` | — |
| `student_groups` | `id` (PK) | `name`, `branch_id` | `branch_id` -> FK(`branches.id`) |
| `student_multi_class` | `id` (PK) | `student_id`, `class_id`, `section_id?` | `student_id` -> FK(`students.id`), `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`) |
| `student_multi_classes` | `id` (PK) | `student_id?`, `class_id?`, `section_id?` | `student_id` -> FK(`students.id`) |
| `staff` | `id` (PK) | `user_id?`, `staff_code?`, `role?`, `designation?`, `category?`, `first_name?`, `last_name?`, `full_name?`, `email?`, `phone?`, `gender?`, `dob?`, `date_of_joining?`, `basic_salary?`, `contract_type?` | `user_id` -> `users.id` |
| `staff_departments` | `id` (PK) | `name?` | — |

#### Academic Infrastructure & Timetable
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `academic_years` | `id` (PK) | `name`, `start_date`, `end_date`, `is_current` | — |
| `academic_categories` | `id` (PK) | `name`, `description?` | — |
| `classes` | `id` (PK) | `name`, `branch_id?`, `academic_year_id`, `category_id?`, `academic_category_id?` | `branch_id` -> FK(`branches.id`), `academic_year_id` -> FK(`academic_years.id`), `category_id` -> FK(`student_categories.id`), `academic_category_id` -> FK(`academic_categories.id`) |
| `school_classes` | `id` (PK) | `created_at?`, `updated_at?`, `deleted_at?` | Legacy/alias table |
| `sections` | `id` (PK) | `class_id?`, `name` | `class_id` -> FK(`classes.id`) |
| `subjects` | `id` (PK) | `name`, `code?`, `type` (`Theory` / `Practical`) | — |
| `optional_subjects` | `id` (PK) | `subject_id`, `class_id` | `subject_id` -> FK(`subjects.id`), `class_id` -> FK(`classes.id`) |
| `class_rooms` | `id` (PK) | `room_no`, `capacity?`, `description?` | — |
| `class_teachers` | `id` (PK) | `class_id`, `section_id?`, `teacher_id` | `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `teacher_id` -> FK(`staff.id`) |
| `class_subjects` | `id` (PK) | `class_id`, `subject_id`, `teacher_id` | `class_id` -> FK(`classes.id`), `subject_id` -> FK(`subjects.id`), `teacher_id` -> FK(`staff.id`) |
| `class_routines` | `id` (PK) | `class_id`, `section_id?`, `subject_id`, `teacher_id`, `room_id`, `day`, `start_time`, `end_time` | `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `subject_id` -> FK(`subjects.id`), `teacher_id` -> FK(`staff.id`), `room_id` -> FK(`class_rooms.id`) |
| `timetables` | `id` (PK) | `class_id?`, `section_id?`, `subject_id?`, `teacher_id?`, `day?`, `start_time?`, `end_time?` | `class_id` -> `classes.id`, `section_id` -> `sections.id`, `subject_id` -> `subjects.id`, `teacher_id` -> `staff.id` |

#### Attendance, Behaviour, Homework & Lesson Plans
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `student_attendances` | `id` (PK) | `student_id?`, `class_id?`, `section_id?`, `academic_year_id?`, `date?`, `status`, `note?` | `student_id` -> FK(`students.id`), `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `academic_year_id` -> FK(`academic_years.id`) |
| `staff_attendances` | `id` (PK) | `staff_id?`, `date?`, `status`, `note?` | `staff_id` -> `staff.id` |
| `incidents` | `id` (PK) | `branch_id?`, `title`, `point`, `is_negative`, `description?` | `branch_id` -> `branches.id` |
| `student_incidents` | `id` (PK) | `branch_id?`, `student_id`, `incident_id`, `title?`, `point`, `is_negative`, `date?`, `description?`, `assigned_by?` | `student_id` -> `students.id`, `incident_id` -> `incidents.id`, `assigned_by` -> `users.id` |
| `behaviour_settings` | `id` (PK) | `branch_id?`, `student_comment`, `parent_comment`, `student_view`, `parent_view` | `branch_id` -> `branches.id` |
| `homeworks` | `id` (PK) | `branch_id?`, `academic_year_id?`, `class_id`, `section_id?`, `subject_id`, `created_by?`, `evaluated_by?`, `homework_date`, `submission_date`, `evaluation_date?`, `marks`, `description?`, `file?`, `status` | `class_id` -> `classes.id`, `section_id` -> `sections.id`, `subject_id` -> `subjects.id` |
| `homework_submissions` | `id` (PK) | `homework_id`, `student_id`, `submission_date?`, `submission_file?`, `student_notes?`, `marks?`, `status`, `evaluated_by?`, `evaluation_date?` | `homework_id` -> `homeworks.id`, `student_id` -> `students.id` |
| `lesson_plans` | `id` (PK) | `teacher_id?`, `subject_id?`, `class_id?`, `section_id?`, `title`, `date?`, `chapter_number?`, `page_numbers?`, `no_of_periods`, `objectives?`, `status`, `status_remarks?`, `reviewed_by?`, `reviewed_at?` | `teacher_id` -> FK(`staff.id`), `subject_id` -> FK(`subjects.id`), `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `reviewed_by` -> FK(`users.id`) |
| `lesson_plan_schedules` | `id` (PK) | `lesson_plan_id`, `assignment_type`, `monday?`..`saturday?` | `lesson_plan_id` -> FK(`lesson_plans.id`) |

#### Examinations & Assessment
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `exams` | `id` (PK) | `name?`, `is_group`, `status`, `academic_year_id?`, `branch_id?` | `academic_year_id` -> FK(`academic_years.id`) |
| `exam_types` | `id` (PK) | `name`, `is_group`, `status`, `academic_year_id?`, `branch_id?` | `academic_year_id` -> `academic_years.id` |
| `exam_setups` | `id` (PK) | `exam_title`, `exam_type_id?`, `class_id`, `section_id?`, `subject_id`, `teacher_id?`, `pass_mark`, `total_mark`, `mark_distributions?`, `academic_year_id?`, `branch_id?` | `exam_type_id` -> `exam_types.id`, `class_id` -> `classes.id`, `subject_id` -> `subjects.id` |
| `exam_schedules` | `id` (PK) | `exam_id?`, `exam_type_id?`, `class_id?`, `section_id?`, `subject_id?`, `teacher_id?`, `exam_date?`, `start_time?`, `end_time?`, `duration?`, `room?` | `exam_id` -> `exams.id`, `class_id` -> `classes.id`, `subject_id` -> `subjects.id` |
| `exam_attendances` | `id` (PK) | `exam_id?`, `class_id`, `section_id?`, `subject_id`, `student_id`, `status`, `note?`, `date?` | `exam_id` -> `exams.id`, `student_id` -> `students.id`, `subject_id` -> `subjects.id` |
| `exam_marks` | `id` (PK) | `exam_id?`, `exam_setup_id?`, `class_id`, `section_id?`, `subject_id`, `student_id`, `marks_distribution?`, `total_marks`, `grade?`, `gpa?`, `is_absent`, `remarks?` | `exam_id` -> `exams.id`, `exam_setup_id` -> `exam_setups.id`, `student_id` -> `students.id` |
| `exam_results` | `id` (PK) | `student_id?`, `exam_id?`, `subject_id?`, `marks?` | `student_id` -> FK(`students.id`), `exam_id` -> `exams.id`, `subject_id` -> `subjects.id` |
| `mark_grades` | `id` (PK) | `grade_name`, `gpa`, `percent_from`, `percent_to`, `gpa_from`, `gpa_to`, `description?` | `academic_year_id` -> `academic_years.id` |

#### Fees, Payments & Expenses
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `fee_groups` | `id` (PK) | `name?`, `description?`, `is_active`, `school_id?`, `branch_id?`, `academic_year_id?` | `branch_id` -> `branches.id` |
| `fee_types` | `id` (PK) | `fee_group_id?`, `name?`, `code?`, `billing_cycle`, `academic_year_id?` | `fee_group_id` -> `fee_groups.id` |
| `fee_type_class_amounts` | `id` (PK) | `fee_type_id`, `class_id`, `amount` | `fee_type_id` -> FK(`fee_types.id`), `class_id` -> FK(`classes.id`) |
| `fee_structures` | `id` (PK) | `name?`, `academic_year_id?`, `class_id?`, `section_id?`, `category_id?`, `academic_category_id?`, `fee_type_id?`, `amount`, `total_amount`, `is_active` | `class_id` -> `classes.id`, `fee_type_id` -> `fee_types.id` |
| `fee_structure_items` | `id` (PK) | `fee_structure_id`, `fee_type_id`, `amount`, `due_date?` | `fee_structure_id` -> `fee_structures.id`, `fee_type_id` -> `fee_types.id` |
| `fee_installments` | `id` (PK) | `fee_structure_id?`, `name`, `due_date`, `amount`, `late_fee_type`, `late_fee_amount`, `grace_period_days` | `fee_structure_id` -> `fee_structures.id` |
| `student_fees` | `id` (PK) | `student_id?`, `academic_year_id?`, `fee_structure_id?`, `amount`, `paid_amount`, `discount_amount`, `fine_amount`, `balance_amount`, `status`, `due_date?`, `remarks?` | `student_id` -> FK(`students.id`), `fee_structure_id` -> `fee_structures.id` |
| `student_fee_items` | `id` (PK) | `student_fee_id`, `fee_structure_item_id?`, `fee_type_id`, `fee_installment_id?`, `name`, `amount`, `paid_amount`, `discount_amount`, `fine_amount`, `balance_amount`, `due_date?`, `status` | `student_fee_id` -> `student_fees.id`, `fee_type_id` -> `fee_types.id`, `fee_installment_id` -> `fee_installments.id` |
| `payments` | `id` (PK), `payment_no` (UK), `receipt_no` (UK) | `student_id?`, `academic_year_id?`, `student_fee_id?`, `amount`, `discount_amount`, `fine_amount`, `total_paid`, `status`, `payment_date?`, `payment_method`, `payment_reference?`, `bank_name?`, `cheque_date?`, `collected_by?`, `reversal_reason?`, `reversed_at?`, `reversed_by?` | `student_id` -> `students.id`, `student_fee_id` -> `student_fees.id` |
| `fee_payment_items` | `id` (PK) | `payment_id`, `student_fee_item_id?`, `amount`, `discount_amount`, `fine_amount`, `note?` | `payment_id` -> `payments.id`, `student_fee_item_id` -> `student_fee_items.id` |
| `expenses` | `id` (PK) | `title`, `amount`, `date`, `description?` | — |

#### Library, Transport & Hostel
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `book_categories` | `id` (PK) | `name`, `description?` | — |
| `library_subjects` | `id` (PK) | `name`, `category_id?`, `subject_code?` | `category_id` -> FK(`book_categories.id`) |
| `books` | `id` (PK) | `title`, `category_id?`, `subject_id?`, `book_no?`, `isbn_no?`, `publisher_name?`, `author_name?`, `rack_number?`, `quantity`, `available_quantity`, `book_price`, `cover_photo?` | `category_id` -> FK(`book_categories.id`), `subject_id` -> FK(`library_subjects.id`) |
| `library_members` | `id` (PK) | `member_type`, `member_id?`, `user_id?`, `student_id?`, `staff_id?`, `name`, `email?`, `phone?`, `status` | `user_id` -> FK(`users.id`), `student_id` -> FK(`students.id`), `staff_id` -> FK(`staff.id`) |
| `book_issues` | `id` (PK) | `library_member_id`, `book_id`, `issue_date`, `due_date`, `return_date?`, `status`, `note?` | `library_member_id` -> FK(`library_members.id`), `book_id` -> FK(`books.id`) |
| `routes` | `id` (PK) | `title`, `fare?`, `branch_id?` | `branch_id` -> FK(`branches.id`) |
| `vehicles` | `id` (PK) | `vehicle_no`, `vehicle_model?`, `year_made?`, `driver_id?`, `driver_name?`, `driver_license?`, `driver_contact?`, `branch_id?` | `branch_id` -> FK(`branches.id`), `driver_id` -> `staff.id` |
| `assign_vehicles` | `id` (PK) | `route_id`, `vehicle_id`, `branch_id?` | `route_id` -> `routes.id`, `vehicle_id` -> `vehicles.id` |
| `dormitories` | `id` (PK) | `name`, `type?`, `address?`, `intake?`, `description?`, `branch_id?` | `branch_id` -> FK(`branches.id`) |
| `room_types` | `id` (PK) | `name`, `description?`, `branch_id?` | `branch_id` -> `branches.id` |
| `dormitory_rooms` | `id` (PK) | `dormitory_id`, `room_number?`, `room_type_id?`, `name`, `number_of_bed?`, `cost_per_bed?`, `branch_id?` | `dormitory_id` -> FK(`dormitories.id`), `branch_id` -> FK(`branches.id`), `room_type_id` -> `room_types.id` |

#### Front Office, E-Learning, Communication & Utilities
| Table | Primary / Unique Keys | Key Columns & Types | Foreign Keys / Relations |
| --- | --- | --- | --- |
| `admission_queries` | `id` (PK) | `name`, `phone`, `email?`, `message?`, `follow_up_date?`, `source?`, `status` | — |
| `complaints` | `id` (PK) | `complaint_by`, `phone?`, `email?`, `date`, `description`, `action_taken?`, `complaint_type?`, `source?`, `status` | — |
| `phone_call_logs` | `id` (PK) | `name`, `phone`, `call_type?`, `date`, `follow_up_date?`, `note?` | — |
| `postal_receives` | `id` (PK) | `from_title`, `reference_no?`, `address?`, `date`, `file?` | — |
| `postal_dispatches` | `id` (PK) | `to_title`, `reference_no?`, `address?`, `date`, `file?` | — |
| `assignments` | `id` (PK) | `class_id`, `section_id`, `subject_id`, `title`, `description?`, `assignment_date`, `submission_date`, `file?`, `created_by?` | `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `subject_id` -> FK(`subjects.id`), `created_by` -> FK(`users.id`) |
| `assignment_submissions` | `id` (PK) | `assignment_id`, `student_id`, `file?`, `remarks?`, `submitted_at?` | `assignment_id` -> FK(`assignments.id`), `student_id` -> FK(`students.id`) |
| `study_materials` | `id` (PK) | `title`, `class_id?`, `section_id?`, `subject_id?`, `description?`, `file?`, `uploaded_by` | `class_id` -> FK(`classes.id`), `section_id` -> FK(`sections.id`), `subject_id` -> FK(`subjects.id`), `uploaded_by` -> FK(`users.id`) |
| `download_content_types` | `id` (PK) | `name`, `description?` | — |
| `download_contents` | `id` (PK) | `type_id`, `title`, `description?`, `file?`, `uploaded_by` | `type_id` -> FK(`download_content_types.id`), `uploaded_by` -> FK(`users.id`) |
| `shared_contents` | `id` (PK) | `content_id`, `shared_with_role` | `content_id` -> FK(`download_contents.id`) |
| `videos` | `id` (PK) | `title`, `youtube_link`, `description?`, `uploaded_by` | `uploaded_by` -> FK(`users.id`) |
| `events` | `id` (PK) | `title`, `description?`, `start_date`, `end_date?`, `color?`, `roles?`, `location?`, `url?`, `user_id?`, `google_event_id?` | `user_id` -> FK(`users.id`) |
| `notifications` | `id` (PK) | `user_id`, `sender_id?`, `title`, `message`, `type`, `data?`, `is_read` | `user_id` -> FK(`users.id`), `sender_id` -> FK(`users.id`) |
| `device_tokens` | `id` (PK) | `user_id`, `token`, `device_type` | `user_id` -> FK(`users.id`) |
| `messages` | `id` (PK) | `sender_id`, `receiver_id`, `message`, `is_read` | `sender_id` -> FK(`users.id`), `receiver_id` -> FK(`users.id`) |
| `message_threads` | `id` (PK) | `subject?`, `created_by` | `created_by` -> FK(`users.id`) |
| `todos` | `id` (PK) | `user_id`, `title`, `is_completed`, `date?` | `user_id` -> FK(`users.id`) |
| `files` | `id` (PK) | `file_name`, `file_path`, `module?`, `uploaded_by` | `uploaded_by` -> FK(`users.id`) |
| `certificate_templates` | `id` (PK) | `name`, `template`, `status` | — |
| `generated_certificates` | `id` (PK) | `student_id`, `certificate_template_id`, `issue_date`, `file?` | `student_id` -> FK(`students.id`), `certificate_template_id` -> FK(`certificate_templates.id`) |
| `id_card_templates` | `id` (PK) | `title?`, `name`, `role`, `applicable_user?`, `layout`, `page_layout_width`, `page_layout_height`, `field_positions?`, `element_colors?`, `back_side_content?`, `status` | — |
| `generated_id_cards` | `id` (PK) | `student_id`, `template_id`, `file?` | `student_id` -> FK(`students.id`), `template_id` -> FK(`id_card_templates.id`) |
| `bulk_print_logs` | `id` (PK) | `type`, `generated_by`, `file?` | `generated_by` -> FK(`users.id`) |
