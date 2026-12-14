<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        foreach (['/', '/diensten', '/over-ons', '/werken-bij', '/contact', '/privacy'] as $url) {
            $this->get($url)->assertOk()->assertSee('SecuZorg');
        }
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);

        $response->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_portal_pages_are_never_cached(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/portaal');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_contact_form_stores_message(): void
    {
        $this->get('/contact');
        $this->travel(5)->seconds();

        $this->post('/contact', [
            'name' => 'Ingrid',
            'email' => 'ingrid@voorbeeld.nl',
            'subject' => 'advies',
            'message' => '<script>alert(1)</script> Graag een gesprek.',
            'privacy' => 1,
        ])->assertRedirect('/contact')->assertSessionHas('status', 'contact-sent');

        $this->assertSame(1, ContactMessage::count());

        // Opgeslagen als tekst, bij tonen ge-escaped (geen XSS).
        $this->actingAs(User::factory()->manager()->create())
            ->get(route('manager.messages.show', ContactMessage::sole()))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_honeypot_and_too_fast_submissions_are_silently_dropped(): void
    {
        $this->get('/contact');
        $this->travel(5)->seconds();
        $this->post('/contact', ['name' => 'Bot', 'email' => 'bot@spam.nl', 'subject' => 'overig', 'message' => 'Koop nu goedkope dingen', 'privacy' => 1, 'website' => 'http://spam'])
            ->assertSessionHas('status', 'contact-sent');

        $this->get('/contact');
        $this->post('/contact', ['name' => 'Snelle bot', 'email' => 'bot@spam.nl', 'subject' => 'overig', 'message' => 'Te snel verstuurd bericht', 'privacy' => 1]);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_form_is_rate_limited(): void
    {
        foreach (range(1, 3) as $i) {
            $last = $this->post('/contact', ['name' => 'x']);
        }

        $last->assertStatus(429);
    }

    public function test_contact_form_validates_input(): void
    {
        $this->post('/contact', ['name' => '', 'email' => 'geen-mail', 'subject' => 'hack', 'message' => 'kort'])
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message', 'privacy']);
    }
}
