<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Category')->badge(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('progress')->suffix('%')->sortable(),
                TextColumn::make('tasks_count')->counts('tasks')->label('Tasks'),
                TextColumn::make('start_date')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('end_date')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_archived')->boolean()->label('Archived'),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(ProjectStatus::class),
                SelectFilter::make('project_category_id')->relationship('category', 'name')->label('Category'),
                TernaryFilter::make('is_archived')->label('Archived'),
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
