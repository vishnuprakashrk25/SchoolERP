<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\LessonPlan;
use App\Models\Classes;
use App\Models\Section;
use App\Models\Subject;

class LessonPlanApiTest extends TestCase
{
    protected function authenticate()
    {
        $user = User::first() ?? User::factory()->create();
        return $this->actingAs($user, 'sanctum');
    }

    public function test_can_list_lesson_plans()
    {
        $response = $this->authenticate()->getJson('/api/lesson-plans');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id', 'sl', 'title', 'teacher_name', 'subject_name',
                    'class_section', 'chapter_number', 'no_of_periods',
                    'periods_label', 'date', 'status'
                ]
            ],
            'meta'
        ]);
    }

    public function test_can_get_form_dropdown_data()
    {
        $response = $this->authenticate()->getJson('/api/lesson-plans/form-data');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'classes', 'subjects', 'teachers', 'statuses'
            ]
        ]);
    }

    public function test_can_list_approvals()
    {
        $response = $this->authenticate()->getJson('/api/lesson-plan-approvals');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id', 'sl', 'teacher', 'title_of_lesson',
                    'subject', 'class_section', 'periods', 'status'
                ]
            ],
            'meta'
        ]);
    }

    public function test_can_create_and_view_lesson_plan_with_schedules()
    {
        $cls = Classes::first();
        $sec = Section::first();
        $sub = Subject::first();

        $payload = [
            'title'                    => 'Cell Biology & Mitosis',
            'subject_id'               => $sub ? $sub->id : null,
            'class_id'                 => $cls ? $cls->id : null,
            'section_id'               => $sec ? $sec->id : null,
            'teacher_name'             => 'Dr. Robert Lang',
            'date'                     => '2026-11-28',
            'chapter_number'           => 'Chapter 5',
            'page_numbers'             => '60 - 75',
            'no_of_periods'            => 5,
            'objectives'               => 'Understand cell cycle phases and mitosis stages',
            'introductory_activities'  => 'Observe onion root tip under microscope',
            'teaching_aids_activities' => '3D cell model and video animation',
            'status'                   => 'Under Review',
            'schedules'                => [
                [
                    'assignment_type' => 'Class Assignment',
                    'monday'          => 'Interphase overview',
                    'tuesday'         => 'Prophase and Metaphase drawing',
                    'wednesday'       => 'Anaphase and Telophase observation',
                    'thursday'        => 'Cytokinesis comparison in plant vs animal cells',
                    'friday'          => 'Lab quiz',
                    'saturday'        => null,
                ],
                [
                    'assignment_type' => 'Home Assignment',
                    'monday'          => 'Read pages 60-63',
                    'tuesday'         => 'Complete cell cycle wheel diagram',
                    'wednesday'       => 'Summary of spindle fibers',
                    'thursday'        => 'Practice worksheet 5.2',
                    'friday'          => 'Prepare notes',
                    'saturday'        => null,
                ]
            ]
        ];

        $res = $this->authenticate()->postJson('/api/lesson-plans', $payload);
        $res->assertStatus(201);
        $id = $res->json('data.id');

        // Verify Show endpoint
        $showRes = $this->authenticate()->getJson("/api/lesson-plans/{$id}");
        $showRes->assertStatus(200);
        $this->assertCount(2, $showRes->json('data.schedules'));

        // Verify Action Approval
        $actionRes = $this->authenticate()->postJson("/api/lesson-plan-approvals/{$id}/action", [
            'action'  => 'Approved',
            'remarks' => 'Looks great, approved for next week.'
        ]);
        $actionRes->assertStatus(200);
        $this->assertEquals('Approved', $actionRes->json('data.status'));
    }
}
