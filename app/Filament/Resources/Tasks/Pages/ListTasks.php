<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\TaskResource;
use App\Models\SavedFilter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ...$this->getFilterPresetActions(),
                $this->getSaveFilterPresetAction(),
            ])
                ->label('Saved Filters')
                ->icon(Heroicon::OutlinedBookmark)
                ->color('gray'),
            CreateAction::make(),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getFilterPresetActions(): array
    {
        return SavedFilter::query()
            ->where('user_id', auth()->id())
            ->where('resource', 'tasks')
            ->orderBy('name')
            ->get()
            ->flatMap(fn (SavedFilter $preset) => [
                Action::make("apply-preset-{$preset->id}")
                    ->label($preset->name)
                    ->icon(Heroicon::OutlinedFunnel)
                    ->action(function () use ($preset): void {
                        $this->tableFilters = $preset->filters;
                        $this->getTableFiltersForm()->fill($preset->filters);
                        $this->handleTableFilterUpdates();
                    }),
                Action::make("delete-preset-{$preset->id}")
                    ->label("Delete \"{$preset->name}\"")
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn () => $preset->delete()),
            ])
            ->all();
    }

    protected function getSaveFilterPresetAction(): Action
    {
        return Action::make('saveFilterPreset')
            ->label('Save current filters as…')
            ->icon(Heroicon::OutlinedBookmarkSquare)
            ->schema([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
            ])
            ->action(function (array $data): void {
                SavedFilter::create([
                    'user_id' => auth()->id(),
                    'resource' => 'tasks',
                    'name' => $data['name'],
                    'filters' => $this->tableFilters ?? [],
                ]);

                Notification::make()
                    ->title('Filter preset saved')
                    ->success()
                    ->send();
            });
    }
}
