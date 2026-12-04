<?php

namespace App\Enums;

enum EmploymentType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Internship = 'internship';
    case Contract = 'contract';

    /**
     * The label shown on the public job board.
     */
    public function label(): string
    {
        return match ($this) {
            self::FullTime => __('Full time'),
            self::PartTime => __('Part time'),
            self::Internship => __('Internship'),
            self::Contract => __('Contract'),
        };
    }
}
