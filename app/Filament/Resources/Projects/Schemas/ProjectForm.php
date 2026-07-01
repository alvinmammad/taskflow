<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Details')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (?string $state, callable $set) => $set('slug', Str::slug($state ?? ''))),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('project_category_id')
                            ->label('Category')
                            ->relationship('category', 'name')
                            ->createOptionForm([
                                TextInput::make('name')->required(),
                                TextInput::make('slug')->required(),
                                ColorPicker::make('color')->default('#6b7280'),
                            ])
                            ->searchable()
                            ->preload(),
                        Select::make('status')
                            ->options(ProjectStatus::class)
                            ->required()
                            ->default(ProjectStatus::Planning),
                        ColorPicker::make('color')
                            ->default('#3b82f6'),
                        Toggle::make('is_archived')
                            ->label('Archived'),
                        RichEditor::make('description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Schedule')
                    ->columns(2)
                    ->components([
                        DatePicker::make('start_date'),
                        DatePicker::make('end_date'),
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
            ]);
    }
}
