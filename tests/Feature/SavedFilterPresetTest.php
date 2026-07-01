<?php

namespace Tests\Feature;

use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\SavedFilter;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SavedFilterPresetTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', ['--panel' => 'admin', '--all' => true]);

        $this->user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::all());
        $this->user->assignRole('super_admin');

        $category = ProjectCategory::create(['name' => 'Backend', 'slug' => 'backend']);
        $project = Project::create([
            'name' => 'Demo Project',
            'slug' => 'demo-project',
            'project_category_id' => $category->id,
            'status' => 'active',
        ]);
        Task::create([
            'project_id' => $project->id,
            'title' => 'Critical Task',
            'status' => 'to_do',
            'priority' => 'critical',
        ]);

        $this->actingAs($this->user);
    }

    public function test_user_can_save_current_table_filters_as_a_preset(): void
    {
        Livewire::test(ListTasks::class)
            ->set('tableFilters.priority.value', 'critical')
            ->callAction('saveFilterPreset', data: ['name' => 'My Critical Tasks'])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('saved_filters', [
            'user_id' => $this->user->id,
            'resource' => 'tasks',
            'name' => 'My Critical Tasks',
        ]);

        $preset = SavedFilter::first();
        $this->assertSame('critical', $preset->filters['priority']['value'] ?? null);
    }

    public function test_user_can_apply_a_saved_preset(): void
    {
        $preset = SavedFilter::create([
            'user_id' => $this->user->id,
            'resource' => 'tasks',
            'name' => 'My Critical Tasks',
            'filters' => ['priority' => ['value' => 'critical']],
        ]);

        Livewire::test(ListTasks::class)
            ->callAction("apply-preset-{$preset->id}")
            ->assertSet('tableFilters.priority.value', 'critical');
    }

    public function test_user_can_delete_a_saved_preset(): void
    {
        $preset = SavedFilter::create([
            'user_id' => $this->user->id,
            'resource' => 'tasks',
            'name' => 'My Critical Tasks',
            'filters' => ['priority' => ['value' => 'critical']],
        ]);

        Livewire::test(ListTasks::class)
            ->callAction("delete-preset-{$preset->id}");

        $this->assertDatabaseMissing('saved_filters', ['id' => $preset->id]);
    }
}
