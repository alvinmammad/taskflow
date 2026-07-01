<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Comment;
use App\Models\Label;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'itsmammadov@gmail.com'],
            ['name' => 'Alvin Mammadov', 'password' => bcrypt('password')],
        );

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $user->assignRole($superAdmin);

        $categories = collect([
            ['name' => 'Backend', 'color' => '#3b82f6'],
            ['name' => 'Frontend', 'color' => '#8b5cf6'],
            ['name' => 'Infrastructure', 'color' => '#10b981'],
        ])->map(fn (array $data) => ProjectCategory::firstOrCreate(
            ['slug' => Str::slug($data['name'])],
            ['name' => $data['name'], 'color' => $data['color']],
        ));

        $labels = collect([
            ['name' => 'urgent', 'color' => '#ef4444'],
            ['name' => 'bug', 'color' => '#f97316'],
            ['name' => 'enhancement', 'color' => '#3b82f6'],
            ['name' => 'documentation', 'color' => '#6b7280'],
        ])->map(fn (array $data) => Label::firstOrCreate(['name' => $data['name']], $data));

        $projectsData = [
            ['name' => 'Citizen Portal Revamp', 'status' => ProjectStatus::Active, 'category' => 0],
            ['name' => 'Internal HR System', 'status' => ProjectStatus::Active, 'category' => 1],
            ['name' => 'Data Center Migration', 'status' => ProjectStatus::Planning, 'category' => 2],
            ['name' => 'Legacy API Decommission', 'status' => ProjectStatus::OnHold, 'category' => 0],
        ];

        foreach ($projectsData as $data) {
            $project = Project::firstOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'status' => $data['status'],
                    'project_category_id' => $categories[$data['category']]->id,
                    'owner_id' => $user->id,
                    'color' => '#'.dechex(random_int(0x100000, 0xFFFFFF)),
                    'start_date' => now()->subWeeks(random_int(1, 6)),
                ],
            );

            $project->labels()->syncWithoutDetaching($labels->random(random_int(1, 2))->pluck('id'));

            if ($project->tasks()->exists()) {
                continue;
            }

            foreach (['Design & Planning', 'Implementation', 'Testing & Rollout'] as $epicTitle) {
                $epic = Task::create([
                    'project_id' => $project->id,
                    'title' => $epicTitle,
                    'status' => TaskStatus::InProgress,
                    'priority' => TaskPriority::High,
                    'created_by' => $user->id,
                    'assigned_to' => $user->id,
                ]);

                $epic->labels()->attach($labels->random()->id);

                $subtaskStatuses = fake()->randomElements(TaskStatus::cases(), 3);

                foreach ($subtaskStatuses as $i => $status) {
                    $dueDate = match (true) {
                        $status === TaskStatus::Done => now()->subDays(random_int(1, 10)),
                        $i === 0 => now()->subDays(random_int(1, 5)), // overdue
                        $i === 1 => now(), // due today
                        default => now()->addDays(random_int(1, 14)),
                    };

                    $subtask = Task::create([
                        'project_id' => $project->id,
                        'parent_id' => $epic->id,
                        'title' => fake()->sentence(4),
                        'description' => fake()->paragraph(),
                        'status' => $status,
                        'priority' => fake()->randomElement(TaskPriority::cases()),
                        'due_date' => $dueDate,
                        'completed_at' => $status === TaskStatus::Done ? $dueDate : null,
                        'estimated_effort' => random_int(2, 16),
                        'actual_effort' => $status === TaskStatus::Done ? random_int(2, 16) : null,
                        'assigned_to' => $user->id,
                        'created_by' => $user->id,
                    ]);

                    Comment::create([
                        'task_id' => $subtask->id,
                        'user_id' => $user->id,
                        'body' => fake()->sentence(10),
                        'is_internal_note' => fake()->boolean(30),
                    ]);
                }
            }
        }
    }
}
