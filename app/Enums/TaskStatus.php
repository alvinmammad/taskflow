<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TaskStatus: string implements HasColor, HasIcon, HasLabel
{
    case ToDo = 'to_do';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Blocked = 'blocked';
    case Done = 'done';

    public function getLabel(): string
    {
        return match ($this) {
            self::ToDo => 'To Do',
            self::InProgress => 'In Progress',
            self::Review => 'Review',
            self::Blocked => 'Blocked',
            self::Done => 'Done',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::ToDo => 'gray',
            self::InProgress => 'info',
            self::Review => 'warning',
            self::Blocked => 'danger',
            self::Done => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::ToDo => 'heroicon-o-inbox',
            self::InProgress => 'heroicon-o-arrow-path',
            self::Review => 'heroicon-o-eye',
            self::Blocked => 'heroicon-o-no-symbol',
            self::Done => 'heroicon-o-check-circle',
        };
    }

    public function isCompleted(): bool
    {
        return $this === self::Done;
    }
}
