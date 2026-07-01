<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Details')
                    ->columns(2)
                    ->components([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('project_id')
                            ->relationship('project', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('parent_id', null)),
                        Select::make('parent_id')
                            ->label('Parent task (epic)')
                            ->options(
                                fn (Get $get) => Task::query()
                                    ->when($get('project_id'), fn ($query, $projectId) => $query->where('project_id', $projectId))
                                    ->whereNull('parent_id')
                                    ->pluck('title', 'id'),
                            )
                            ->searchable()
                            ->preload(),
                        Select::make('status')
                            ->options(TaskStatus::class)
                            ->required()
                            ->default(TaskStatus::ToDo),
                        Select::make('priority')
                            ->options(TaskPriority::class)
                            ->required()
                            ->default(TaskPriority::Medium),
                        Select::make('assigned_to')
                            ->label('Assignee')
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->preload(),
                        RichEditor::make('description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Scheduling & Effort')
                    ->columns(3)
                    ->components([
                        DatePicker::make('start_date'),
                        DatePicker::make('due_date'),
                        DateTimePicker::make('completed_at'),
                        TextInput::make('estimated_effort')
                            ->label('Estimated effort (hrs)')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('actual_effort')
                            ->label('Actual effort (hrs)')
                            ->numeric()
                            ->minValue(0),
                    ]),
                Section::make('Labels')
                    ->components([
                        Select::make('labels')
                            ->relationship('labels', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('name')->required(),
                                ColorPicker::make('color')->default('#6b7280'),
                            ]),
                    ]),
                Section::make('Attachments')
                    ->components([
                        SpatieMediaLibraryFileUpload::make('attachments')
                            ->collection('attachments')
                            ->multiple()
                            ->acceptedFileTypes([
                                'image/*',
                                'application/pdf',
                                'application/zip',
                                'application/x-zip-compressed',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->downloadable()
                            ->openable()
                            ->reorderable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
