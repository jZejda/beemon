<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * Spouští plánovač přes HTTP, protože cron na sdíleném hostingu (Webglobe) umí volat jen adresy.
 * Tajný klíč je v adrese; bez nastaveného BEEMON_CRON_KEY je endpoint vypnutý.
 */
class CronController extends Controller
{
    public function __invoke(string $key): Response
    {
        $expected = (string) config('beemon.cron_key');

        // 404 místo 403, ať se existence endpointu neprozradí.
        abort_if($expected === '' || ! hash_equals($expected, $key), 404);

        Artisan::call('schedule:run');

        return response(trim(Artisan::output()) ?: 'ok', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
