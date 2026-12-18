<?php

return [
    'campus' => 'BINUS University Alam Sutera',

    // Languages offered by the EN / ID switch in the header (code => name shown to visitors).
    'locales' => [
        'en' => 'English',
        'id' => 'Bahasa Indonesia',
    ],

    // Seed the demo Students, Admin and Items outside local/testing (e.g. a hosted class demo).
    'demo_data' => (bool) env('OFFCUT_DEMO_DATA', false),
    'demo_password' => env('OFFCUT_DEMO_PASSWORD', 'OffcutDemo2026!'),
];
