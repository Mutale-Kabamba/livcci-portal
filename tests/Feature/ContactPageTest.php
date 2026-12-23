<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryConfirmationMail;
use App\Mail\ContactInquiryMail;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mwila Banda',
            'email' => 'mwila@example.com',
            'phone' => '+260 977 000000',
            'subject' => 'membership',
            'message' => 'I would like to know how to join the Chamber.',
        ], $overrides);
    }

    public function test_contact_page_shows_details_and_topics(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Contact')
                ->where('contact.email', 'livcci2019@gmail.com')
                ->has('contact.phones', 2)
                ->has('contact.map_query')
                ->has('subjects.membership'));
    }

    public function test_an_inquiry_is_saved_and_emailed_to_the_chamber(): void
    {
        Mail::fake();

        $this->from('/contact')->post('/contact', $this->valid())
            ->assertRedirect('/contact')
            ->assertSessionHas('success');

        $inquiry = ContactMessage::sole();
        $this->assertSame('mwila@example.com', $inquiry->email);
        $this->assertNull($inquiry->read_at);

        Mail::assertSent(ContactInquiryMail::class, fn (ContactInquiryMail $mail) => $mail->hasTo('livcci2019@gmail.com')
            && $mail->hasReplyTo('mwila@example.com'));

        Mail::assertSent(ContactInquiryConfirmationMail::class, fn (ContactInquiryConfirmationMail $mail) => $mail->hasTo('mwila@example.com'));
    }

    public function test_invalid_inquiries_are_rejected(): void
    {
        Mail::fake();

        $this->from('/contact')->post('/contact', $this->valid(['email' => 'nope', 'message' => 'short', 'subject' => 'spam']))
            ->assertSessionHasErrors(['email', 'message', 'subject']);

        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_bots_filling_the_hidden_field_are_ignored(): void
    {
        Mail::fake();

        $this->from('/contact')->post('/contact', $this->valid(['website' => 'http://spam.example']))
            ->assertRedirect('/contact');

        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_admins_can_open_the_contact_inbox(): void
    {
        ContactMessage::create($this->valid());
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);

        $this->actingAs($admin)->get('/admin/contact-messages')->assertOk()->assertSee('Mwila Banda');
    }
}
