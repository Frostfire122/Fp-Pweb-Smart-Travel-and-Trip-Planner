<?php

class CurrencyService
{
    public static function convert(float $amount, string $from, string $to): array
    {
        $from = strtoupper(trim($from));
        $to   = strtoupper(trim($to));

        if ($from === $to) {
            return [
                'from' => $from,
                'to' => $to,
                'rate' => 1.0,
                'amount' => round($amount, 2),
                'converted_amount' => round($amount, 2),
            ];
        }

        // Frankfurter API works without an API key; swap to ExchangeRate-API if configured
        $url = sprintf(
            'https://api.frankfurter.app/latest?amount=%s&from=%s&to=%s',
            urlencode((string) $amount),
            urlencode($from),
            urlencode($to)
        );

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 8,
                'header'  => "Accept: application/json\r\n",
            ],
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            throw new RuntimeException('Failed to reach currency exchange service.');
        }

        $data = json_decode($raw, true);
        if (!isset($data['rates'][$to])) {
            throw new RuntimeException('Unsupported currency pair or invalid API response.');
        }

        $converted = (float) $data['rates'][$to];
        $rate = $amount > 0 ? ($converted / $amount) : 0.0;

        return [
            'from' => $from,
            'to' => $to,
            'rate' => round($rate, 6),
            'amount' => round($amount, 2),
            'converted_amount' => round($converted, 2),
        ];
    }
}
