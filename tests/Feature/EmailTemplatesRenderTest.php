<?php

namespace Tests\Feature;

use App\Mail\AssetInsuranceAlertMail;
use App\Mail\BusinessVerificationMail;
use App\Mail\ContactInquiryConfirmationMail;
use App\Mail\ContactInquiryMail;
use App\Mail\EventOrderNoticeMail;
use App\Mail\EventReminderMail;
use App\Mail\EventTicketMail;
use App\Mail\InvoiceIssuedMail;
use App\Mail\MemberDirectoryEligibilityMail;
use App\Mail\MembershipStandingNoticeMail;
use App\Mail\NewsUpdateDigestMail;
use App\Mail\PaymentReceiptMail;
use App\Mail\PaymentRejectedMail;
use App\Mail\RenewalReminderMail;
use App\Mail\WelcomeApprovedMember;
use App\Mail\WelcomeMember;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\ContactMessage;
use App\Models\EventOrder;
use App\Models\EventTicket;
use App\Models\EventTicketType;
use App\Models\Invoice;
use App\Models\MembershipTier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class EmailTemplatesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_config_wires_reply_to_and_from_defaults(): void
    {
        $this->assertSame('livcci2019@gmail.com', config('mail.reply_to.address'));
        $this->assertNotEmpty(config('mail.from.address'));
        $this->assertNotEmpty(config('mail.from.name'));
    }

    public function test_all_member_billing_and_system_mailables_render_with_standard_layout(): void
    {
        Config::set('mail.from.address', 'admin@oristudiozm.com');

        $tier = MembershipTier::create([
            'class' => MembershipTier::CLASS_CHAMBER,
            'code' => 'tier_1_msme',
            'name' => 'Tier 1: Enterprise Basic / MSME',
            'annual_fee' => 700,
        ]);

        $user = User::factory()->create([
            'name' => 'Chanda Mulenga',
            'email' => 'chanda@example.com',
        ]);

        $profile = BusinessProfile::create([
            'user_id' => $user->id,
            'membership_tier_id' => $tier->id,
            'company_name' => 'Zambezi Craft Studio',
            'industry_sector' => 'Trade & Commerce',
            'contact_email' => 'info@zambezicraft.zm',
            'phone' => '+260977111222',
            'address' => 'Plot 12, Mosi-oa-Tunya Road, Livingstone',
            'tpin' => '2004175108',
            'pacra_reg_no' => '120260001234',
            'short_description' => 'Local Livingstone craft and retail studio.',
            'member_number' => 'LIV-2026-001',
            'status' => 'approved',
            'verification_notes' => 'Please upload a clearer ZRA TCC.',
            'reinstatement_deadline' => now()->addMonths(3),
        ]);

        $invoice = Invoice::create([
            'profile_id' => $profile->id,
            'invoice_number' => 'INV-2026-999',
            'amount' => 700,
            'due_date' => now()->addDays(14),
            'status' => 'Unpaid',
        ]);

        $payment = BusinessPayment::create([
            'profile_id' => $profile->id,
            'amount' => 700,
            'payment_method' => 'bank_deposit',
            'reference' => 'DEP-12345',
            'payment_date' => now()->toDateString(),
            'status' => 'rejected',
            'rejection_reason' => 'Deposit slip amount did not match.',
        ]);

        $inquiry = ContactMessage::create([
            'name' => 'Mwansa Banda',
            'email' => 'mwansa@example.com',
            'phone' => '+260977000111',
            'subject' => 'membership',
            'message' => 'Hello, I would like to inquire about corporate membership.',
        ]);

        $asset = (object) [
            'tag' => 'AST-001',
            'name' => 'Chamber Laptop',
            'insurer' => 'ZSIC General',
            'policy_number' => 'POL-4455',
            'insurance_expires_on' => now()->addDays(10),
        ];

        $event = ChamberEvent::create([
            'title' => 'Livingstone Business Forum',
            'slug' => 'livingstone-business-forum',
            'type' => 'Event',
            'description' => 'Annual business networking forum.',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(4),
            'venue' => 'Avani Victoria Falls Resort',
        ]);

        $ticketType = EventTicketType::create([
            'chamber_event_id' => $event->id,
            'name' => 'Member Pass',
            'price' => 250,
            'capacity' => 50,
            'sort_order' => 1,
        ]);

        $order = EventOrder::create([
            'chamber_event_id' => $event->id,
            'reference' => 'EVT-2026-001',
            'buyer_name' => 'Chanda Mulenga',
            'buyer_email' => 'chanda@example.com',
            'total' => 250,
            'status' => EventOrder::STATUS_PAID,
            'expires_at' => now()->addDay(),
        ]);

        $ticket = EventTicket::create([
            'event_order_id' => $order->id,
            'chamber_event_id' => $event->id,
            'event_ticket_type_id' => $ticketType->id,
            'attendee_name' => 'Chanda Mulenga',
            'attendee_email' => 'chanda@example.com',
            'code' => 'LVCC-9988',
            'status' => EventTicket::STATUS_VALID,
        ]);

        $mailables = [
            new WelcomeMember($user, $profile),
            new WelcomeApprovedMember($profile),
            new BusinessVerificationMail($profile, BusinessVerificationMail::APPROVED),
            new BusinessVerificationMail($profile, BusinessVerificationMail::CHANGES),
            new InvoiceIssuedMail($profile, $invoice),
            new PaymentReceiptMail($profile, 700.0, now()->format('d M Y'), 'bank_deposit', 'DEP-12345'),
            new PaymentRejectedMail($profile, $payment),
            new RenewalReminderMail($profile, 14),
            new MemberDirectoryEligibilityMail($profile, 100.0, 700.0, 700.0),
            new MembershipStandingNoticeMail($profile, MembershipStandingNoticeMail::SUSPENDED, 700.0),
            new MembershipStandingNoticeMail($profile, MembershipStandingNoticeMail::TERMINATED, 700.0),
            new NewsUpdateDigestMail([
                ['title' => 'AGM Notice', 'type' => 'Announcement', 'event_date' => now()->toDateString(), 'description' => 'Annual General Meeting details.'],
            ]),
            new ContactInquiryMail($inquiry),
            new ContactInquiryConfirmationMail($inquiry),
            new AssetInsuranceAlertMail(new Collection([$asset])),
            new EventOrderNoticeMail($order, 'pay_at_office'),
            new EventOrderNoticeMail($order, 'cancelled'),
            new EventReminderMail($event, 'Chanda Mulenga', $order),
            new EventTicketMail($order, $ticket),
        ];

        foreach ($mailables as $mailable) {
            $envelope = $mailable->envelope();
            $this->assertSame('admin@oristudiozm.com', $envelope->from?->address, get_class($mailable) . ' should use configured mail.from.address');

            $html = $mailable->render();
            $this->assertStringContainsString('LivCCI', $html, get_class($mailable) . ' missing LivCCI brand');
            $this->assertStringContainsString('border-radius:16px', $html, get_class($mailable) . ' missing floating white card');
            $this->assertStringContainsString('livcci2019@gmail.com', $html, get_class($mailable) . ' missing Chamber email');
            $this->assertStringContainsString('+260 977 105068 | +260 977 885959', $html, get_class($mailable) . ' missing pipe-separated phone numbers');
            $this->assertStringContainsString('https://www.oristudiozm.com', $html, get_class($mailable) . ' missing Ori Studio Limited link');
            $this->assertStringNotContainsString('clause 7.7.2', $html, get_class($mailable) . ' should not cite Constitution clauses');
            $this->assertStringNotContainsString('pay online', strtolower($html), get_class($mailable) . ' should not instruct members to pay online yet');
        }

        // Verify all document-bearing Mailables generate & attach PDFs
        $documentMailables = [
            new WelcomeMember($user, $profile),
            new WelcomeApprovedMember($profile),
            new InvoiceIssuedMail($profile, $invoice),
            new PaymentReceiptMail($profile, 700.0, now()->format('d M Y'), 'bank_deposit', 'DEP-12345'),
            new RenewalReminderMail($profile, 14),
            new MembershipStandingNoticeMail($profile, MembershipStandingNoticeMail::SUSPENDED, 700.0),
        ];

        foreach ($documentMailables as $docMail) {
            $attachments = $docMail->attachments();
            $this->assertNotEmpty($attachments, get_class($docMail) . ' should attach a PDF document');
        }

        $testView = view('emails.test-email', [
            'mailer' => 'smtp',
            'host' => 'smtp.gmail.com',
            'port' => '465',
            'fromAddress' => 'thinker.net01@gmail.com',
            'replyToAddress' => 'livcci2019@gmail.com',
            'sentAt' => now()->format('d M Y, H:i T'),
        ])->render();

        $this->assertStringContainsString('Email delivery verified', $testView);
        $this->assertStringContainsString('livcci2019@gmail.com', $testView);
    }
}
