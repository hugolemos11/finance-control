<?php

namespace Tests\Feature\Services;

use App\Services\EnableBankingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EnableBankingServiceTest extends TestCase
{
    protected string $privateKeyPem;

    protected function setUp(): void
    {
        parent::setUp();

        // Generate a temporary 1024-bit RSA private key for testing JWT signing
        $res = openssl_pkey_new([
            "private_key_bits" => 1024,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($res, $privateKey);
        $this->privateKeyPem = $privateKey;

        config(['services.enablebanking.application_id' => 'test-app-id']);
        config(['services.enablebanking.base_url' => 'https://api.enablebanking.com']);
        // Use environment variable fallback for test
        putenv('ENABLEBANKING_PRIVATE_KEY_BASE64=' . base64_encode($this->privateKeyPem));
    }

    protected function tearDown(): void
    {
        putenv('ENABLEBANKING_PRIVATE_KEY_BASE64');
        parent::tearDown();
    }

    public function test_generate_jwt_returns_valid_rs256_jwt(): void
    {
        $service = new EnableBankingService();
        $jwt = $service->generateJwt();

        $parts = explode('.', $jwt);
        $this->assertCount(3, $parts);

        $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[0])), true);
        $this->assertEquals('RS256', $header['alg']);
        $this->assertEquals('JWT', $header['typ']);
        $this->assertEquals('test-app-id', $header['kid']);

        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
        $this->assertEquals('enablebanking.com', $payload['iss']);
        $this->assertEquals('api.enablebanking.com', $payload['aud']);
        $this->assertGreaterThan(time() - 10, $payload['iat']);
    }

    public function test_get_banks_sends_http_request(): void
    {
        Http::fake([
            '*/aspsps?country=PT' => Http::response([
                'aspsps' => [
                    ['name' => 'CGD', 'country' => 'PT']
                ]
            ], 200)
        ]);

        $service = new EnableBankingService();
        $banks = $service->getBanks('PT');

        $this->assertCount(1, $banks);
        $this->assertEquals('CGD', $banks[0]['name']);
    }

    public function test_start_authorization_sends_correct_payload(): void
    {
        Http::fake([
            '*/auth' => Http::response([
                'url' => 'https://auth.enablebanking.com/start?session_id=123'
            ], 200)
        ]);

        $service = new EnableBankingService();
        $res = $service->startAuthorization('cgd_pt', 'PT', 'https://localhost/callback', 'state_abc');

        $this->assertEquals('https://auth.enablebanking.com/start?session_id=123', $res['url']);
    }
}
