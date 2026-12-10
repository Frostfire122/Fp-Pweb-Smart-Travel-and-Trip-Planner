<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

/**
 * Member 1 Module (Issue #1): External Weather API Service
 * Uses Open-Meteo Geocoding & Forecast APIs (no API key required).
 */
class WeatherService
{
    private string $userAgent;
    private ?string $caBundlePath;

    public function __construct()
    {
        $configuredUa = trim((string) Config::get('NOMINATIM_USER_AGENT', ''));
        $this->userAgent = $configuredUa !== ''
            ? $configuredUa
            : 'FpPwebSmartTravelPlanner/1.0 (+https://github.com/Frostfire122/Fp-Pweb-Smart-Travel-and-Trip-Planner)';
        $this->caBundlePath = $this->resolveCaBundle();
    }

    /**
     * Fetch daily weather forecast for a trip's destination city/country and date range.
     */
    public function getForecastForTrip(array $trip): array
    {
        $city = trim((string) ($trip['destination_city'] ?? ''));
        $country = trim((string) ($trip['destination_country'] ?? ''));
        $startDate = (string) ($trip['start_date'] ?? '');
        $endDate = (string) ($trip['end_date'] ?? '');

        $coords = $this->geocodeCity($city, $country);
        if ($coords === null) {
            return [
                'available' => false,
                'location'  => trim($city . ($country !== '' ? ', ' . $country : '')),
                'note'      => 'Could not resolve coordinates for this destination.',
                'daily'     => [],
            ];
        }

        $today = new DateTimeImmutable('today');
        $maxForecastDate = $today->add(new DateInterval('P15D'));
        $tripStart = DateTimeImmutable::createFromFormat('Y-m-d', $startDate) ?: $today;
        $tripEnd = DateTimeImmutable::createFromFormat('Y-m-d', $endDate) ?: $today->add(new DateInterval('P6D'));

        $overlapsWindow = ($tripEnd >= $today) && ($tripStart <= $maxForecastDate);
        $note = null;

        if ($overlapsWindow) {
            $queryStart = $tripStart > $today ? $tripStart : $today;
            $queryEnd = $tripEnd < $maxForecastDate ? $tripEnd : $maxForecastDate;
            if ($tripStart < $today || $tripEnd > $maxForecastDate) {
                $note = 'Showing forecast for the dates within the 16-day forecast window.';
            }
        } else {
            $queryStart = $today;
            $queryEnd = $today->add(new DateInterval('P6D'));
            $note = 'Trip dates are outside the 16-day forecast window; showing current 7-day outlook.';
        }

        $url = sprintf(
            'https://api.open-meteo.com/v1/forecast?latitude=%s&longitude=%s&daily=weathercode,temperature_2m_max,temperature_2m_min,precipitation_probability_max&timezone=auto&start_date=%s&end_date=%s',
            rawurlencode((string) $coords['latitude']),
            rawurlencode((string) $coords['longitude']),
            rawurlencode($queryStart->format('Y-m-d')),
            rawurlencode($queryEnd->format('Y-m-d'))
        );

        $data = $this->httpGetJson($url);
        if (!is_array($data) || empty($data['daily']['time'])) {
            return [
                'available' => false,
                'location'  => $coords['label'],
                'note'      => 'Weather service is temporarily unavailable.',
                'daily'     => [],
            ];
        }

        $daily = [];
        $times = $data['daily']['time'] ?? [];
        $codes = $data['daily']['weathercode'] ?? [];
        $tMax = $data['daily']['temperature_2m_max'] ?? [];
        $tMin = $data['daily']['temperature_2m_min'] ?? [];
        $precip = $data['daily']['precipitation_probability_max'] ?? [];

        foreach ($times as $idx => $dateStr) {
            $code = isset($codes[$idx]) ? (int) $codes[$idx] : 0;
            $meta = self::describeWeatherCode($code);
            $daily[] = [
                'date'          => (string) $dateStr,
                'weather_code'  => $code,
                'condition'     => $meta['label'],
                'icon'          => $meta['icon'],
                'temp_max_c'    => isset($tMax[$idx]) ? round((float) $tMax[$idx], 1) : null,
                'temp_min_c'    => isset($tMin[$idx]) ? round((float) $tMin[$idx], 1) : null,
                'precip_chance' => isset($precip[$idx]) ? (int) $precip[$idx] : null,
            ];
        }

        return [
            'available' => true,
            'location'  => $coords['label'],
            'latitude'  => $coords['latitude'],
            'longitude' => $coords['longitude'],
            'note'      => $note,
            'daily'     => $daily,
        ];
    }

