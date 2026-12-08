<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

/**
 * Member 3 Module: External API Integration Service
 * - Place Search Providers:
 *   1. Geoapify Geocoding API (if GEOAPIFY_API_KEY is configured)
 *   2. OpenStreetMap Nominatim API
 *   3. Photon (Komoot OpenStreetMap API) & Open-Meteo Geocoding API fallbacks
 * - Country Enrichment: REST Countries v3.1 API (currency, capital, region, languages, flag)
 */
class PlacesService
{
    private string $geoapifyKey;
    private string $userAgent;
    private ?string $caBundlePath;
    private array $countryCache = [];

    public function __construct()
    {
        $this->geoapifyKey = trim((string) Config::get('GEOAPIFY_API_KEY', ''));
        $configuredUa = trim((string) Config::get('NOMINATIM_USER_AGENT', ''));
        // Avoid placeholder 'example.com' which Nominatim blocks with HTTP 403
        if ($configuredUa === '' || str_contains($configuredUa, 'example.com')) {
            $this->userAgent = 'FpPwebSmartTravelPlanner/1.0 (+https://github.com/Frostfire122/Fp-Pweb-Smart-Travel-and-Trip-Planner)';
        } else {
            $this->userAgent = $configuredUa;
        }
        $this->caBundlePath = $this->resolveCaBundle();
    }

    /**
     * Search places/destinations/airports via external API and enrich with country metadata.
     */
    public function searchPlaces(string $query, int $limit = 6): array
    {
        $limit = max(1, min(10, $limit));
        $places = [];

        if ($this->geoapifyKey !== '') {
            $places = $this->searchViaGeoapify($query, $limit);
        }

        if (empty($places)) {
            $places = $this->searchViaNominatim($query, $limit);
        }

        // Fallback to Photon (OpenStreetMap) if Nominatim rate-limits shared IP
        if (empty($places)) {
            $places = $this->searchViaPhoton($query, $limit);
        }

        // Secondary fallback to Open-Meteo Geocoding API
        if (empty($places)) {
            $places = $this->searchViaOpenMeteo($query, $limit);
        }

        foreach ($places as &$place) {
            $code = $place['country_code'] ?? '';
            if ($code !== '') {
                $countryInfo = $this->getCountryByCode($code);
                if ($countryInfo !== null) {
                    if (empty($place['currency_code'])) {
                        $place['currency_code'] = $countryInfo['currency_code'];
                    }
                    if (empty($place['country_name']) || $place['country_name'] === 'Unknown') {
                        $place['country_name'] = $countryInfo['common_name'] ?: $place['country_name'];
                    }
                    $place['country_info'] = $countryInfo;
                }
            }
        }
        unset($place);

        return $places;
    }

    /**
     * Fetch country profile by ISO 3166-1 alpha-2 code from REST Countries API.
     */
    public function getCountryByCode(string $alpha2Code): ?array
    {
        $code = strtoupper(trim($alpha2Code));
        if (!preg_match('/^[A-Z]{2}$/', $code)) {
            return null;
        }

        if (array_key_exists($code, $this->countryCache)) {
            return $this->countryCache[$code];
        }

        $url = 'https://restcountries.com/v3.1/alpha/' . rawurlencode($code)
            . '?fields=name,cca2,capital,region,subregion,currencies,languages,flags,timezones';

        $data = $this->httpGetJson($url);
        if (!is_array($data) || empty($data)) {
            $this->countryCache[$code] = null;
            return null;
        }

        $entry = isset($data['cca2']) ? $data : ($data[0] ?? null);
        if (!is_array($entry)) {
            $this->countryCache[$code] = null;
            return null;
        }

        $currencies = $entry['currencies'] ?? [];
        $primaryCurrencyCode = is_array($currencies) && !empty($currencies)
            ? (string) array_key_first($currencies)
            : null;
        $primaryCurrencyName = ($primaryCurrencyCode && isset($currencies[$primaryCurrencyCode]['name']))
            ? (string) $currencies[$primaryCurrencyCode]['name']
            : null;

        $parsed = [
            'country_code'  => (string) ($entry['cca2'] ?? $code),
            'common_name'   => (string) ($entry['name']['common'] ?? ''),
            'official_name' => (string) ($entry['name']['official'] ?? ''),
            'capital'       => (string) (($entry['capital'][0] ?? '') ?: 'N/A'),
            'region'        => (string) ($entry['region'] ?? ''),
            'subregion'     => (string) ($entry['subregion'] ?? ''),
            'currency_code' => $primaryCurrencyCode,
            'currency_name' => $primaryCurrencyName,
            'languages'     => is_array($entry['languages'] ?? null) ? array_values($entry['languages']) : [],
            'flag_png'      => (string) ($entry['flags']['png'] ?? ''),
            'timezone'      => (string) (($entry['timezones'][0] ?? '') ?: 'UTC'),
        ];

        $this->countryCache[$code] = $parsed;
        return $parsed;
    }

