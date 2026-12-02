<?php

declare(strict_types=1);

namespace App\Enums;

enum ApplyMethod: string
{
    case Email = 'email';
    case ExternalForm = 'external_form';
}
