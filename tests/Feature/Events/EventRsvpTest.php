<?php

namespace Tests\Feature\Events;

use App\Mail\EventOrderNoticeMail;
use App\Mail\EventReminderMail;
use App\Mail\EventTicketMail;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventStaff;
use App\Models\EventTicket;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\Events\EventCheckoutService;
use App\Services\Events\EventPaymentService;
use App\Services\Events\EventReminderService;
use App\Services\Events\TicketRenderer;
use App\Services\LencoPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventRsvpTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> reference => Lenco status */
    public array $lencoStatus = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Storage::fake('public');
        Carbon::setTestNow('2027-05-01 08:00');

        $test = $this;
        $this->app->instance(LencoPaymentService::class, new class($test) extends LencoPaymentService
        {
            public function __construct(private $test) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function getPublicKey(): string
            {
                return 'pk_test';
            }

            public function verifyTransaction(string $reference): array
            {
                $status = $this->test->lencoStatus[$reference] ?? 'pending';

                return [
                    'verified' => $status === 'successful',
                    'status' => $status,
                    'amount' => 0.0,
                    'currency' => 'ZMW',
                    'channel' => 'Mobile Money',
                    'payload' => ['status' => true, 'data' => ['status' => $status, 'reference' => $reference]],
                    'message' => $status === 'successful' ? 'ok' : 'Payment has not completed yet.',
                ];
            }
        });
    }

    private function event(array $attrs = [], array $types = [['name' => 'Standard', 'price' => 0]]): ChamberEvent
    {
        $event = ChamberEvent::create(array_merge([
            'title' => 'Tourism Investment Breakfast',
            'type' => 'Networking',
            'kind' => ChamberEvent::KIND_CHAMBER,
            'starts_at' => now()->addDays(10)->setTime(7, 0),
            'ends_at' => now()->addDays(10)->setTime(10, 0),
            'venue' => 'Avani Victoria Falls Resort',
            'description' => 'Breakfast meeting.',
            'audience' => ChamberEvent::AUDIENCE_PUBLIC,
            'rsvp_status' => ChamberEvent::RSVP_OPEN,
        ], $attrs));

        foreach ($types as $i => $t) {
            $event->ticketTypes()->create($t + ['sort' => $i]);
        }

        return $event->fresh('ticketTypes');
    }

    private function member(array $business = []): array
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $profile = BusinessProfile::factory()->approved()->create(array_merge([
            'user_id' => $user->id,
            'is_active' => true,
            'standing' => BusinessProfile::STANDING_GOOD,
        ], $business));

        return [$user, $profile];
    }

    private function lines(ChamberEvent $event, int $seats = 1, int $typeIndex = 0): array
    {
        return [[
            'ticket_type_id' => $event->ticketTypes[$typeIndex]->id,
            'attendees' => collect(range(1, $seats))->map(fn ($i) => ['name' => "Guest {$i}", 'email' => null])->all(),
        ]];
    }

    private function buyer(): array
    {
        return ['name' => 'Mutinta Hamoonga', 'email' => 'mutinta@example.com', 'phone' => '+260971000000'];
    }

    private function checkout(): EventCheckoutService
    {
        return app(EventCheckoutService::class);
    }

    private function payments(): EventPaymentService
    {
        return app(EventPaymentService::class);
    }

    // ── Eligibility ──────────────────────────────────────────────

    public function test_guest_registers_for_a_free_public_event_and_gets_tickets_by_email(): void
    {
        $event = $this->event();

        $this->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(),
            'lines' => [['ticket_type_id' => $event->ticketTypes[0]->id, 'attendees' => [
                ['name' => 'Mutinta Hamoonga'], ['name' => 'Chola Mwale', 'email' => 'chola@example.com'],
            ]]],
        ])->assertRedirect();

        $order = EventOrder::firstOrFail();
        $this->assertSame(EventOrder::STATUS_FREE, $order->status);
        $this->assertSame(2, $order->tickets()->where('status', EventTicket::STATUS_VALID)->count());

        Mail::assertSent(EventTicketMail::class, fn ($m) => $m->hasTo('mutinta@example.com') && $m->ticket === null);
        Mail::assertSent(EventTicketMail::class, fn ($m) => $m->hasTo('chola@example.com') && $m->ticket?->attendee_name === 'Chola Mwale');
    }

    public function test_members_only_event_needs_an_active_member_business(): void
    {
        $event = $this->event(['audience' => ChamberEvent::AUDIENCE_MEMBERS]);

        $this->post(route('events.register', $event->slug), ['buyer' => $this->buyer(), 'lines' => $this->lines($event)])
            ->assertSessionHasErrors('lines.0.ticket_type_id');

        [$user, $inactive] = $this->member(['is_active' => false]);
        $this->actingAs($user)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $inactive->id, 'lines' => $this->lines($event),
        ])->assertSessionHasErrors('lines.0.ticket_type_id');

        [$member, $active] = $this->member();
        $this->actingAs($member)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $active->id, 'lines' => $this->lines($event),
        ])->assertSessionHasNoErrors();

        $this->assertSame($active->id, EventOrder::firstOrFail()->business_profile_id);
    }

    public function test_member_cannot_book_for_someone_elses_business(): void
    {
        $event = $this->event(['audience' => ChamberEvent::AUDIENCE_MEMBERS]);
        [$member] = $this->member();
        [, $other] = $this->member();

        $this->actingAs($member)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $other->id, 'lines' => $this->lines($event),
        ])->assertForbidden();
    }

    public function test_selected_events_check_tier_and_paid_up_standing(): void
    {
        $gold = MembershipTier::create(['class' => MembershipTier::CLASS_CHAMBER, 'code' => 'gold', 'name' => 'Gold', 'annual_fee' => 5000]);
        $bronze = MembershipTier::create(['class' => MembershipTier::CLASS_CHAMBER, 'code' => 'bronze', 'name' => 'Bronze', 'annual_fee' => 1000]);
        $event = $this->event([
            'audience' => ChamberEvent::AUDIENCE_SELECTED,
            'eligible_tier_ids' => [$gold->id],
            'require_good_standing' => true,
        ]);

        [$u1, $wrongTier] = $this->member(['membership_tier_id' => $bronze->id]);
        $this->actingAs($u1)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $wrongTier->id, 'lines' => $this->lines($event),
        ])->assertSessionHasErrors(['lines.0.ticket_type_id' => 'This event is for selected membership tiers only.']);

        [$u2, $arrears] = $this->member(['membership_tier_id' => $gold->id, 'standing' => BusinessProfile::STANDING_VOTING_SUSPENDED]);
        $this->actingAs($u2)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $arrears->id, 'lines' => $this->lines($event),
        ])->assertSessionHasErrors('lines.0.ticket_type_id');

        [$u3, $ok] = $this->member(['membership_tier_id' => $gold->id]);
        $this->actingAs($u3)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $ok->id, 'lines' => $this->lines($event),
        ])->assertSessionHasNoErrors();
    }

    public function test_member_ticket_types_on_public_events_and_per_business_limit(): void
    {
        $event = $this->event(['per_business_limit' => 2], [
            ['name' => 'Member (free)', 'price' => 0, 'audience_restriction' => 'members'],
            ['name' => 'Standard', 'price' => 150],
        ]);
        [$user, $biz] = $this->member();

        // Guests can't take the member ticket.
        $this->post(route('events.register', $event->slug), ['buyer' => $this->buyer(), 'lines' => $this->lines($event)])
            ->assertSessionHasErrors('lines.0.ticket_type_id');

        $this->actingAs($user)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $biz->id, 'lines' => $this->lines($event, 2),
        ])->assertSessionHasNoErrors();

        // A third member seat is over the limit; extra people buy standard tickets.
        $this->actingAs($user)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $biz->id, 'lines' => $this->lines($event, 1),
        ])->assertSessionHasErrors('lines');

        $this->actingAs($user)->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'business_profile_id' => $biz->id, 'lines' => $this->lines($event, 1, 1), 'pay_with' => 'office',
        ])->assertSessionHasNoErrors();
    }

    public function test_registration_window_and_capacity(): void
    {
        $closed = $this->event(['rsvp_status' => ChamberEvent::RSVP_CLOSED]);
        $this->post(route('events.register', $closed->slug), ['buyer' => $this->buyer(), 'lines' => $this->lines($closed)])
            ->assertSessionHasErrors('event');

        $small = $this->event(['title' => 'Small', 'capacity' => 2]);
        $this->post(route('events.register', $small->slug), ['buyer' => $this->buyer(), 'lines' => $this->lines($small, 3)])
            ->assertSessionHasErrors(['lines' => 'Only 2 seat(s) left.']);
    }

    // ── Waitlist ─────────────────────────────────────────────────

    public function test_free_event_waitlist_is_promoted_when_a_seat_frees_up(): void
    {
        $event = $this->event(['capacity' => 1, 'waitlist_enabled' => true]);
        $first = $this->checkout()->start($event, $this->buyer(), $this->lines($event));
        $second = $this->checkout()->start($event, ['name' => 'Late Comer', 'email' => 'late@example.com'], $this->lines($event));

        $this->assertSame(EventTicket::STATUS_WAITLISTED, $second->tickets[0]->status);
        $this->assertSame(0, $event->fresh()->seatsLeft());

        $this->payments()->cancelOrder($first);

        $this->assertSame(EventTicket::STATUS_VALID, $second->tickets[0]->fresh()->status);
        Mail::assertSent(EventTicketMail::class, fn ($m) => $m->promoted && $m->hasTo('late@example.com'));
        Mail::assertSent(EventOrderNoticeMail::class, fn ($m) => $m->kind === EventOrderNoticeMail::CANCELLED);
    }

    // ── Paid: online ─────────────────────────────────────────────

    public function test_paid_online_order_holds_seats_then_settles_with_receipt(): void
    {
        $event = $this->event([], [['name' => 'Delegate', 'price' => 350]]);

        $this->post(route('events.register', $event->slug), [
            'buyer' => $this->buyer(), 'lines' => $this->lines($event, 2), 'pay_with' => 'lenco',
        ])->assertRedirect();

        $order = EventOrder::firstOrFail();
        $this->assertSame(EventOrder::STATUS_PENDING, $order->status);
        $this->assertEquals(700, (float) $order->total);
        $this->assertSame(2, $order->tickets()->where('status', EventTicket::STATUS_RESERVED)->count());
        $this->assertSame($order->reference, $order->gateway_reference);
        Mail::assertNothingSent();

        $this->postJson(URL::signedRoute('events.order.pay', ['order' => $order->reference]))
            ->assertOk()->assertJson(['ok' => true, 'amount' => 700, 'reference' => $order->reference]);

        // Not paid yet.
        $this->postJson(URL::signedRoute('events.order.pay.verify', ['order' => $order->reference]))->assertStatus(422);

        $this->lencoStatus[$order->reference] = 'successful';
        $this->postJson(URL::signedRoute('events.order.pay.verify', ['order' => $order->reference]))->assertOk()->assertJson(['ok' => true]);

        $order->refresh();
        $this->assertSame(EventOrder::STATUS_PAID, $order->status);
        $this->assertSame(EventOrder::METHOD_LENCO, $order->payment_method);
        $this->assertSame('LIV-EVR-2027-00001', $order->receipt_number);
        Storage::disk('local')->assertExists($order->receipt_path);
        $this->assertSame(2, $order->tickets()->where('status', EventTicket::STATUS_VALID)->count());
        Mail::assertSent(EventTicketMail::class, 1);

        // Idempotent.
        $this->payments()->confirmOnline($order);
        Mail::assertSent(EventTicketMail::class, 1);
    }

    public function test_lenco_webhook_settles_event_orders_without_touching_membership_payments(): void
    {
        config(['services.lenco.webhook_hash_key' => 'hook-key']);
        $event = $this->event([], [['name' => 'Delegate', 'price' => 200]]);
        $order = $this->checkout()->start($event, $this->buyer(), $this->lines($event), payWith: 'lenco');
        $this->lencoStatus[$order->reference] = 'successful';

        $body = json_encode(['event' => 'collection.successful', 'data' => ['reference' => $order->reference, 'amount' => '200.00', 'status' => 'successful']]);
        $this->call('POST', route('webhooks.lenco'), [], [], [], [
            'HTTP_X_LENCO_SIGNATURE' => hash_hmac('sha512', $body, 'hook-key'),
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk()->assertJson(['status' => 'ok']);

        $this->assertSame(EventOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertDatabaseCount('business_payments', 0);
    }

    public function test_unpaid_holds_expire_and_release_seats(): void
    {
        $event = $this->event(['capacity' => 2], [['name' => 'Delegate', 'price' => 200]]);
        $order = $this->checkout()->start($event, $this->buyer(), $this->lines($event, 2), payWith: 'office');
        $this->assertSame(0, $event->fresh()->seatsLeft());
        Mail::assertSent(EventOrderNoticeMail::class, fn ($m) => $m->kind === EventOrderNoticeMail::PAY_AT_OFFICE);

        Carbon::setTestNow(now()->addHours(49));
        $this->assertSame(1, $this->payments()->expireStale());

        $this->assertSame(EventOrder::STATUS_EXPIRED, $order->fresh()->status);
        $this->assertSame(2, $event->fresh()->seatsLeft());
    }

    // ── Paid: front desk ─────────────────────────────────────────

    public function test_front_desk_records_cash_and_only_assigned_staff_may(): void
    {
        $event = $this->event([], [['name' => 'Delegate', 'price' => 200]]);
        $order = $this->checkout()->start($event, $this->buyer(), $this->lines($event), payWith: 'office');

        $desk = User::factory()->create(['is_admin' => true, 'role' => 'event_staff']);
        $door = User::factory()->create(['is_admin' => true, 'role' => 'event_staff']);
        $media = User::factory()->create(['is_admin' => true, 'role' => 'media_officer']);
        $manager = User::factory()->create(['is_admin' => true, 'role' => 'events_manager']);
        EventStaff::create(['chamber_event_id' => $event->id, 'user_id' => $desk->id, 'role' => EventStaff::FRONT_DESK]);
        EventStaff::create(['chamber_event_id' => $event->id, 'user_id' => $door->id, 'role' => EventStaff::CHECK_IN]);

        $this->assertTrue(Gate::forUser($desk)->allows('take_event_payments', $event));
        $this->assertFalse(Gate::forUser($door)->allows('take_event_payments', $event));
        $this->assertTrue(Gate::forUser($door)->allows('check_in_event', $event));
        $this->assertFalse(Gate::forUser($media)->allows('take_event_payments', $event));
        $this->assertTrue(Gate::forUser($media)->allows('edit_events'));
        $this->assertTrue(Gate::forUser($manager)->allows('manage_event', $event));
        $this->assertFalse(Gate::forUser($desk)->allows('manage_event', $event));

        $paid = $this->payments()->recordOfficePayment($order, EventOrder::METHOD_CASH, $desk, 'Cash book p.12');

        $this->assertSame(EventOrder::STATUS_PAID, $paid->status);
        $this->assertSame($desk->id, $paid->received_by);
        $this->assertTrue($paid->tickets->every(fn ($t) => $t->status === EventTicket::STATUS_VALID));
        Mail::assertSent(EventTicketMail::class);

        $this->expectException(ValidationException::class);
        $this->payments()->recordOfficePayment($paid, EventOrder::METHOD_CASH, $desk);
    }

    public function test_walk_in_desk_sale_ignores_the_online_window(): void
    {
        $event = $this->event(['rsvp_status' => ChamberEvent::RSVP_CLOSED], [['name' => 'Delegate', 'price' => 200]]);
        $desk = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);

        $order = $this->checkout()->start($event, $this->buyer(), $this->lines($event), payWith: EventOrder::METHOD_CASH, atDesk: true);
        $order = $this->payments()->recordOfficePayment($order, EventOrder::METHOD_CASH, $desk);

        $this->assertSame(EventOrder::STATUS_PAID, $order->status);
    }

    // ── Ticket lifecycle ─────────────────────────────────────────

    public function test_qr_check_in_works_once_and_rejects_bad_tickets(): void
    {
        $event = $this->event();
        $other = $this->event(['title' => 'Other event']);
        $staff = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);
        $ticket = $this->checkout()->start($event, $this->buyer(), $this->lines($event))->tickets[0];

        $first = $this->payments()->checkIn($ticket->verifyUrl(), $event, $staff);
        $this->assertTrue($first['ok']);
        $this->assertSame('checked_in', $first['state']);

        $again = $this->payments()->checkIn(strtolower(str_replace('-', '', $ticket->code)), $event, $staff);
        $this->assertSame('already', $again['state']);

        $this->assertSame('wrong_event', $this->payments()->checkIn($ticket->code, $other, $staff)['state']);
        $this->assertSame('invalid', $this->payments()->checkIn('NOPE-NOPE', $event, $staff)['state']);

        $pending = $this->event(['title' => 'Paid one'], [['name' => 'Delegate', 'price' => 50]]);
        $unpaid = $this->checkout()->start($pending, $this->buyer(), $this->lines($pending), payWith: 'office')->tickets[0];
        $this->assertSame('not_paid', $this->payments()->checkIn($unpaid->code, $pending, $staff)['state']);
    }

    public function test_verify_page_masks_names_for_the_public_and_lets_staff_check_in(): void
    {
        $event = $this->event();
        $ticket = $this->checkout()->start($event, $this->buyer(), [[
            'ticket_type_id' => $event->ticketTypes[0]->id, 'attendees' => [['name' => 'Mutinta Hamoonga']],
        ]])->tickets[0];

        $this->get($ticket->verifyUrl())->assertOk()->assertInertia(fn ($p) => $p
            ->component('Events/Verify')->where('ticket.attendee', 'Mutinta H.')->where('canCheckIn', false));

        $door = User::factory()->create(['is_admin' => true, 'role' => 'event_staff']);
        EventStaff::create(['chamber_event_id' => $event->id, 'user_id' => $door->id, 'role' => EventStaff::CHECK_IN]);

        $this->actingAs($door)->get($ticket->verifyUrl())->assertInertia(fn ($p) => $p
            ->where('ticket.attendee', 'Mutinta Hamoonga')->where('canCheckIn', true));
        $this->actingAs($door)->post(route('events.ticket.check-in', $ticket->qr_token))->assertSessionHas('success');
        $this->assertNotNull($ticket->fresh()->checked_in_at);

        $stranger = User::factory()->create(['is_admin' => true, 'role' => 'event_staff']);
        $this->actingAs($stranger)->post(route('events.ticket.check-in', $ticket->qr_token))->assertForbidden();
    }

    public function test_transfer_issues_a_new_code_and_refund_frees_the_seat(): void
    {
        $event = $this->event(['capacity' => 5], [['name' => 'Delegate', 'price' => 100]]);
        $staff = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);
        $order = $this->checkout()->start($event, $this->buyer(), $this->lines($event), payWith: 'office');
        $order = $this->payments()->recordOfficePayment($order, EventOrder::METHOD_BANK, $staff, 'DEP-889');
        $ticket = $order->tickets[0];
        $oldToken = $ticket->qr_token;

        $moved = $this->payments()->transfer($ticket, 'Bwalya Phiri', 'bwalya@example.com');
        $this->assertNotSame($oldToken, $moved->qr_token);
        $this->assertSame('Guest 1', $moved->transferred_from);
        $this->assertSame('invalid', $this->payments()->checkIn($oldToken, $event, $staff)['state']);
        Mail::assertSent(EventTicketMail::class, fn ($m) => $m->hasTo('bwalya@example.com'));

        $this->assertSame(4, $event->fresh()->seatsLeft());
        $refunded = $this->payments()->refund($order->fresh(), 'mobile_money', 'Could not travel', $staff);
        $this->assertSame(EventOrder::STATUS_REFUNDED, $refunded->status);
        $this->assertSame(5, $event->fresh()->seatsLeft());
        $this->assertSame('cancelled', $this->payments()->checkIn($moved->code, $event, $staff)['state']);
        Mail::assertSent(EventOrderNoticeMail::class, fn ($m) => $m->kind === EventOrderNoticeMail::REFUNDED);
    }

    public function test_print_fee_is_recorded(): void
    {
        $event = $this->event(['print_fee' => 7.5]);
        $staff = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);
        $ticket = $this->checkout()->start($event, $this->buyer(), $this->lines($event))->tickets[0];

        $charge = $this->payments()->chargePrint($ticket, 'cash', $staff);
        $this->assertEquals(7.5, (float) $charge->amount);
        $this->assertEquals(0, (float) $this->payments()->chargePrint($ticket, 'waived', $staff)->amount);
    }

    // ── Outputs ──────────────────────────────────────────────────

    public function test_order_page_pdfs_and_emails_render(): void
    {
        $event = $this->event([], [['name' => 'Delegate', 'price' => 120]]);
        $event->sessions()->create(['title' => 'Welcome remarks', 'starts_at' => now()->addDays(10)->setTime(7, 0), 'speaker' => 'LivCCI President']);
        $staff = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);
        $order = $this->checkout()->start($event, $this->buyer(), $this->lines($event, 2), payWith: 'office');
        $order = $this->payments()->recordOfficePayment($order, EventOrder::METHOD_CASH, $staff);

        $this->get($order->ticketsUrl())->assertOk()->assertInertia(fn ($p) => $p
            ->component('Events/Order')->where('order.status', 'paid')->has('order.tickets', 2));
        $this->get(route('events.order', ['order' => $order->reference]))->assertForbidden(); // unsigned

        $pdf = $this->get(URL::signedRoute('events.order.tickets', ['order' => $order->reference]))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->get(URL::signedRoute('events.order.receipt', ['order' => $order->reference]))->assertOk();

        $html = (new EventTicketMail($order->fresh()))->render();
        $this->assertStringContainsString('Welcome remarks', $html);
        $this->assertStringContainsString($order->tickets[0]->code, $html);
        $this->assertCount(3, (new EventTicketMail($order->fresh()))->attachments()); // tickets, .ics, receipt

        $ics = app(TicketRenderer::class)->ics($event);
        $this->assertStringContainsString('DTSTART:20270511T070000Z', $ics);
        (new EventOrderNoticeMail($order, EventOrderNoticeMail::REFUNDED))->render();
    }

    public function test_event_date_follows_the_livingstone_day(): void
    {
        // 23:30 UTC on 10 May is 01:30 on 11 May in Livingstone.
        $event = $this->event(['starts_at' => Carbon::parse('2027-05-10 23:30', 'UTC'), 'ends_at' => null]);

        $this->assertSame('2027-05-11', $event->event_date->toDateString());
    }

    // ── Partner events and reminders ─────────────────────────────

    public function test_partner_events_link_out_and_collect_interest_then_remind(): void
    {
        $event = $this->event([
            'kind' => ChamberEvent::KIND_PARTNER,
            'partner_name' => 'Zambia Tourism Agency',
            'partner_registration_url' => 'https://example.org/register',
            'starts_at' => now()->addDay()->setTime(9, 0),
            'ends_at' => now()->addDay()->setTime(12, 0),
        ], []);

        $this->get(route('events.show', $event->slug))->assertOk()->assertInertia(fn ($p) => $p
            ->component('Events/Show')->where('event.partner.registration_url', 'https://example.org/register'));

        $this->post(route('events.register', $event->slug), ['buyer' => $this->buyer(), 'lines' => [['ticket_type_id' => 1, 'attendees' => [['name' => 'x']]]]])
            ->assertSessionHasErrors();

        $this->post(route('events.interest', $event->slug), ['name' => 'Chola', 'email' => 'Chola@example.com'])->assertSessionHas('success');
        $this->post(route('events.interest', $event->slug), ['name' => 'Chola M', 'email' => 'chola@example.com']);
        $this->assertDatabaseCount('event_interests', 1);

        $this->assertSame(1, app(EventReminderService::class)->sendDayBefore());
        $this->assertSame(0, app(EventReminderService::class)->sendDayBefore());
        Mail::assertSent(EventReminderMail::class, fn ($m) => $m->hasTo('chola@example.com'));
    }

    public function test_news_links_for_events_redirect_and_the_listing_shows_upcoming_events(): void
    {
        $event = $this->event();
        ChamberEvent::create(['title' => 'A news post', 'type' => 'News', 'event_date' => now(), 'description' => 'x']);

        $this->get(route('news.show', $event->slug))->assertRedirect(route('events.show', $event->slug));
        $this->get(route('events.index'))->assertOk()->assertInertia(fn ($p) => $p
            ->component('Events/Index')->has('upcoming', 1)->where('upcoming.0.price_label', 'Free'));
    }
}
