<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Reads the Brevo account's plan and sending stats for the Settings screen. */
class Brevo
{
    private const API = 'https://api.brevo.com/v3';

    /**
     * @return array{ok: bool, error?: string, company?: string, email?: string, plans?: list<array{type: string, credits: int|null, creditsType: string|null, endDate?: string|null}>, sent_today?: int|null, sent_month?: int|null}
     */
    public function account(?string $apiKey, bool $fresh = false): array
    {
        if (blank($apiKey)) {
            return ['ok' => false, 'error' => 'No API key saved yet.'];
        }
        if ($fresh) {
            Cache::forget($this->cacheKey($apiKey));
        }

        return Cache::remember($this->cacheKey($apiKey), now()->addMinutes(5), function () use ($apiKey) {
            try {
                $http = Http::withHeaders(['api-key' => $apiKey, 'accept' => 'application/json'])->timeout(10);
                $account = $http->get(self::API.'/account');
                if (! $account->successful()) {
                    return ['ok' => false, 'error' => $account->json('message') ?? 'Brevo answered '.$account->status().'.'];
                }

                $tz = config('app.timezone');
                $stat = fn (string $from) => $http->get(self::API.'/smtp/statistics/aggregatedReport', [
                    'startDate' => $from, 'endDate' => now($tz)->toDateString(),
                ])->json('requests');

                return [
                    'ok' => true,
                    'company' => $account->json('companyName'),
                    'email' => $account->json('email'),
                    'plans' => collect($account->json('plan', []))->map(fn ($p) => [
                        'type' => (string) ($p['type'] ?? 'plan'),
                        'credits' => isset($p['credits']) ? (int) $p['credits'] : null,
                        'creditsType' => $p['creditsType'] ?? null,
                        'endDate' => $p['endDate'] ?? null,
                    ])->all(),
                    'sent_today' => $stat(now($tz)->toDateString()),
                    'sent_month' => $stat(now($tz)->startOfMonth()->toDateString()),
                ];
            } catch (Throwable $e) {
                return ['ok' => false, 'error' => 'Could not reach Brevo: '.$e->getMessage()];
            }
        });
    }

    private function cacheKey(string $apiKey): string
    {
        return 'brevo.account.'.substr(hash('sha256', $apiKey), 0, 16);
    }
}
