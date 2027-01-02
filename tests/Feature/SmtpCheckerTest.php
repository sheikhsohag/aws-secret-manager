<?php

namespace Tests\Feature;

use App\Services\SmtpTester;
use Tests\TestCase;

class SmtpCheckerTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'host' => '127.0.0.1',
            'port' => 1,
            'encryption' => 'none',
            'username' => 'demo',
            'password' => 's3cret!',
            'timeout' => 3,
            'verify_peer' => '1',
            'mode' => 'connect',
        ], $overrides);
    }

    public function test_page_renders(): void
    {
        $this->get('/smtp')->assertOk()->assertSee('SMTP credential checker');
    }

    public function test_send_mode_requires_from_and_to(): void
    {
        $this->post('/smtp', $this->payload(['mode' => 'send']))
            ->assertSessionHasErrors(['from_address', 'to_address']);
    }

    public function test_unreachable_server_reports_failure_without_flashing_password(): void
    {
        $response = $this->post('/smtp', $this->payload());

        $response->assertRedirect('/smtp');
        $result = session('smtp_result');
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Connection could not be established', $result['message']);
        $this->assertArrayNotHasKey('password', session()->getOldInput());
    }

    public function test_tester_receives_validated_input_and_result_is_shown(): void
    {
        $this->mock(SmtpTester::class)->shouldReceive('run')->once()
            ->withArgs(fn ($input) => $input['host'] === 'smtp.example.com' && $input['verify_peer'] === false)
            ->andReturn(['ok' => true, 'message' => 'Connected and logged in successfully.', 'debug' => '< 235 OK', 'duration_ms' => 12]);

        $this->followingRedirects()
            ->post('/smtp', $this->payload(['host' => 'smtp.example.com', 'verify_peer' => '0']))
            ->assertOk()
            ->assertSee('Connected and logged in successfully.')
            ->assertSee('Success')
            ->assertDontSee('class="log"', false);
    }

    public function test_failure_shows_error_and_log_below_the_form(): void
    {
        $this->mock(SmtpTester::class)->shouldReceive('run')->once()
            ->andReturn(['ok' => false, 'message' => 'Authentication failed', 'debug' => '< 535 bad credentials', 'duration_ms' => 9]);

        $html = $this->followingRedirects()->post('/smtp', $this->payload())
            ->assertOk()
            ->assertSee('Authentication failed')
            ->assertSee('&lt; 535 bad credentials', false)
            ->getContent();

        $this->assertGreaterThan(strpos($html, 'id="smtp-form"'), strpos($html, 'id="result"'));
    }
}
