<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Widgets\ChartWidget;

class ProjectProgressChart extends ChartWidget
{
    protected ?string $heading = 'Project Progress';

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $projects = Project::query()
            ->where('status', ProjectStatus::Active->value)
            ->orderByDesc('progress')
            ->limit(10)
            ->get(['name', 'progress']);

        return [
            'datasets' => [
                [
                    'label' => 'Progress (%)',
                    'data' => $projects->pluck('progress')->all(),
                    'backgroundColor' => '#3b82f6',
                ],
            ],
            'labels' => $projects->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
