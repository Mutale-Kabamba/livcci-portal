<?php

namespace Tests\Feature;

use App\Models\BusinessDocument;
use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Models\User;
use App\Notifications\VerifyMemberEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MemberEmailVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_member_sees_grayed_out_dashboard_and_cannot_open_portal_resources(): void
    {
        $member = User::factory()->unverified()->create([
            'is_admin' => false,
            'email' => 'newmember@example.com',
        ]);

        // Dashboard loads with the verification banner and grayed-out gate styles
        $this->actingAs($member)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Confirm your email to unlock the Member Portal')
            ->assertSee('Resend email')
            ->assertSee('newmember@example.com')
            ->assertSee('pointer-events: none !important');

        // Direct navigation to locked resources redirects back to /dashboard
        $this->actingAs($member)
            ->get('/dashboard/my-payments')
            ->assertRedirect(route('filament.member.pages.dashboard'));

        $this->actingAs($member)
            ->get('/dashboard/my-businesses')
            ->assertRedirect(route('filament.member.pages.dashboard'));

        // Profile page remains accessible so member can correct an email typo
        $this->actingAs($member)
            ->get('/dashboard/profile')
            ->assertOk();
    }

    public function test_unverified_member_can_resend_and_verify_to_unlock_portal_and_listing(): void
    {
        Notification::fake();

        $tier = MembershipTier::create([
            'class' => MembershipTier::CLASS_CHAMBER,
            'code' => 'tier-0',
            'name' => 'Tier 0: Associate / Member',
            'annual_fee' => 300,
        ]);

        $member = User::factory()->unverified()->create([
            'is_admin' => false,
            'email' => 'applicant@example.com',
        ]);

        $profile = BusinessProfile::create([
            'user_id' => $member->id,
            'membership_tier_id' => $tier->id,
            'company_name' => 'Victoria Falls Tours',
            'industry_sector' => 'Tourism & Hospitality',
            'contact_email' => 'applicant@example.com',
            'phone' => '+260977111222',
            'address' => 'Livingstone',
            'tpin' => '2004175108',
            'pacra_reg_no' => '120260001234',
            'short_description' => 'Local tour operator.',
            'legal_form' => 'sole_proprietor',
            'status' => 'approved',
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'standing' => BusinessProfile::STANDING_GOOD,
            'is_active' => false,
        ]);

        // Upload all required documents
        foreach (['id_document', 'tpin_certificate', 'zra_tax_clearance', 'pacra_business_name_certificate', 'lcc_levy_receipt', 'certificate_of_incorporation', 'company_profile'] as $docType) {
            BusinessDocument::create([
                'business_profile_id' => $profile->id,
                'document_type' => $docType,
                'original_name' => $docType . '.pdf',
                'path' => 'business-documents/' . $docType . '.pdf',
                'mime_type' => 'application/pdf',
                'size' => 1024,
            ]);
        }

        // Record a verified payment covering registration fee + annual fee
        $profile->payments()->create([
            'amount' => 400,
            'payment_method' => 'bank_deposit',
            'reference' => 'DEP-001',
            'payment_date' => now()->toDateString(),
            'status' => 'verified',
        ]);

        $profile->refresh();

        // Even with all documents and payment approved, unverified email blocks public listing
        $this->assertFalse($profile->isListed());
        $this->assertTrue(
            collect($profile->listingBlockers())->contains(fn (string $b) => str_contains($b, 'Verify your account email address'))
        );

        // Resend verification email sends our branded VerifyMemberEmail notification
        $this->actingAs($member)
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($member, VerifyMemberEmail::class, fn (VerifyMemberEmail $n) => $n->isReminder === false);

        // Admin reminder sends VerifyMemberEmail with isReminder = true
        $member->sendEmailVerificationReminder();
        Notification::assertSentTo($member, VerifyMemberEmail::class, fn (VerifyMemberEmail $n) => $n->isReminder === true);

        // Click the signed verification URL
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $member->id, 'hash' => sha1($member->email)],
        );

        $this->actingAs($member)
            ->get($verifyUrl)
            ->assertRedirect('/dashboard?verified=1');

        $member->refresh();
        $profile->refresh();

        $this->assertTrue($member->hasVerifiedEmail());
        $this->assertSame([], $profile->listingBlockers());
        $this->assertTrue($profile->isListed());
        $this->assertTrue((bool) $profile->is_active);

        // Now portal resources are unlocked
        $this->actingAs($member)
            ->get('/dashboard/my-payments')
            ->assertOk();
    }

    public function test_branded_verification_email_renders_both_initial_and_reminder_variants(): void
    {
        $user = User::factory()->unverified()->make([
            'name' => 'Chanda Mulenga',
            'email' => 'chanda@example.com',
        ]);

        $initialHtml = view('emails.verify-email', [
            'user' => $user,
            'verificationUrl' => 'https://portal.livcci.org/verify-email/1/abc',
            'isReminder' => false,
        ])->render();

        $this->assertStringContainsString('VERIFY EMAIL', $initialHtml);
        $this->assertStringContainsString('Verify Email Address', $initialHtml);
        $this->assertStringContainsString('https://www.oristudiozm.com', $initialHtml);

        $reminderHtml = view('emails.verify-email', [
            'user' => $user,
            'verificationUrl' => 'https://portal.livcci.org/verify-email/1/abc',
            'isReminder' => true,
        ])->render();

        $this->assertStringContainsString('REMINDER', $reminderHtml);
        $this->assertStringContainsString('Please verify your email', $reminderHtml);
    }

    public function test_admins_are_never_blocked_by_member_email_verification_gate(): void
    {
        $admin = User::factory()->unverified()->create([
            'is_admin' => true,
            'role' => 'super_admin',
        ]);

        $this->assertFalse($admin->needsEmailVerification());

        $this->actingAs($admin)
            ->get('/dashboard/my-payments')
            ->assertOk();
    }

    public function test_signed_verification_link_verifies_email_even_when_user_is_logged_out(): void
    {
        $member = User::factory()->unverified()->create([
            'is_admin' => false,
            'email' => 'loggedout@example.com',
        ]);

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $member->id, 'hash' => sha1($member->email)],
        );

        // Click the link without being logged in (e.g. straight from Gmail after /apply)
        $this->get($verifyUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $member->refresh();
        $this->assertTrue($member->hasVerifiedEmail());

        // After signing in, portal resources are immediately unlocked
        $this->actingAs($member)
            ->get('/dashboard/my-payments')
            ->assertOk();
    }
}
