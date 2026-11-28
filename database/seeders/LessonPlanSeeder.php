<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LessonPlan;
use App\Models\LessonPlanSchedule;
use App\Models\Classes;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Staff;

class LessonPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ensure an Academic Year exists
        $academicYear = \App\Models\AcademicYear::first();
        $academicYearId = $academicYear ? $academicYear->id : null;

        // Ensure required Classes exist
        $class8 = Classes::firstOrCreate(['name' => 'Class 8'], ['name' => 'Class 8', 'academic_year_id' => $academicYearId]);
        $class9 = Classes::firstOrCreate(['name' => 'Class 9'], ['name' => 'Class 9', 'academic_year_id' => $academicYearId]);
        $class10 = Classes::firstOrCreate(['name' => 'Class 10'], ['name' => 'Class 10', 'academic_year_id' => $academicYearId]);

        // 2. Ensure Sections exist
        $secA8 = Section::firstOrCreate(['name' => 'Section A', 'class_id' => $class8->id], ['name' => 'Section A', 'class_id' => $class8->id]);
        $secA9 = Section::firstOrCreate(['name' => 'Section A', 'class_id' => $class9->id], ['name' => 'Section A', 'class_id' => $class9->id]);
        $secC9 = Section::firstOrCreate(['name' => 'Section C', 'class_id' => $class9->id], ['name' => 'Section C', 'class_id' => $class9->id]);
        $secB10 = Section::firstOrCreate(['name' => 'Section B', 'class_id' => $class10->id], ['name' => 'Section B', 'class_id' => $class10->id]);

        // 3. Ensure Subjects exist
        $subScience = Subject::firstOrCreate(['name' => 'Science'], ['name' => 'Science', 'code' => 'SCI101']);
        $subMath = Subject::firstOrCreate(['name' => 'Mathematics'], ['name' => 'Mathematics', 'code' => 'MTH101']);
        $subEnglish = Subject::firstOrCreate(['name' => 'English'], ['name' => 'English', 'code' => 'ENG101']);
        $subSocial = Subject::firstOrCreate(['name' => 'Social Science'], ['name' => 'Social Science', 'code' => 'SOC101']);

        // 4. Ensure Teachers (Staff) exist
        $sarah = Staff::firstOrCreate(
            ['full_name' => 'Sarah Jenkins'],
            [
                'full_name'   => 'Sarah Jenkins',
                'email'       => 'sarah.jenkins@school.com',
                'phone'       => '9876543211',
                'designation' => 'Senior Science Teacher',
                'staff_code'  => 'STAFF-101'
            ]
        );

        $david = Staff::firstOrCreate(
            ['full_name' => 'David Mathew'],
            [
                'full_name'   => 'David Mathew',
                'email'       => 'david.mathew@school.com',
                'phone'       => '9876543212',
                'designation' => 'Mathematics Teacher',
                'staff_code'  => 'STAFF-102'
            ]
        );

        $claire = Staff::firstOrCreate(
            ['full_name' => 'Claire Vance'],
            [
                'full_name'   => 'Claire Vance',
                'email'       => 'claire.vance@school.com',
                'phone'       => '9876543213',
                'designation' => 'English Teacher',
                'staff_code'  => 'STAFF-103'
            ]
        );

        // 5. Seed Lesson Plans (From Screenshots)
        $plansData = [
            [
                'teacher_id'               => $sarah->id,
                'teacher_name'             => 'Sarah Jenkins',
                'title'                    => 'Photosynthesis & Plant Nutrition',
                'subject_id'               => $subScience->id,
                'subject_name'             => 'Science',
                'class_id'                 => $class8->id,
                'class_name'               => 'Class 8',
                'section_id'               => $secA8->id,
                'section_name'             => 'Section A',
                'chapter_number'           => 'Chapter 4',
                'page_numbers'             => '42 - 58',
                'no_of_periods'            => 6,
                'date'                     => '2026-11-27',
                'status'                   => 'Approved',
                'objectives'               => 'List the key concepts and student learning outcomes regarding light reactions, chlorophyll, and Calvin cycle.',
                'introductory_activities'  => 'Warm-up hook, recall questions, prior knowledge activation using variegated leaf examples.',
                'teaching_aids_activities' => 'Teaching aids, digital board visuals, lab equipment (microscope, iodine test for starch), student group activities.',
                'schedules'                => [
                    [
                        'assignment_type' => 'Class Assignment',
                        'monday'          => 'In-class work for monday: Light reaction concept mapping',
                        'tuesday'         => 'In-class work for tuesday: Chloroplast structure diagram',
                        'wednesday'       => 'In-class work for wednesday: Starch test lab experiment',
                        'thursday'        => 'In-class work for thursday: Calvin cycle group discussion',
                        'friday'          => 'In-class work for friday: Review and Q&A session',
                        'saturday'        => 'In-class work for saturday: Weekly formative assessment',
                    ],
                    [
                        'assignment_type' => 'Home Assignment',
                        'monday'          => 'Homework for monday: Read textbook page 42-45',
                        'tuesday'         => 'Homework for tuesday: Worksheet 4.1 on chlorophyll',
                        'wednesday'       => 'Homework for wednesday: Write up lab observations',
                        'thursday'        => 'Homework for thursday: Short essay on plant adaptations',
                        'friday'          => 'Homework for friday: Prepare for Saturday quiz',
                        'saturday'        => 'Homework for saturday: Weekend revision notes',
                    ],
                ]
            ],
            [
                'teacher_id'               => $david->id,
                'teacher_name'             => 'David Mathew',
                'title'                    => 'Quadratic Equations & Roots',
                'subject_id'               => $subMath->id,
                'subject_name'             => 'Mathematics',
                'class_id'                 => $class10->id,
                'class_name'               => 'Class 10',
                'section_id'               => $secB10->id,
                'section_name'             => 'Section B',
                'chapter_number'           => 'Chapter 3',
                'page_numbers'             => '15 - 28',
                'no_of_periods'            => 6,
                'date'                     => '2026-11-27',
                'status'                   => 'Under Review',
                'objectives'               => 'Understand quadratic form ax^2 + bx + c = 0, discriminant analysis, and finding roots via formula and factorization.',
                'introductory_activities'  => 'Review linear equations vs parabolas in real life (projectiles).',
                'teaching_aids_activities' => 'Graphing software, algebraic tiles, problem set sheets.',
                'schedules'                => [
                    [
                        'assignment_type' => 'Class Assignment',
                        'monday'          => 'Standard form identification drill',
                        'tuesday'         => 'Factorization practice problems',
                        'wednesday'       => 'Completing the square walk-through',
                        'thursday'        => 'Quadratic formula derivation',
                        'friday'          => 'Discriminant nature of roots exploration',
                        'saturday'        => 'Problem-solving speed test',
                    ],
                    [
                        'assignment_type' => 'Home Assignment',
                        'monday'          => 'Exercises 3.1 Q1-10',
                        'tuesday'         => 'Exercises 3.2 Factorization drill',
                        'wednesday'       => 'Exercises 3.3 Completing square',
                        'thursday'        => 'Practice formula on 5 complex roots',
                        'friday'          => 'Revise chapter summary',
                        'saturday'        => 'Weekend challenge problems',
                    ],
                ]
            ],
            [
                'teacher_id'               => $claire->id,
                'teacher_name'             => 'Claire Vance',
                'title'                    => 'The Road Not Taken - Robert Frost',
                'subject_id'               => $subEnglish->id,
                'subject_name'             => 'English',
                'class_id'                 => $class9->id,
                'class_name'               => 'Class 9',
                'section_id'               => $secA9->id,
                'section_name'             => 'Section A',
                'chapter_number'           => 'Poem 1',
                'page_numbers'             => '5 - 9',
                'no_of_periods'            => 4,
                'date'                     => '2026-11-27',
                'status'                   => 'Revision Needed',
                'status_remarks'           => 'Please provide more details on Friday group recitation activity.',
                'objectives'               => 'Appreciate poetic devices (metaphor, rhyme scheme ABAAB), analyze theme of choice and individuality.',
                'introductory_activities'  => 'Ask students to describe a tough decision they had to make recently.',
                'teaching_aids_activities' => 'Audio recording of Robert Frost reading the poem, visual slides of yellow woods.',
                'schedules'                => [
                    [
                        'assignment_type' => 'Class Assignment',
                        'monday'          => 'Poem reading and stanza breakdown',
                        'tuesday'         => 'Poetic devices identification',
                        'wednesday'       => 'Theme analysis and symbolism discussion',
                        'thursday'        => 'Group recitation and intonation',
                        'friday'          => 'Essay writing: Significance of the title',
                        'saturday'        => null,
                    ],
                    [
                        'assignment_type' => 'Home Assignment',
                        'monday'          => 'Memorize stanza 1 and 2',
                        'tuesday'         => 'Write 5 lines on Frost style',
                        'wednesday'       => 'Answer comprehension questions 1-4',
                        'thursday'        => 'Draft personal connection paragraph',
                        'friday'          => 'Finalize essay submission',
                        'saturday'        => null,
                    ],
                ]
            ],
            [
                'teacher_id'               => $sarah->id,
                'teacher_name'             => 'Sarah Jenkins',
                'title'                    => 'The French Revolution',
                'subject_id'               => $subSocial->id,
                'subject_name'             => 'Social Science',
                'class_id'                 => $class9->id,
                'class_name'               => 'Class 9',
                'section_id'               => $secC9->id,
                'section_name'             => 'Section C',
                'chapter_number'           => 'Chapter 1',
                'page_numbers'             => '1 - 18',
                'no_of_periods'            => 6,
                'date'                     => '2026-11-27',
                'status'                   => 'Draft',
                'objectives'               => 'Causes of the French revolution: Estates system, subsistence crisis, storming of Bastille.',
                'introductory_activities'  => 'Timeline map of 18th-century Europe and feudal structure visual.',
                'teaching_aids_activities' => 'Historical maps, documentary snippet, cartoon analysis of three estates.',
                'schedules'                => [
                    [
                        'assignment_type' => 'Class Assignment',
                        'monday'          => 'Old Regime social order map',
                        'tuesday'         => 'Economic crisis discussion',
                        'wednesday'       => 'Tennis Court Oath role play',
                        'thursday'        => 'Declaration of the Rights of Man reading',
                        'friday'          => 'Reign of Terror review',
                        'saturday'        => 'Timeline quiz',
                    ],
                    [
                        'assignment_type' => 'Home Assignment',
                        'monday'          => 'Read section 1.1',
                        'tuesday'         => 'Draw the three estates pyramid',
                        'wednesday'       => 'Summary of Bastille events',
                        'thursday'        => 'Define key terms: Tithe, Taille, Livre',
                        'friday'          => 'Write essay on impact of revolution',
                        'saturday'        => 'Rest / review',
                    ],
                ]
            ],
        ];

        foreach ($plansData as $item) {
            $schedules = $item['schedules'] ?? [];
            unset($item['schedules']);

            $plan = LessonPlan::updateOrCreate(
                ['title' => $item['title'], 'class_name' => $item['class_name']],
                $item
            );

            // Recreate schedules
            LessonPlanSchedule::where('lesson_plan_id', $plan->id)->delete();
            foreach ($schedules as $sched) {
                LessonPlanSchedule::create(array_merge(['lesson_plan_id' => $plan->id], $sched));
            }
        }
    }
}
