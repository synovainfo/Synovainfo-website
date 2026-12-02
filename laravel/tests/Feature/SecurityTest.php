<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RichTextSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Regression tests for the December 2026 security audit.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, bool $active = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $active]);
    }

    public function test_security_headers_are_sent(): void
    {
        $r = $this->get('/login');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertFalse($r->headers->has('X-Powered-By'));
    }

    public function test_login_is_rate_limited(): void
    {
        $this->user('SUPER_ADMIN');
        $codes = [];
        for ($i = 0; $i < 7; $i++) {
            $codes[] = $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->status();
        }
        $this->assertContains(429, $codes);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $u = $this->user('EDITOR', false);
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_viewer_cannot_manage_users_or_escalate(): void
    {
        $viewer = $this->user('VIEWER');
        $this->actingAs($viewer)->get('/admin/users')->assertForbidden();
        $this->actingAs($viewer)->post('/admin/users', [
            'name' => 'Evil', 'email' => 'evil@example.com',
            'password' => 'Evil#Pass2026xx', 'password_confirmation' => 'Evil#Pass2026xx',
            'role' => 'SUPER_ADMIN',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'evil@example.com']);
    }

    public function test_editor_cannot_read_personal_data(): void
    {
        $editor = $this->user('EDITOR');
        $this->actingAs($editor)->get('/admin/contacts')->assertForbidden();
        $this->actingAs($editor)->get('/admin/leads')->assertForbidden();
        $this->actingAs($editor)->get('/admin/career-applications')->assertForbidden();
    }

    public function test_viewer_is_read_only(): void
    {
        $viewer = $this->user('VIEWER');
        $this->actingAs($viewer)->get('/admin/pages')->assertOk();
        $this->actingAs($viewer)->post('/admin/tags', ['name' => 'x'])->assertForbidden();
    }

    public function test_super_admin_can_manage_users(): void
    {
        $this->actingAs($this->user('SUPER_ADMIN'))->get('/admin/users')->assertOk();
    }

    public function test_contact_form_is_rate_limited_and_size_capped(): void
    {
        $this->post('/contact', [
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com',
            'subject' => 's', 'message' => str_repeat('A', 6000),
        ])->assertSessionHasErrors('message');

        $codes = [];
        for ($i = 0; $i < 5; $i++) {
            $codes[] = $this->post('/contact', [
                'first_name' => 'A', 'last_name' => 'B', 'email' => "a{$i}@example.com",
                'subject' => 's', 'message' => 'hello there',
            ])->status();
        }
        $this->assertContains(429, $codes);
    }

    public function test_sanitizer_blocks_known_bypasses(): void
    {
        $payloads = [
            '<a href=javascript:alert(1)>x</a>',
            '<a href="jav&#x61;script:alert(1)">x</a>',
            "<a href=\"java\tscript:alert(1)\">x</a>",
            '<div style="background:url(javascript:alert(1))">x</div>',
            '<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>',
            '<img src=x onerror=alert(1)>',
            '<svg onload=alert(1)></svg>',
            '<p>hi<script>alert(1)',
        ];
        foreach ($payloads as $p) {
            $out = (string) RichTextSanitizer::clean($p);
            $this->assertDoesNotMatchRegularExpression('/javascript|onerror|onload|<script|style=|data:text|<svg/i', $out, $p);
        }
        $this->assertSame('<p>Hello <strong>world</strong></p>', RichTextSanitizer::clean('<p>Hello <strong>world</strong></p>'));
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('login');
        parent::tearDown();
    }
}
