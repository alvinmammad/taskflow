<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Widgets\TaskCalendarWidget;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class TaskCalendar extends Page
{
    protected string $view = 'filament.pages.task-calendar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Calendar';

    protected static ?string $title = 'Task Calendar';

    protected static UnitEnum|string|null $navigationGroup = 'Work';

    protected static ?int $navigationSort = 4;

    protected function getFooterWidgets(): array
    {
        return [
            TaskCalendarWidget::class,
        ];
    }
}