    /**
     * Resolve city/country to latitude/longitude using Open-Meteo Geocoding API.
     */
    private function geocodeCity(string $city, string $country): ?array
    {
        if ($city === '') {
            return null;
        }

        $url = 'https://geocoding-api.open-meteo.com/v1/search?name='
            . rawurlencode($city) . '&count=5&language=en&format=json';
        $data = $this->httpGetJson($url);

        if (!is_array($data) || empty($data['results'])) {
            return null;
        }

        $chosen = $data['results'][0];
        if ($country !== '') {
            $needle = mb_strtolower($country, 'UTF-8');
            foreach ($data['results'] as $candidate) {
                $candCountry = mb_strtolower((string) ($candidate['country'] ?? ''), 'UTF-8');
                if ($candCountry !== '' && (str_contains($candCountry, $needle) || str_contains($needle, $candCountry))) {
                    $chosen = $candidate;
                    break;
                }
            }
        }

        if (!isset($chosen['latitude'], $chosen['longitude'])) {
            return null;
        }

        $labelParts = array_filter([
            $chosen['name'] ?? $city,
            $chosen['country'] ?? $country,
        ]);

        return [
            'latitude'  => (float) $chosen['latitude'],
            'longitude' => (float) $chosen['longitude'],
            'label'     => implode(', ', $labelParts),
        ];
    }

    /**
     * Map WMO weather codes to readable condition labels and emoji/icons.
     *
     * @return array{label: string, icon: string}
     */
    private static function describeWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0                  => ['label' => 'Clear sky', 'icon' => '☀️'],
            in_array($code, [1, 2], true) => ['label' => 'Partly cloudy', 'icon' => '⛅'],
            $code === 3                  => ['label' => 'Overcast', 'icon' => '☁️'],
            in_array($code, [45, 48], true) => ['label' => 'Foggy', 'icon' => '🌫️'],
            $code >= 51 && $code <= 57   => ['label' => 'Drizzle', 'icon' => '🌦️'],
            $code >= 61 && $code <= 67   => ['label' => 'Rain', 'icon' => '🌧️'],
            $code >= 71 && $code <= 77   => ['label' => 'Snow', 'icon' => '❄️'],
            $code >= 80 && $code <= 82   => ['label' => 'Rain showers', 'icon' => '🌦️'],
            $code >= 85 && $code <= 86   => ['label' => 'Snow showers', 'icon' => '🌨️'],
            $code >= 95                  => ['label' => 'Thunderstorm', 'icon' => '⛈️'],
            default                      => ['label' => 'Fair', 'icon' => '🌤️'],
        };
    }

    /**
     * Locate CA certificate bundle on Windows/XAMPP installations.
     */
    private function resolveCaBundle(): ?string
    {
        $phpRoot = defined('PHP_BINARY') && PHP_BINARY !== '' ? dirname(PHP_BINARY, 2) : '';
        $candidates = array_filter([
            ini_get('curl.cainfo') ?: null,
            ini_get('openssl.cafile') ?: null,
            $phpRoot ? ($phpRoot . DIRECTORY_SEPARATOR . 'apache' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt') : null,
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'D:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    /**
     * Outbound HTTPS GET helper with XAMPP CA bundle auto-detection & stream fallback.
     */
    private function httpGetJson(string $url): ?array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT      => $this->userAgent,
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ];

            if ($this->caBundlePath !== null) {
                $options[CURLOPT_CAINFO] = $this->caBundlePath;
            }

            curl_setopt_array($ch, $options);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($body === false) {
                error_log('[WeatherService cURL] ' . curl_error($ch) . ' for ' . $url);
            }
            curl_close($ch);

            if (is_string($body) && $status >= 200 && $status < 300) {
                $decoded = json_decode($body, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        $sslOptions = ['verify_peer' => true, 'verify_peer_name' => true];
        if ($this->caBundlePath !== null) {
            $sslOptions['cafile'] = $this->caBundlePath;
        }

        $context = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'timeout'       => 8,
                'ignore_errors' => false,
                'header'        => "User-Agent: {$this->userAgent}\r\nAccept: application/json\r\n",
            ],
            'ssl' => $sslOptions,
        ]);

        $body = @file_get_contents($url, false, $context);
        if (!is_string($body)) {
            return null;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }
}
