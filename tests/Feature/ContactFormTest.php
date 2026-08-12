<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'subject' => 'New project',
            'message' => 'I would like to talk about rebuilding our storefront next quarter.',
            'website' => '',
        ], $overrides);
    }

    public function test_contact_page_renders(): void
    {
        $this->get('/contact')->assertOk();
    }

    public function test_a_valid_message_is_mailed_to_the_owner(): void
    {
        Mail::fake();

        $this->from('/contact')
            ->post('/contact', $this->payload())
            ->assertRedirect('/contact')
            ->assertSessionHas('success');

        Mail::assertSent(ContactMessageMail::class, fn (ContactMessageMail $mail) => $mail->hasTo(config('portfolio.contact.recipient'))
            && $mail->senderEmail === 'rina@example.com');
    }

    public function test_validation_errors_are_returned(): void
    {
        Mail::fake();

        $this->from('/contact')
            ->post('/contact', $this->payload(['email' => 'not-an-email', 'message' => 'too short']))
            ->assertSessionHasErrors(['email', 'message']);

        Mail::assertNothingSent();
    }

    public function test_the_honeypot_blocks_bots(): void
    {
        Mail::fake();

        $this->from('/contact')
            ->post('/contact', $this->payload(['website' => 'https://spam.example']))
            ->assertSessionHasErrors('website');

        Mail::assertNothingSent();
    }

    public function test_link_spam_is_rejected(): void
    {
        Mail::fake();

        $this->from('/contact')
            ->post('/contact', $this->payload([
                'message' => 'http://a.test http://b.test http://c.test http://d.test buy now please',
            ]))
            ->assertSessionHasErrors('message');

        Mail::assertNothingSent();
    }

    public function test_the_form_is_rate_limited(): void
    {
        Mail::fake();
        RateLimiter::clear('contact');

        for ($i = 0; $i < 3; $i++) {
            $this->from('/contact')
                ->post('/contact', $this->payload(['subject' => "Message {$i}"]))
                ->assertRedirect('/contact');
        }

        $this->from('/contact')
            ->post('/contact', $this->payload(['subject' => 'One too many']))
            ->assertStatus(429);
    }
}
