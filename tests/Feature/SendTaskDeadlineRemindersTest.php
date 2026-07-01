<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendTaskDeadlineRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $category = ProjectCategory::create(['name' => 'Backend', 'slug' => 'backend']);
        $this->project = Project::create([
            'name' => 'Demo Project',
            'slug' => 'demo-project',
            'project_category_id' => $category->id,
            'status' => 'active',
        ]);
    }

    public function test_it_notifies_a_user_about_due_and_overdue_tasks(): void
    {
        Task::create([
            'project_id' => $this->project->id,
            'title' => 'Due today',
            'status' => 'to_do',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'due_date' => today(),
        ]);
        Task::create([
            'project_id' => $this->project->id,
            'title' => 'Overdue',
            'status' => 'to_do',
            'priority' => 'high',
            'assigned_to' => $this->user->id,
            'due_date' => today()->subDays(3),
        ]);
        Task::create([
            'project_id' => $this->project->id,
            'title' => 'Done, should be ignored',
            'status' => 'done',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'due_date' => today()->subDay(),
        ]);
        Task::create([
            'project_id' => $this->project->id,
            'title' => 'Due in future, should be ignored',
            'status' => 'to_do',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'due_date' => today()->addWeek(),
        ]);

        $this->artisan('app:send-task-deadline-reminders')->assertSuccessful();

        $this->assertCount(1, $this->user->notifications);
        $notification = $this->user->notifications->first();
        $this->assertSame('Task deadline reminder', $notification->data['title']);
        $this->assertStringContainsString('1 due today', $notification->data['body']);
        $this->assertStringContainsString('1 overdue', $notification->data['body']);
    }

    public function test_it_does_not_duplicate_the_reminder_on_the_same_day(): void
    {
        Task::create([
            'project_id' => $this->project->id,
            'title' => 'Overdue',
            'status' => 'to_do',
            'priority' => 'high',
            'assigned_to' => $this->user->id,
            'due_date' => today()->subDay(),
        ]);

        $this->artisan('app:send-task-deadline-reminders');
        $this->artisan('app:send-task-deadline-reminders');

        $this->assertCount(1, $this->user->notifications);
    }

    public function test_it_sends_nothing_when_no_tasks_are_due(): void
    {
        Task::create([
            'project_id' => $this->project->id,
            'title' => 'Due in future',
            'status' => 'to_do',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'due_date' => today()->addWeek(),
        ]);

        $this->artisan('app:send-task-deadline-reminders');

        $this->assertCount(0, $this->user->notifications);
    }
}
