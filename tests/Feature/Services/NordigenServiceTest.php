<?php

namespace Tests\Feature\Services;

use App\Models\NordigenConnection;
use App\Models\User;
use App\Services\NordigenService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NordigenServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected NordigenConnection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        // Configure dummy secrets for config
        config(['nordigen.secret_id' => 'dummy_id']);
        config(['nordigen.secret_key' => 'dummy_key']);

        $this->user = User::factory()->create();
        
        $this->connection = NordigenConnection::create([
            'user_id' => $this->user->id,
            'requisition_id' => 'req_123',
            'institution_id' => 'CGD_CGDIPTPL',
            'institution_name' => 'CGD',
            'status' => 'linked',
            'access_token' => 'access_initial',
            'refresh_token' => 'refresh_initial',
            'token_expires_at' => Carbon::now()->addHours(2),
            'linked_at' => Carbon::now(),
        ]);
    }

    public function test_fetch_new_token_returns_api_response(): void
    {
        Http::fake([
            '*/api/v2/token/new/' => Http::response([
                'access' => 'new_access_token',
                'access_expires' => 86400,
                'refresh' => 'new_refresh_token',
                'refresh_expires' => 2592000
            ], 200)
        ]);

        $service = new NordigenService();
        $res = $service->fetchNewToken();

        $this->assertEquals('new_access_token', $res['access']);
        $this->assertEquals('new_refresh_token', $res['refresh']);
    }

    public function test_refresh_token_updates_connection_tokens(): void
    {
        Http::fake([
            '*/api/v2/token/refresh/' => Http::response([
                'access' => 'refreshed_access',
                'access_expires' => 86400,
                'refresh' => 'refreshed_refresh'
            ], 200)
        ]);

        $service = new NordigenService($this->connection);
        $service->refreshToken();

        $this->connection->refresh();

        $this->assertEquals('refreshed_access', $this->connection->access_token);
        $this->assertEquals('refreshed_refresh', $this->connection->refresh_token);
    }

    public function test_build_institution_link_sends_valid_parameters(): void
    {
        Http::fake([
            '*/api/v2/requisitions/' => Http::response([
                'id' => 'req_built_456',
                'link' => 'https://mockbank.com/auth/req_built_456'
            ], 201)
        ]);

        $service = new NordigenService($this->connection);
        $res = $service->buildInstitutionLink('CGD_CGDIPTPL', 'https://localhost/callback');

        $this->assertEquals('req_built_456', $res['requisition_id']);
        $this->assertEquals('https://mockbank.com/auth/req_built_456', $res['link']);
    }

    public function test_get_account_transactions_fetches_booked_list(): void
    {
        Http::fake([
            '*/api/v2/accounts/acc_999/transactions/*' => Http::response([
                'transactions' => [
                    'booked' => [
                        [
                            'transactionId' => 'tx_gocardless_1',
                            'transactionAmount' => ['amount' => '-15.50', 'currency' => 'EUR'],
                            'valueDate' => '2026-05-23',
                            'remittanceInformationUnstructured' => 'Continente Lisboa',
                        ]
                    ],
                    'pending' => []
                ]
            ], 200)
        ]);

        $service = new NordigenService($this->connection);
        $res = $service->getAccountTransactions('acc_999', Carbon::now()->subDays(10), Carbon::now());

        $this->assertCount(1, $res['booked']);
        $this->assertEquals('tx_gocardless_1', $res['booked'][0]['transactionId']);
        $this->assertEquals('Continente Lisboa', $res['booked'][0]['remittanceInformationUnstructured']);
    }
}
