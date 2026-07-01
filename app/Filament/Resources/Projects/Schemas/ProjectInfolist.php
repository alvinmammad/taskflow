<?php

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->components([
                        TextEntry::make('name'),
                        TextEntry::make('category.name')->label('Category')->badge(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('progress')->suffix('%'),
                        TextEntry::make('start_date')->date(),
                        TextEntry::make('end_date')->date(),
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
