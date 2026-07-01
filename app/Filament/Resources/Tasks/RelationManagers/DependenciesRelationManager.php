<?php

namespace App\Filament\Resources\Tasks\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DependenciesRelationManager extends RelationManager
{
    protected static string $relationship = 'dependencies';

    protected static ?string $title = 'Depends on';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('due_date')->date(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(
                        fn ($query) => $query
                            ->where('project_id', $this->getOwnerRecord()->project_id)
                            ->whereKeyNot($this->getOwnerRecord()->id),
                    )
                    ->schema(fn (AttachAction $action) => [
                        $action->getRecordSelect(),
                        Select::make('type')
                            ->options([
                                'finish_to_start' => 'Finish to start',
                                'start_to_start' => 'Start to start',
                            ])
                            ->default('finish_to_start')
                            ->required(),
                    ]),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
