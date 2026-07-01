<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ActiveProjectsWidget extends TableWidget
{
    protected static ?string $heading = 'Active Projects';

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Project::query()->where('status', ProjectStatus::Active->value))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('category.name')->badge(),
                TextColumn::make('progress')->suffix('%'),
                TextColumn::make('tasks_count')->counts('tasks')->label('Tasks'),
            ])
            ->paginated(false);
    }
}
