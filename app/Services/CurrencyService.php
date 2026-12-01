<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * External API #3: currency exchange rates for all countries (open.er-api.com, no API key).
 * Business use: staff and customers can estimate cargo value / cost in another currency
 * (e.g. Rupiah <-> US Dollar). Rates are informational, not financial advice.
 */
class CurrencyService
{
    /**
     * Currencies of all countries in config/countries.php.
     *
     * @return array<string, string> ISO 4217 code => currency name (sorted by code)
     */
    public static function supported(): array
    {
        $names = config('currencies', []);
        $list = [];
        foreach (config('countries') as [, $code, $name]) {
            $list[$code] ??= ($names[$code][0] ?? $name);
        }
        ksort($list);

        return $list;
    }

    /** ISO 3166 country code (lowercase) whose flag represents a currency, e.g. USD => 'us'. */
    public static function flagOf(string $code): string
    {
        return strtolower(config('currencies.'.$code.'.1', substr($code, 0, 2)));
    }

    /** Emoji flag (fallback for browsers that render it) for a currency. */
    public static function flagEmoji(string $code): string
    {
        $iso = strtoupper(self::flagOf($code));
        $out = '';
        foreach (str_split($iso) as $ch) {
            $out .= mb_chr(0x1F1E6 + ord($ch) - 65, 'UTF-8');
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ExternalServiceException when the service is down, times out or returns unusable data
     */
    public function convert(string $from, string $to, float $amount): array
    {
        $from = strtoupper($from);
        $to = strtoupper($to);

        if ($from === $to) {
            return $this->payload($from, $to, $amount, 1.0, null);
        }

        $table = $this->table($from);
        $rate = $table['rates'][$to] ?? null;

        if (! is_numeric($rate) || (float) $rate <= 0) {
            throw new ExternalServiceException('Layanan kurs tidak mengembalikan kurs untuk pasangan mata uang ini.');
        }

        return $this->payload($from, $to, $amount, (float) $rate, $table['date']);
    }

    /**
     * All rates for one base currency: 1 BASE = rate OTHER.
     *
     * @return array{base: string, date: string|null, rates: array<string, float>}
     *
     * @throws ExternalServiceException
     */
    public function table(string $base): array
    {
        $base = strtoupper($base);
        $key = "fx-table:{$base}";

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $cfg = config('services.currency');

        try {
            $response = Http::baseUrl($cfg['base_url'])
                ->acceptJson()
                ->timeout($cfg['timeout'])
                ->retry(1, 200)
                ->get('/v6/latest/'.$base)
                ->throw();
        } catch (ConnectionException) {
            throw new ExternalServiceException('Layanan kurs tidak merespons atau tidak dapat dijangkau.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Layanan kurs mengembalikan galat (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Layanan kurs gagal secara tak terduga.');
        }

        $rates = $response->json('rates');
        if ($response->json('result') !== 'success' || ! is_array($rates) || $rates === []) {
            throw new ExternalServiceException('Layanan kurs tidak mengembalikan data yang bisa dipakai.');
        }

        $table = [
            'base' => $base,
            'date' => $response->json('time_last_update_utc'),
            'rates' => array_map('floatval', $rates),
        ];
        Cache::put($key, $table, now()->addMinutes((int) $cfg['cache_minutes']));

        return $table;
    }

    /** @return array<string, mixed> */
    private function payload(string $from, string $to, float $amount, float $rate, ?string $date): array
    {
        return [
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
            'rate' => $rate,                       // 1 FROM = rate TO
            'inverse_rate' => 1 / $rate,           // 1 TO = inverse_rate FROM
            'result' => round($amount * $rate, 4),
            'rate_date' => $date,
            'source' => 'ExchangeRate-API (open.er-api.com)',
        ];
    }
}
