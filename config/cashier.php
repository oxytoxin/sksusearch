<?php

return [
    'opening_date' => env('CASHIER_OPENING_DATE', env('APP_ENV') === 'local' ? '2026-01-01' : null),
    'grants' => [],
];
