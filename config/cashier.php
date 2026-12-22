<?php

return [
    'opening_date' => env('CASHIER_OPENING_DATE', env('APP_ENV') === 'local' ? '2026-01-01' : null),
    'grants' => [],

    'signatories' => [
        'cashier' => ['name' => 'TARHATA K. USMAN', 'title' => 'Administrative Officer V'],
        'accountant' => ['name' => 'EFDEL JOHN P. CANLAS', 'title' => 'Accountant III'],
        'approver' => ['name' => 'REYNALDO H. DALAYAP, JR.', 'title' => 'VP for FARG'],
        'courier' => ['name' => 'MICHELLE M. TOMIAS', 'title' => 'Administrative Aide VI'],
    ],
];
