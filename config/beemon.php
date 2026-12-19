<?php

return [
    // Tajný klíč pro spouštění plánovače přes HTTP (cron na hostingu): GET /api/cron/{klíč}.
    // Prázdný = endpoint vypnutý. Vygeneruj např. `openssl rand -hex 24`.
    'cron_key' => env('BEEMON_CRON_KEY', ''),

    // Po kolika hodinách bez měření se váha považuje za mlčící a správcům jde upozornění.
    'silent_after_hours' => (int) env('BEEMON_SILENT_AFTER_HOURS', 3),

    // Hlídání prudkého úbytku váhy (rojení, krádež, převrhnutý úl):
    // upozorní, když nejnovější váha klesne pod medián předchozích hodin o víc než tolik kg.
    'weight_drop_kg' => (float) env('BEEMON_WEIGHT_DROP_KG', 1.5),
    'weight_drop_window_hours' => (int) env('BEEMON_WEIGHT_DROP_WINDOW_HOURS', 3),
    // Po upozornění se na stejný úl další hodiny nehlásí znovu.
    'weight_drop_cooldown_hours' => (int) env('BEEMON_WEIGHT_DROP_COOLDOWN_HOURS', 12),
];
