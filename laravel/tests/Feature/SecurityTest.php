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

    public function test_demoted_user_loses_super_admin_privileges(): void
    {
        $superAdmin = $this->user('SUPER_ADMIN');
        $target = $this->user('SUPER_ADMIN');
        \App\Models\Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        \App\Models\Role::create(['name' => 'Viewer', 'guard_name' => 'web']);
        $target->assignRole('Super Admin');

        $this->actingAs($superAdmin)->put("/admin/users/{$target->id}", [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'VIEWER',
            'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $target->refresh();
        $this->assertSame(\App\Enums\UserRole::VIEWER, $target->effectiveRole());
        $this->actingAs($target)->get('/admin/users')->assertForbidden();
    }

    public function test_viewer_cannot_open_create_or_edit_forms(): void
    {
        $viewer = $this->user('VIEWER');
        $this->actingAs($viewer)->get('/admin/pages/create')->assertForbidden();
    }

    public function test_unpublished_content_is_not_exposed_publicly(): void
    {
        $author = $this->user('EDITOR');
        $category = \App\Models\BlogCategory::create([
            'name' => 'Engineering',
            'slug' => 'engineering',
        ]);

        \App\Models\BlogPost::create([
            'title' => 'Draft Secret',
            'slug' => 'draft-secret',
            'content' => '<p>Draft</p>',
            'status' => 'DRAFT',
            'category_id' => $category->id,
            'author_id' => $author->id,
        ]);
        \App\Models\Page::create([
            'title' => 'Draft Page',
            'slug' => 'draft-page',
            'status' => \App\Enums\PageStatus::DRAFT,
            'author_id' => $author->id,
        ]);
        \App\Models\Career::create([
            'title' => 'Closed Role',
            'slug' => 'closed-role',
            'department' => 'Engineering',
            'location' => 'Pune',
            'type' => \App\Enums\CareerType::FULL_TIME->value,
            'description' => '<p>Closed</p>',
            'status' => false,
        ]);

        $this->get('/blog/draft-secret')->assertNotFound();
        $this->get('/draft-page')->assertNotFound();
        $this->get('/careers/closed-role')->assertNotFound();
    }

    public function test_newsletter_subscription_works_and_respects_honeypot(): void
    {
        $this->post('/newsletter/subscribe', [
            'newsletter_email' => 'bot@example.com',
            \App\Support\FormGuard::HONEYPOT => 'spam-site.example',
        ])->assertRedirect();
        $this->assertDatabaseMissing('subscribers', ['email' => 'bot@example.com']);

        $this->post('/newsletter/subscribe', [
            'newsletter_email' => 'Reader@Example.com',
        ])->assertRedirect();
        $this->assertDatabaseHas('subscribers', [
            'email' => 'reader@example.com',
            'status' => 'subscribed',
        ]);
    }

    public function test_admin_actions_write_audit_logs(): void
    {
        $editor = $this->user('EDITOR');

        $this->actingAs($editor)->post('/admin/tags', [
            'name' => 'Cloud',
            'slug' => 'cloud',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $editor->id,
            'action' => 'CREATE',
            'resource' => 'Tag',
        ]);
    }

    public function test_media_search_with_mime_filter_respects_operator_precedence(): void
    {
        $editor = $this->user('EDITOR');

        \App\Models\Media::create([
            'name' => 'report-doc',
            'file_name' => 'report-doc.pdf',
            'mime_type' => 'application/pdf',
            'disk' => 'public',
            'path' => 'media/report-doc.pdf',
            'url' => '/storage/media/report-doc.pdf',
            'size' => 1024,
            'uploaded_by_id' => $editor->id,
        ]);

        $response = $this->actingAs($editor)->get('/admin/media?search=report&mime=image');
        $response->assertOk();
        $response->assertDontSee('report-doc.pdf');
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('login');
        parent::tearDown();
    }
}
