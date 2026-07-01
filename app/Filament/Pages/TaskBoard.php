<?php

namespace App\Filament\Pages;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Relaticle\Flowforge\Board;
use Relaticle\Flowforge\BoardPage;
use Relaticle\Flowforge\Column;
use Relaticle\Flowforge\Components\CardFlex;
use UnitEnum;

class TaskBoard extends BoardPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Board';

    protected static ?string $title = 'Task Board';

    protected static UnitEnum|string|null $navigationGroup = 'Work';

    protected static ?int $navigationSort = 3;

    public function board(Board $board): Board
    {
        return $board
            ->query($this->getEloquentQuery())
            ->recordTitleAttribute('title')
            ->columnIdentifier('status')
            ->positionIdentifier('sort_order')
            ->columns([
                Column::make(TaskStatus::ToDo->value)->label('To Do')->color('gray'),
                Column::make(TaskStatus::InProgress->value)->label('In Progress')->color('info'),
                Column::make(TaskStatus::Review->value)->label('Review')->color('warning'),
                Column::make(TaskStatus::Blocked->value)->label('Blocked')->color('danger'),
                Column::make(TaskStatus::Done->value)->label('Done')->color('success'),
            ])
            ->filters([
                SelectFilter::make('project_id')->relationship('project', 'name')->label('Project'),
            ])
            ->cardSchema(fn (Schema $schema) => $schema->components([
                CardFlex::make([
                    TextEntry::make('project.name')->badge(),
                    TextEntry::make('priority')->badge(),
                ]),
                TextEntry::make('due_date')->date()->placeholder('No due date')->icon(Heroicon::OutlinedCalendar),
            ]))
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Task $record) => TaskResource::getUrl('view', ['record' => $record])),
            ]);
    }

    public function getEloquentQuery(): Builder
    {
        return Task::query()->where('is_archived', false);
    }
}
