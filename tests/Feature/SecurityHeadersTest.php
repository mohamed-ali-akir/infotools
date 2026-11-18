<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** En-têtes de sécurité HTTP posés par App\Http\Middleware\SecurityHeaders. */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_and_api_responses_carry_security_headers(): void
    {
        config(['app.debug' => false]); // comme en production

        foreach ([$this->get('/login'), $this->getJson('/api/v1/me')] as $response) {
            $response->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'same-origin');
            $this->assertStringContainsString("script-src 'self'", $response->headers->get('Content-Security-Policy'));
        }
    }

    public function test_hsts_only_over_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
