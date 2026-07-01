<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;

class TaskProgressCalculator
{
    /**
     * Recalculate progress for the given task, all of its ancestors, and its project.
     * Uses direct query updates (not Eloquent saves) so this never re-triggers
     * the observer that called it.
     */
    public function recalculateForTask(Task $task): void
    {
        $taskId = $task->id;

        while ($taskId !== null) {
            $current = Task::query()->find($taskId);

            if (! $current) {
                break;
            }

            $this->updateTaskProgress($current);
            $taskId = $current->parent_id;
        }

        if ($task->project_id) {
            $this->updateProjectProgress($task->project_id);
        }
    }

    protected function updateTaskProgress(Task $task): void
    {
        $children = Task::query()->where('parent_id', $task->id);
        $childCount = (clone $children)->count();

        $progress = $childCount > 0
            ? (int) round((clone $children)->avg('progress'))
            : ($task->status === TaskStatus::Done ? 100 : 0);

        Task::query()->where('id', $task->id)->update(['progress' => $progress]);
    }

    protected function updateProjectProgress(int $projectId): void
    {
        $topLevelTasks = Task::query()->where('project_id', $projectId)->whereNull('parent_id');
        $count = (clone $topLevelTasks)->count();

        $progress = $count > 0 ? (int) round((clone $topLevelTasks)->avg('progress')) : 0;

        Project::query()->where('id', $projectId)->update(['progress' => $progress]);
    }
}