    private function searchViaNominatim(string $query, int $limit): array
    {
        $params = http_build_query([
            'q'               => $query,
            'format'          => 'jsonv2',
            'addressdetails'  => 1,
            'limit'           => $limit,
            'accept-language' => 'en',
        ]);

        $url = 'https://nominatim.openstreetmap.org/search?' . $params;
        $raw = $this->httpGetJson($url);
        if (!is_array($raw) || empty($raw)) {
            return [];
        }

        $results = [];
        foreach ($raw as $item) {
            if (!is_array($item) || !isset($item['lat'], $item['lon'])) {
                continue;
            }
            $addr = $item['address'] ?? [];
            $city = $addr['city']
                ?? $addr['town']
                ?? $addr['municipality']
                ?? $addr['county']
                ?? $addr['state']
                ?? null;

            $name = (string) ($item['name'] ?? '');
            if ($name === '' && isset($item['display_name'])) {
                $name = trim(explode(',', (string) $item['display_name'])[0]);
            }

            $results[] = [
                'external_place_id' => 'osm-' . ($item['osm_type'] ?? 'node') . '-' . ($item['osm_id'] ?? uniqid()),
                'source'            => 'nominatim',
                'name'              => $name ?: 'Unknown Place',
                'category'          => (string) ($item['category'] ?? $item['type'] ?? 'destination'),
                'country_name'      => (string) ($addr['country'] ?? 'Unknown'),
                'country_code'      => strtoupper((string) ($addr['country_code'] ?? '')),
                'city'              => $city ? (string) $city : null,
                'address'           => (string) ($item['display_name'] ?? ''),
                'latitude'          => round((float) $item['lat'], 7),
                'longitude'         => round((float) $item['lon'], 7),
                'currency_code'     => null,
                'country_info'      => null,
            ];
        }

        return $results;
    }

    private function searchViaPhoton(string $query, int $limit): array
    {
        $params = http_build_query([
            'q'     => $query,
            'limit' => $limit,
            'lang'  => 'en',
        ]);

        $url = 'https://photon.komoot.io/api/?' . $params;
        $raw = $this->httpGetJson($url);
        $features = $raw['features'] ?? [];
        if (!is_array($features) || empty($features)) {
            return [];
        }

        $results = [];
        foreach ($features as $feature) {
            $props = $feature['properties'] ?? [];
            $coords = $feature['geometry']['coordinates'] ?? [];
            if (!is_array($props) || count($coords) < 2) {
                continue;
            }

            $name = (string) ($props['name'] ?? $props['city'] ?? 'Unknown Place');
            $city = $props['city'] ?? $props['county'] ?? $props['state'] ?? null;
            $addressParts = array_filter([
                $props['name'] ?? null,
                $props['street'] ?? null,
                $city,
                $props['country'] ?? null,
            ]);

            $results[] = [
                'external_place_id' => 'photon-' . ($props['osm_type'] ?? 'N') . '-' . ($props['osm_id'] ?? uniqid()),
                'source'            => 'photon-osm',
                'name'              => $name,
                'category'          => (string) ($props['osm_value'] ?? $props['osm_key'] ?? 'destination'),
                'country_name'      => (string) ($props['country'] ?? 'Unknown'),
                'country_code'      => strtoupper((string) ($props['countrycode'] ?? '')),
                'city'              => $city ? (string) $city : null,
                'address'           => implode(', ', array_unique($addressParts)),
                'latitude'          => round((float) $coords[1], 7),
                'longitude'         => round((float) $coords[0], 7),
                'currency_code'     => null,
                'country_info'      => null,
            ];
        }

        return $results;
    }

