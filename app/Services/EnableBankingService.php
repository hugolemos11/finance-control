<?php

namespace App\Services;

use App\Models\NordigenConnection;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EnableBankingService
{
    protected ?NordigenConnection $connection = null;

    public function __construct()
    {
    }

    public function setConnection(NordigenConnection $connection): self
    {
        $this->connection = $connection;
        return $this;
    }

    /**
     * Helper to base64Url encode.
     */
    protected function base64UrlEncode(string $data): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    /**
     * Normalize and format private key to valid PEM with 64-char lines.
     */
    protected function formatPemKey(string $key): string
    {
        $key = trim($key);
        
        if (str_contains($key, "\n") && str_contains($key, '-----BEGIN')) {
            return $key;
        }

        $cleanKey = str_replace([
            '-----BEGIN PRIVATE KEY-----',
            '-----END PRIVATE KEY-----',
            '-----BEGIN RSA PRIVATE KEY-----',
            '-----END RSA PRIVATE KEY-----',
            "\r", "\n", ' ', "\t"
        ], '', $key);

        $chunks = str_split($cleanKey, 64);
        return "-----BEGIN PRIVATE KEY-----\n" . implode("\n", $chunks) . "\n-----END PRIVATE KEY-----";
    }

    /**
     * Generate a short-lived JWT token signed with the application's private key.
     */
    public function generateJwt(): string
    {
        $appId = config('services.enablebanking.application_id');
        $keyPath = config('services.enablebanking.key_path');
        $privateKeyBase64 = env('ENABLEBANKING_PRIVATE_KEY_BASE64');

        if (!$appId) {
            throw new \Exception('Enable Banking Application ID (ENABLEBANKING_APPLICATION_ID) is not configured.');
        }

        if ($privateKeyBase64) {
            $trimmed = trim($privateKeyBase64);
            if (str_starts_with($trimmed, '-----BEGIN')) {
                $privateKeyPem = $this->formatPemKey($trimmed);
            } else {
                $decoded = base64_decode($trimmed);
                if ($decoded && str_contains($decoded, '-----BEGIN')) {
                    $privateKeyPem = $this->formatPemKey($decoded);
                } else {
                    $privateKeyPem = $decoded;
                }
            }
        } elseif ($keyPath && file_exists($keyPath)) {
            $privateKeyPem = $this->formatPemKey(file_get_contents($keyPath));
        } else {
            $expectedPath = $keyPath ?? storage_path('app/enablebanking-private-key.pem');
            throw new \Exception("Enable Banking private key not found. Please set ENABLEBANKING_PRIVATE_KEY_BASE64 in .env or place the private key PEM file at: {$expectedPath}");
        }

        $header = json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
            'kid' => $appId
        ]);

        $iat = time();
        $exp = $iat + 300; // 5 minutes validity

        $payload = json_encode([
            'iss' => 'enablebanking.com',
            'aud' => 'api.enablebanking.com',
            'iat' => $iat,
            'exp' => $exp
        ]);

        $unsignedToken = $this->base64UrlEncode($header) . '.' . $this->base64UrlEncode($payload);

        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if (!$privateKey) {
            throw new \Exception('Invalid private key format. Ensure it is a valid RSA private key PEM.');
        }

        openssl_sign($unsignedToken, $signature, $privateKey, 'SHA256');

        return $unsignedToken . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * Get dynamic request headers.
     */
    protected function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->generateJwt(),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Fetch supported institutions.
     */
    public function getBanks(string $country = 'PT'): array
    {
        $response = $this->request('GET', "/aspsps?country={$country}");
        return $response->json()['aspsps'] ?? [];
    }

    /**
     * Start bank authorization process and return authorization URL.
     */
    public function startAuthorization(string $bankName, string $country, string $redirectUri, string $state): array
    {
        $body = [
            'access' => [
                'balances' => true,
                'transactions' => true,
                'valid_until' => Carbon::now()->addDays(90)->toIso8601String()
            ],
            'aspsp' => [
                'name' => $bankName,
                'country' => $country
            ],
            'redirect_url' => $redirectUri,
            'state' => $state
        ];

        $response = $this->request('POST', '/auth', [
            'json' => $body
        ]);

        return $response->json();
    }

    /**
     * Exchange callback code for a live session.
     */
    public function exchangeCodeForSession(string $code): array
    {
        $response = $this->request('POST', '/sessions', [
            'json' => ['code' => $code]
        ]);

        return $response->json();
    }

    /**
     * Get bank account details / balances.
     */
    public function getAccountBalances(string $accountUid): array
    {
        $response = $this->request('GET', "/accounts/{$accountUid}/balances");
        $data = $response->json();
        
        return $data['balances'] ?? [];
    }

    /**
     * Get account transactions in date range.
     */
    public function getAccountTransactions(string $accountUid, Carbon $dateFrom, Carbon $dateTo): array
    {
        $fromStr = $dateFrom->format('Y-m-d');
        $toStr = $dateTo->format('Y-m-d');

        $response = $this->request('GET', "/accounts/{$accountUid}/transactions?date_from={$fromStr}&date_to={$toStr}");
        $data = $response->json();

        return $data['transactions'] ?? [];
    }

    /**
     * Custom HTTP client request wrapper with retry logic.
     */
    protected function request(string $method, string $uri, array $options = []): Response
    {
        $baseUrl = config('services.enablebanking.base_url', 'https://api.enablebanking.com');
        $url = rtrim($baseUrl, '/') . $uri;
        $attempts = 0;
        $delay = 1;

        while (true) {
            try {
                $attempts++;
                
                $headers = array_merge($this->getHeaders(), $options['headers'] ?? []);
                $json = $options['json'] ?? [];
                $query = $options['query'] ?? [];

                $req = Http::withHeaders($headers);

                if (!empty($query)) {
                    $req->withQueryParameters($query);
                }

                $response = match (strtoupper($method)) {
                    'POST' => $req->post($url, $json),
                    'PUT' => $req->put($url, $json),
                    'DELETE' => $req->delete($url, $json),
                    default => $req->get($url, $query),
                };

                if ($response->status() === 429 && $attempts < 3) {
                    Log::warning("Enable Banking API rate limited. Retrying in {$delay}s...");
                    sleep($delay);
                    $delay *= 2;
                    continue;
                }

                if (!$response->successful()) {
                    throw new \Exception("Enable Banking API request failed with status {$response->status()}: " . $response->body());
                }

                return $response;

            } catch (\Exception $e) {
                if ($attempts >= 3) {
                    Log::error("Enable Banking API request failed after {$attempts} attempts: " . $e->getMessage());
                    throw $e;
                }
                Log::warning("Request attempt {$attempts} failed: " . $e->getMessage() . ". Retrying in {$delay}s...");
                sleep($delay);
                $delay *= 2;
            }
        }
    }
}
