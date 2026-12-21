<?php

namespace App\Http\Middleware;

use App\Models\Device;
use App\Models\Gateway;
use App\Models\IngestError;
use App\Models\Scopes\TenantScope;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Lottery;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zapíše požadavek z váhy nebo brány, který neprošel celý: chybný klíč, chybná data,
 * neznámý kanál nebo vadná hodnota. Musí stát před ověřením klíče, aby viděl i jeho odmítnutí.
 */
class LogRejectedIngest
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Chyba při zápisu logu nesmí ovlivnit příjem dat.
        rescue(fn () => $this->record($request, $response));

        return $response;
    }

    private function record(Request $request, Response $response): void
    {
        $status = $response->getStatusCode();
        $body = $response instanceof JsonResponse ? (array) $response->getData(true) : [];
        $reason = $this->reason($status, $body);

        if ($reason === null) {
            return;
        }

        $key = (string) $request->header('X-Api-Key', '');
        $device = $request->attributes->get('device');
        $gateway = $request->attributes->get('gateway');

        // Odmítnutý klíč může patřit vypnuté váze nebo bráně.
        if (! $device && ! $gateway && $key !== '') {
            $hash = Device::hashKey($key);
            $device = Device::withoutGlobalScope(TenantScope::class)->where('api_key_hash', $hash)->first();
            $gateway = Gateway::withoutGlobalScope(TenantScope::class)->where('api_key_hash', $hash)->first();

            if ($device || $gateway) {
                $reason = ($device ? 'Váha' : 'Brána').' je vypnutá.';
            }
        }

        $owner = $device instanceof Device ? $device : ($gateway instanceof Gateway ? $gateway : null);

        // Zařízení v chybové smyčce ani zkoušení klíčů nesmí zaplnit databázi.
        $limiterKey = 'ingest-error:'.($owner ? $owner->getTable().$owner->getKey() : $request->ip());

        if (! RateLimiter::attempt($limiterKey, 10, fn () => true)) {
            return;
        }

        IngestError::create([
            'tenant_id' => $owner?->tenant_id,
            'device_id' => $device instanceof Device ? $device->id : null,
            'gateway_id' => $gateway instanceof Gateway ? $gateway->id : null,
            'endpoint' => $request->path(),
            'status' => $status,
            'reason' => mb_substr($reason, 0, 500),
            // Stejná zkratka, jakou aplikace ukazuje u zařízení; celý klíč se neukládá.
            'key_hint' => $key === '' ? null : mb_substr(mb_scrub($key), 0, 8),
            'payload' => mb_substr(mb_scrub($request->getContent()), 0, 2000) ?: null,
            'ip' => $request->ip(),
        ]);

        Lottery::odds(1, 50)
            ->winner(fn () => IngestError::where('created_at', '<', now()->subDays(IngestError::KEEP_DAYS))->delete())
            ->choose();
    }

    /** @param  array<mixed>  $body */
    private function reason(int $status, array $body): ?string
    {
        if ($status === 401) {
            return $body['message'] ?? 'Neplatný API klíč.';
        }

        if ($status === 422) {
            return collect((array) ($body['errors'] ?? []))
                ->map(fn (mixed $messages, int|string $field) => $field.': '.implode(' ', (array) $messages))
                ->implode('; ') ?: 'Chybná data.';
        }

        if ($status >= 300) {
            return null;
        }

        $parts = [];

        if ($unknown = (array) ($body['unknown_channels'] ?? [])) {
            $parts[] = 'Nepřiřazené kanály: '.implode(', ', $unknown);
        }

        if ($rejected = (array) ($body['rejected'] ?? [])) {
            $parts[] = 'Neuložené hodnoty: '.implode(', ', $rejected);
        }

        return $parts === [] ? null : implode('; ', $parts);
    }
}
