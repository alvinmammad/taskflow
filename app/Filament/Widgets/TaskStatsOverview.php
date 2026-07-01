<?php

namespace App\Filament\Widgets;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TaskStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today = now()->toDateString();

        return [
            Stat::make('Due Today', Task::query()->whereDate('due_date', $today)->where('status', '!=', TaskStatus::Done->value)->count()),
            Stat::make('Overdue', Task::query()->whereDate('due_date', '<', $today)->where('status', '!=', TaskStatus::Done->value)->count())
                ->color('danger'),
            Stat::make('In Progress', Task::query()->where('status', TaskStatus::InProgress->value)->count())
                ->color('info'),
            Stat::make('Completed This Week', Task::query()->where('status', TaskStatus::Done->value)->whereBetween('completed_at', [now()->startOfWeek(), now()->endOfWeek()])->count())
                ->color('success'),
            Stat::make('Active Projects', Project::query()->where('status', 'active')->count()),
        ];
    }
}
