<?php

namespace App\Observers;

use App\Models\Task;
use App\Services\TaskProgressCalculator;

class TaskObserver
{
    public function __construct(private readonly TaskProgressCalculator $calculator) {}

    public function saved(Task $task): void
    {
        $this->calculator->recalculateForTask($task);
    }

    public function deleted(Task $task): void
    {
        if ($task->parent_id) {
            $parent = Task::query()->find($task->parent_id);

            if ($parent) {
                $this->calculator->recalculateForTask($parent);

                return;
            }
        }

        if ($task->project_id) {
            $this->calculator->recalculateForTask($task);
        }
    }
}
