<?php

namespace App\Filament\Pages\Widgets;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Saade\FilamentFullCalendar\Data\EventData;
use Saade\FilamentFullCalendar\Widgets\FullCalendarWidget;

class TaskCalendarWidget extends FullCalendarWidget
{
    public Model|string|null $model = Task::class;

    public function fetchEvents(array $info): array
    {
        return Task::query()
            ->whereNotNull('due_date')
            ->where('is_archived', false)
            ->whereBetween('due_date', [$info['start'], $info['end']])
            ->get()
            ->map(fn (Task $task) => EventData::make()
                ->id((string) $task->id)
                ->title($task->title)
                ->start($task->due_date->toDateString())
                ->allDay(true)
                ->backgroundColor($this->colorForStatus($task->status))
                ->url(TaskResource::getUrl('view', ['record' => $task]))
                ->toArray())
            ->all();
    }

    protected function headerActions(): array
    {
        return [];
    }

    protected function modalActions(): array
    {
        return [];
    }

    protected function colorForStatus(TaskStatus $status): string
    {
        return match ($status) {
            TaskStatus::ToDo => '#6b7280',
            TaskStatus::InProgress => '#3b82f6',
            TaskStatus::Review => '#f59e0b',
            TaskStatus::Blocked => '#ef4444',
            TaskStatus::Done => '#10b981',
        };
    }
}
