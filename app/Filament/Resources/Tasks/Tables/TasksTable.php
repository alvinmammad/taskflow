<?php

namespace App\Filament\Resources\Tasks\Tables;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->parent?->title ? "Subtask of: {$record->parent->title}" : null),
                TextColumn::make('project.name')->badge()->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('priority')->badge()->sortable(),
                TextColumn::make('assignee.name')->label('Assignee')->toggleable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => $record->due_date && $record->due_date->isPast() && $record->status !== TaskStatus::Done ? 'danger' : null),
                TextColumn::make('progress')->suffix('%'),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('project_id')->relationship('project', 'name')->label('Project'),
                SelectFilter::make('status')->options(TaskStatus::class),
                SelectFilter::make('priority')->options(TaskPriority::class),
                SelectFilter::make('labels')->relationship('labels', 'name')->label('Labels'),
                TernaryFilter::make('is_archived')->label('Archived'),
                Filter::make('due_date')
                    ->schema([
                        DatePicker::make('due_from'),
                        DatePicker::make('due_until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['due_from'] ?? null, fn ($query, $date) => $query->whereDate('due_date', '>=', $date))
                        ->when($data['due_until'] ?? null, fn ($query, $date) => $query->whereDate('due_date', '<=', $date))),
                Filter::make('overdue')
                    ->query(fn (Builder $query) => $query->whereDate('due_date', '<', now())->where('status', '!=', TaskStatus::Done->value))
                    ->toggle(),
            ])
            ->persistFiltersInSession()
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
