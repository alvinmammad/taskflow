<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/projects')->assertRedirect('/admin/login');
    }

    public function test_authenticated_user_can_access_resource_pages(): void
    {
        Artisan::call('shield:generate', ['--panel' => 'admin', '--all' => true]);

        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::all());
        $user->assignRole('super_admin');

        $category = ProjectCategory::create(['name' => 'Backend', 'slug' => 'backend']);
        $project = Project::create([
            'name' => 'Demo Project',
            'slug' => 'demo-project',
            'project_category_id' => $category->id,
            'status' => 'active',
        ]);
        Task::create([
            'project_id' => $project->id,
            'title' => 'Demo Task',
            'status' => 'to_do',
            'priority' => 'medium',
        ]);

        $this->actingAs($user);

        $this->get('/admin/projects')->assertOk();
        $this->get('/admin/projects/create')->assertOk();
        $this->get("/admin/projects/{$project->id}")->assertOk();
        $this->get("/admin/projects/{$project->id}/edit")->assertOk();

        $this->get('/admin/tasks')->assertOk();
        $this->get('/admin/tasks/create')->assertOk();

        $task = Task::first();
        $this->get("/admin/tasks/{$task->id}")->assertOk();
        $this->get("/admin/tasks/{$task->id}/edit")->assertOk();

        $this->get('/admin/labels')->assertOk();
        $this->get('/admin/project-categories')->assertOk();
        $this->get('/admin/task-board')->assertOk();
        $this->get('/admin/task-calendar')->assertOk();
        $this->get('/admin/task-timeline')->assertOk();
        $this->get('/admin')->assertOk();
    }
}
