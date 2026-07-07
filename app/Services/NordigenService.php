<?php

namespace App\Services;

use App\Models\NordigenConnection;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NordigenService
{
    public function __construct(protected ?NordigenConnection $connection = null)
    {
    }

    public function setConnection(NordigenConnection $connection): self
    {
        $this->connection = $connection;
        return $this;
    }

    /**
     * Get a fresh authorization token from GoCardless API.
     */
    public function fetchNewToken(): array
    {
        $secretId = config('nordigen.secret_id');
        $secretKey = config('nordigen.secret_key');

        if (!$secretId || !$secretKey) {
            throw new \Exception('Nordigen API secret ID and key are not configured in environment variables.');
        }

        $response = $this->request('POST', '/api/v2/token/new/', [
            'json' => [
                'secret_id' => $secretId,
                'secret_key' => $secretKey,
            ]
        ]);

        return $response->json();
    }

    /**
     * Refresh the active token.
     */
    public function refreshToken(): void
    {
        if (!$this->connection || !$this->connection->refresh_token) {
            throw new \Exception('No connection or refresh token is available to refresh.');
        }

        $response = $this->request('POST', '/api/v2/token/refresh/', [
            'json' => [
                'refresh' => $this->connection->refresh_token,
            ]
        ]);

        $data = $response->json();

        $this->connection->update([
            'access_token' => $data['access'],
            'token_expires_at' => Carbon::now()->addSeconds($data['access_expires'] - 60),
            // Update refresh token if returned, else keep existing
            'refresh_token' => $data['refresh'] ?? $this->connection->refresh_token,
        ]);
    }

    /**
     * Get active access token, refreshing it if expired.
     */
    protected function getAccessToken(): string
    {
        if (!$this->connection) {
            $tokenData = $this->fetchNewToken();
            return $tokenData['access'];
        }

        if (Carbon::now()->greaterThanOrEqualTo($this->connection->token_expires_at)) {
            Log::info("Nordigen access token expired. Refreshing token for connection ID: {$this->connection->id}");
            try {
                $this->refreshToken();
            } catch (\Exception $e) {
                Log::warning("Token refresh failed, requesting completely new token: " . $e->getMessage());
                $tokenData = $this->fetchNewToken();
                $this->connection->update([
                    'access_token' => $tokenData['access'],
                    'refresh_token' => $tokenData['refresh'],
                    'token_expires_at' => Carbon::now()->addSeconds($tokenData['access_expires'] - 60),
                ]);
            }
        }

        return $this->connection->access_token;
    }

    /**
     * Get dynamic request headers.
     */
    protected function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Accept' => 'application/json',
        ];
    }

    /**
     * Build standard bank connection requisition link.
     */
    public function buildInstitutionLink(string $institutionId, string $redirectUrl): array
    {
        // Reference is a random unique string
        $reference = uniqid('ref_', true);

        $response = $this->request('POST', '/api/v2/requisitions/', [
            'headers' => $this->getHeaders(),
            'json' => [
                'redirect' => $redirectUrl,
                'institution_id' => $institutionId,
                'reference' => $reference,
                'user_language' => 'PT',
            ]
        ]);

        $data = $response->json();

        return [
            'requisition_id' => $data['id'],
            'link' => $data['link'],
            'reference' => $reference,
        ];
    }

    /**
     * Exchange a requisition ID for linked bank account ids.
     */
    public function exchangeRequisition(string $requisitionId): array
    {
        $response = $this->request('GET', "/api/v2/requisitions/{$requisitionId}/", [
            'headers' => $this->getHeaders(),
        ]);

        return $response->json()['accounts'] ?? [];
    }

    /**
     * Get bank account details.
     */
    public function getAccountDetails(string $accountId): array
    {
        $response = $this->request('GET', "/api/v2/accounts/{$accountId}/details/", [
            'headers' => $this->getHeaders(),
        ]);

        return $response->json()['account'] ?? [];
    }

    /**
     * Get bank account balances.
     */
    public function getAccountBalances(string $accountId): array
    {
        $response = $this->request('GET', "/api/v2/accounts/{$accountId}/balances/", [
            'headers' => $this->getHeaders(),
        ]);

        return $response->json()['balances'] ?? [];
    }

    /**
     * Get account transactions in date range.
     */
    public function getAccountTransactions(string $accountId, Carbon $dateFrom, Carbon $dateTo): array
    {
        $fromStr = $dateFrom->format('Y-m-d');
        $toStr = $dateTo->format('Y-m-d');

        $response = $this->request('GET', "/api/v2/accounts/{$accountId}/transactions/?date_from={$fromStr}&date_to={$toStr}", [
            'headers' => $this->getHeaders(),
        ]);

        return $response->json()['transactions'] ?? [];
    }

    /**
     * Custom HTTP client request wrapper that handles 429 rate limits and general failures with exponential backoff.
     */
    protected function request(string $method, string $uri, array $options = []): Response
    {
        $url = config('nordigen.base_url') . $uri;
        $attempts = 0;
        $delay = 1; // start with 1 second

        while (true) {
            try {
                $attempts++;
                
                $headers = $options['headers'] ?? [];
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
                    Log::warning("GoCardless API returned 429 (Rate Limit). Retrying attempt {$attempts} in {$delay}s...");
                    sleep($delay);
                    $delay *= 2;
                    continue;
                }

                if (!$response->successful()) {
                    throw new \Exception("GoCardless API request failed with status {$response->status()}: " . $response->body());
                }

                return $response;

            } catch (\Exception $e) {
                if ($attempts >= 3) {
                    Log::error("GoCardless API request failed after {$attempts} attempts: " . $e->getMessage());
                    throw $e;
                }
                Log::warning("Request attempt {$attempts} failed: " . $e->getMessage() . ". Retrying in {$delay}s...");
                sleep($delay);
                $delay *= 2;
            }
        }
    }
}
