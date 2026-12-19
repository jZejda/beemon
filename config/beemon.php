<?php

return [
    // Po kolika hodinách bez měření se váha považuje za mlčící a správcům jde upozornění.
    'silent_after_hours' => (int) env('BEEMON_SILENT_AFTER_HOURS', 3),
];
