<?php

namespace App\Filament\Resources\Tasks\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->components([
                        TextEntry::make('title'),
                        TextEntry::make('project.name')->badge(),
                        TextEntry::make('parent.title')->label('Parent task')->placeholder('—'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('priority')->badge(),
                        TextEntry::make('assignee.name')->placeholder('Unassigned'),
                        TextEntry::make('start_date')->date(),
                        TextEntry::make('due_date')->date(),
                        TextEntry::make('completed_at')->dateTime(),
                        TextEntry::make('estimated_effort')->suffix(' hrs')->placeholder('—'),
                        TextEntry::make('actual_effort')->suffix(' hrs')->placeholder('—'),
                        TextEntry::make('progress')->suffix('%'),
                    ]),
                Section::make('Description')
                    ->components([
                        TextEntry::make('description')->html()->prose()->label(''),
                    ])
                    ->visible(fn ($record) => filled($record->description)),
                Section::make('Labels')
                    ->components([
                        TextEntry::make('labels.name')->badge()->label(''),
                    ])
                    ->visible(fn ($record) => $record->labels->isNotEmpty()),
            ]);
    }
}
