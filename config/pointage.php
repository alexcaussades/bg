<?php

return [
    // Taux par défaut à confirmer avec l'accord collectif applicable à l'entreprise.
    'overtime_rate_percent' => (int) env('POINTAGE_OVERTIME_RATE_PERCENT', 25),
    'weekly_target_minutes' => 35 * 60,
    'daily_target_minutes' => 7 * 60,
    'timezone' => 'Europe/Paris',
];
