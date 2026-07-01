<?php

namespace App\Filament\Pages;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Project;
use App\Models\Task;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class TaskTimeline extends Page
{
    protected string $view = 'filament.pages.task-timeline';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Timeline';

    protected static ?string $title = 'Task Timeline';

    protected static UnitEnum|string|null $navigationGroup = 'Work';

    protected static ?int $navigationSort = 5;

    public int $monthOffset = 0;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previousMonth')
                ->label('Previous')
                ->icon(Heroicon::OutlinedChevronLeft)
                ->color('gray')
                ->action(fn () => $this->monthOffset--),
            Action::make('currentRange')
                ->label($this->getRangeStart()->format('F Y'))
                ->color('gray')
                ->disabled(),
            Action::make('nextMonth')
                ->label('Next')
                ->icon(Heroicon::OutlinedChevronRight)
                ->iconPosition('after')
                ->color('gray')
                ->action(fn () => $this->monthOffset++),
        ];
    }

    public function getRangeStart(): Carbon
    {
        return now()->startOfMonth()->addMonthsNoOverflow($this->monthOffset);
    }

    public function getRangeEnd(): Carbon
    {
        return $this->getRangeStart()->copy()->endOfMonth();
    }

    public function getTotalDays(): int
    {
        return (int) round($this->getRangeStart()->diffInDays($this->getRangeEnd())) + 1;
    }

    /**
     * @return Collection<int, array{project: Project, tasks: Collection<int, array{task: Task, left: float, width: float}>}>
     */
    public function getTimelineData(): Collection
    {
        $start = $this->getRangeStart();
        $end = $this->getRangeEnd();
        $totalDays = $this->getTotalDays();

        return Task::query()
            ->where('is_archived', false)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $start)
            ->where(function ($query) use ($end) {
                $query->whereDate('start_date', '<=', $end)
                    ->orWhereNull('start_date')
                    ->orWhereDate('due_date', '<=', $end);
            })
            ->with('project')
            ->get()
            ->groupBy('project_id')
            ->map(fn (Collection $tasks) => [
                'project' => $tasks->first()->project,
                'tasks' => $tasks->map(function (Task $task) use ($start, $end, $totalDays) {
                    $barStart = ($task->start_date ?? $task->due_date)->max($start);
                    $barEnd = $task->due_date->min($end);

                    $offsetDays = (int) round($start->diffInDays($barStart));
                    $spanDays = max((int) round($barStart->diffInDays($barEnd)) + 1, 1);

                    return [
                        'task' => $task,
                        'left' => round($offsetDays / $totalDays * 100, 2),
                        'width' => max(round($spanDays / $totalDays * 100, 2), 2.0),
                    ];
                }),
            ])
            ->sortBy(fn (array $group) => $group['project']->name);
    }

    public function colorForStatus(TaskStatus $status): string
    {
        return match ($status) {
            TaskStatus::ToDo => 'bg-gray-400',
            TaskStatus::InProgress => 'bg-blue-500',
            TaskStatus::Review => 'bg-amber-500',
            TaskStatus::Blocked => 'bg-red-500',
            TaskStatus::Done => 'bg-emerald-500',
        };
    }

    public function taskUrl(Task $task): string
    {
        return TaskResource::getUrl('view', ['record' => $task]);
    }
}