    private function searchViaOpenMeteo(string $query, int $limit): array
    {
        $params = http_build_query([
            'name'     => $query,
            'count'    => $limit,
            'language' => 'en',
            'format'   => 'json',
        ]);

        $url = 'https://geocoding-api.open-meteo.com/v1/search?' . $params;
        $raw = $this->httpGetJson($url);
        $items = $raw['results'] ?? [];
        if (!is_array($items) || empty($items)) {
            return [];
        }

        $results = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = (string) ($item['name'] ?? 'Unknown Place');
            $admin1 = $item['admin1'] ?? null;
            $country = (string) ($item['country'] ?? 'Unknown');

            $results[] = [
                'external_place_id' => 'openmeteo-' . ($item['id'] ?? uniqid()),
                'source'            => 'open-meteo',
                'name'              => $name,
                'category'          => (string) ($item['feature_code'] ?? 'destination'),
                'country_name'      => $country,
                'country_code'      => strtoupper((string) ($item['country_code'] ?? '')),
                'city'              => $admin1 ? (string) $admin1 : $name,
                'address'           => implode(', ', array_filter([$name, $admin1, $country])),
                'latitude'          => isset($item['latitude']) ? round((float) $item['latitude'], 7) : null,
                'longitude'         => isset($item['longitude']) ? round((float) $item['longitude'], 7) : null,
                'currency_code'     => null,
                'country_info'      => null,
            ];
        }

        return $results;
    }

    private function searchViaGeoapify(string $query, int $limit): array
    {
        $params = http_build_query([
            'text'   => $query,
            'limit'  => $limit,
            'format' => 'json',
            'apiKey' => $this->geoapifyKey,
        ]);

        $url = 'https://api.geoapify.com/v1/geocode/search?' . $params;
        $raw = $this->httpGetJson($url);
        $items = $raw['results'] ?? [];
        if (!is_array($items)) {
            return [];
        }

        $results = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = (string) ($item['name'] ?? $item['city'] ?? $item['address_line1'] ?? 'Unknown Place');
            $results[] = [
                'external_place_id' => 'geoapify-' . ($item['place_id'] ?? uniqid()),
                'source'            => 'geoapify',
                'name'              => $name,
                'category'          => (string) ($item['result_type'] ?? 'destination'),
                'country_name'      => (string) ($item['country'] ?? 'Unknown'),
                'country_code'      => strtoupper((string) ($item['country_code'] ?? '')),
                'city'              => isset($item['city']) ? (string) $item['city'] : null,
                'address'           => (string) ($item['formatted'] ?? ''),
                'latitude'          => isset($item['lat']) ? round((float) $item['lat'], 7) : null,
                'longitude'         => isset($item['lon']) ? round((float) $item['lon'], 7) : null,
                'currency_code'     => null,
                'country_info'      => null,
            ];
        }

        return $results;
    }

    /**
     * Dynamically locates CA certificate bundle on Windows/XAMPP installations.
     */
    private function resolveCaBundle(): ?string
    {
        $phpRoot = defined('PHP_BINARY') && PHP_BINARY !== '' ? dirname(PHP_BINARY, 2) : '';
        $candidates = array_filter([
            ini_get('curl.cainfo') ?: null,
            ini_get('openssl.cafile') ?: null,
            $phpRoot ? ($phpRoot . DIRECTORY_SEPARATOR . 'apache' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt') : null,
            $phpRoot ? ($phpRoot . DIRECTORY_SEPARATOR . 'perl' . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'Mozilla' . DIRECTORY_SEPARATOR . 'CA' . DIRECTORY_SEPARATOR . 'cacert.pem') : null,
            defined('PHP_BINARY') && PHP_BINARY !== '' ? (dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem') : null,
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
                error_log('[PlacesService cURL] ' . curl_error($ch) . ' for ' . $url);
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
