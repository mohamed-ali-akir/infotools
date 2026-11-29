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
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_session_cookie_is_https_only_in_production_by_default(): void
    {
        // relit config/session.php comme au démarrage, avec APP_ENV=production et sans SESSION_SECURE_COOKIE
        $saved = [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null];
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'production';
        unset($_SERVER['SESSION_SECURE_COOKIE'], $_ENV['SESSION_SECURE_COOKIE']);

        try {
            $this->assertTrue((require base_path('config/session.php'))['secure']);
        } finally {
            unset($_SERVER['APP_ENV'], $_ENV['APP_ENV']);
            if ($saved[0] !== null) {
                $_SERVER['APP_ENV'] = $saved[0];
            }
            if ($saved[1] !== null) {
                $_ENV['APP_ENV'] = $saved[1];
            }
        }

        $this->assertFalse((require base_path('config/session.php'))['secure']); // APP_ENV=testing
        $this->assertSame('false', $this->envExample('APP_DEBUG'));
    }

    private function envExample(string $key): ?string
    {
        preg_match('/^'.$key.'=(.*)$/m', (string) file_get_contents(base_path('.env.example')), $m);

        return isset($m[1]) ? trim($m[1]) : null;
    }
}
