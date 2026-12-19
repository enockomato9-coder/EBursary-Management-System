<?php

declare(strict_types=1);

use App\Support\Env;

return [
    'name' => 'EBursary Management System',
    'subtitle' => 'National Electronic Bursary Application and Management Platform',
    'environment' => Env::get('APP_ENV', 'local'),
    'debug' => filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'timezone' => Env::get('APP_TIMEZONE', 'Africa/Nairobi'),
];
