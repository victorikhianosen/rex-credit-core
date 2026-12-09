<?php

namespace Tests\Feature;

use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ApiErrorSanitizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['payload_encryption.enabled' => false]);
    }

    public function test_query_exception_is_logged_but_not_exposed_to_api_clients(): void
    {
        Log::spy();

        Route::middleware('api')->get('/_test/query-exception', function () {
            throw new QueryException(
                'mysql',
                'insert into `face_verifications` (`borrower_id`, `nin`) values (?, ?)',
                [78, '47718641610'],
                new Exception("SQLSTATE[42S22]: Column not found: 1054 Unknown column 'nin' in 'field list'")
            );
        });

        $response = $this->getJson('/_test/query-exception');

        $response->assertStatus(500)
            ->assertJson([
                'status' => 'error',
                'message' => 'Something went wrong. Please try again or contact support.',
                'error_code' => 'DATABASE_ERROR',
            ])
            ->assertJsonStructure(['request_id', 'errors']);

        $body = $response->getContent();
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString('insert into', $body);
        $this->assertStringNotContainsString('face_verifications', $body);
        $this->assertStringNotContainsString('47718641610', $body);

        Log::shouldHaveReceived('error')
            ->with('Unhandled API exception', Mockery::on(function (array $context) {
                return ($context['exception'] ?? null) === QueryException::class
                    && ($context['bindings'][1] ?? null) === '[ID]'
                    && isset($context['request_id']);
            }))
            ->once();
    }

    public function test_manual_500_json_responses_are_sanitized_by_api_middleware(): void
    {
        Route::middleware('api')->get('/_test/raw-500-response', function () {
            return response()->json([
                'status' => 'error',
                'message' => "SQLSTATE[42S22]: insert into `face_verifications` failed",
                'exception' => QueryException::class,
                'trace' => '#0 /var/www/html/vendor/laravel/framework/src/Illuminate/Database',
            ], 500);
        });

        $response = $this->getJson('/_test/raw-500-response');

        $response->assertStatus(500)
            ->assertJson([
                'status' => 'error',
                'message' => 'Something went wrong. Please try again or contact support.',
                'error_code' => 'INTERNAL_ERROR',
                'errors' => [],
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonStructure(['request_id']);

        $body = $response->getContent();
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString('insert into', $body);
        $this->assertStringNotContainsString('/var/www/html', $body);
    }
}
