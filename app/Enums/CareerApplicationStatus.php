<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CareerApplicationStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Reviewed = 'reviewed';
    case Shortlisted = 'shortlisted';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::Reviewed => 'Examinée',
            self::Shortlisted => 'Présélectionnée',
            self::Rejected => 'Refusée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Reviewed => 'warning',
            self::Shortlisted => 'success',
            self::Rejected => 'danger',
        };
    }
}
