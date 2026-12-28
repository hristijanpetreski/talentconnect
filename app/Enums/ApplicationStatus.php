<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case Reviewed = 'reviewed';
    case Shortlisted = 'shortlisted';
    case Rejected = 'rejected';

    /**
     * The label shown for this status.
     */
    public function label(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Reviewed => __('Reviewed'),
            self::Shortlisted => __('Shortlisted'),
            self::Rejected => __('Rejected'),
        };
    }

    /**
     * The Flux badge color for this status.
     */
    public function color(): string
    {
        return match ($this) {
            self::New => 'sky',
            self::Reviewed => 'amber',
            self::Shortlisted => 'lime',
            self::Rejected => 'red',
        };
    }

    /**
     * The Flux icon for this status.
     */
    public function icon(): string
    {
        return match ($this) {
            self::New => 'sparkles',
            self::Reviewed => 'eye',
            self::Shortlisted => 'star',
            self::Rejected => 'x-circle',
        };
    }
}
