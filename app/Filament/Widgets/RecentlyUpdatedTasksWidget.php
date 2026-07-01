<?php

namespace App\Filament\Widgets;

use App\Models\Task;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentlyUpdatedTasksWidget extends TableWidget
{
    protected static ?string $heading = 'Recently Updated Tasks';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = [
        'md' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Task::query())
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('project.name')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('updated_at')->since()->sortable(),
            ])
            ->paginated([5]);
    }
}
