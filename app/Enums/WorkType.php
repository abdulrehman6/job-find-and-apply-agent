<?php

declare(strict_types=1);

namespace App\Enums;

enum WorkType: string
{
    case Remote = 'remote';
    case Hybrid = 'hybrid';
    case Onsite = 'onsite';
    case Unknown = 'unknown';
}
