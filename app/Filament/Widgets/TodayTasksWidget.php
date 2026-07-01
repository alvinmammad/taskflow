<?php

namespace App\Filament\Widgets;

use App\Enums\TaskStatus;
use App\Models\Task;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayTasksWidget extends TableWidget
{
    protected static ?string $heading = "Today's Tasks";

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = [
        'md' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Task::query()
                    ->whereDate('due_date', now()->toDateString())
                    ->where('status', '!=', TaskStatus::Done->value)
            )
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('project.name')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('priority')->badge(),
            ])
            ->paginated(false);
    }
}
