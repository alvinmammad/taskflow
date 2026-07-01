<?php

namespace App\Filament\Widgets;

use App\Enums\TaskStatus;
use App\Models\Task;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UpcomingDeadlinesWidget extends TableWidget
{
    protected static ?string $heading = 'Upcoming Deadlines';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = [
        'md' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Task::query()
                    ->whereBetween('due_date', [now()->addDay()->toDateString(), now()->addDays(7)->toDateString()])
                    ->where('status', '!=', TaskStatus::Done->value)
            )
            ->defaultSort('due_date')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('project.name')->badge(),
                TextColumn::make('due_date')->date()->sortable(),
                TextColumn::make('priority')->badge(),
            ])
            ->paginated(false);
    }
}
