<?php

namespace Tests\Feature\Events;

use App\Filament\Resources\ChamberEvents\Pages\CheckInEvent;
use App\Filament\Resources\ChamberEvents\Pages\CreateChamberEvent;
use App\Filament\Resources\ChamberEvents\Pages\ViewChamberEvent;
use App\Filament\Resources\ChamberEvents\RelationManagers\AttendeesRelationManager;
use App\Filament\Resources\ChamberEvents\RelationManagers\OrdersRelationManager;
use App\Mail\EventTicketMail;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventStaff;
use App\Models\EventTicket;
use App\Models\User;
use App\Services\Events\EventCheckoutService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EventAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private ChamberEvent $event;

    private EventOrder $pending;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Carbon::setTestNow('2027-05-01 08:00');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->event = ChamberEvent::create([
            'title' => 'Annual Business Dinner',
            'type' => 'Dinner',
            'kind' => ChamberEvent::KIND_CHAMBER,
            'starts_at' => now()->addDays(20)->setTime(17, 0),
            'ends_at' => now()->addDays(20)->setTime(22, 0),
            'venue' => 'Royal Livingstone',
            'description' => 'Gala dinner.',
            'audience' => ChamberEvent::AUDIENCE_PUBLIC,
            'rsvp_status' => ChamberEvent::RSVP_OPEN,
            'capacity' => 100,
        ]);
        $this->event->ticketTypes()->create(['name' => 'Seat', 'price' => 500]);
        $this->event->sessions()->create(['title' => 'Arrival', 'starts_at' => now()->addDays(20)->setTime(17, 0)]);

        $checkout = app(EventCheckoutService::class);
        $line = fn (string $name) => [['ticket_type_id' => $this->event->ticketTypes()->first()->id, 'attendees' => [['name' => $name]]]];
        $this->pending = $checkout->start($this->event, ['name' => 'Buyer One', 'email' => 'one@example.com'], $line('Buyer One'), payWith: 'office');
    }

    private function admin(string $role = 'super_admin'): User
    {
        return User::factory()->create(['is_admin' => true, 'role' => $role, 'email_verified_at' => now()]);
    }

    public function test_event_pages_render_for_admins(): void
    {
        $this->actingAs($this->admin());
        $id = $this->event->id;

        foreach (['/admin/chamber-events', '/admin/chamber-events/create', "/admin/chamber-events/$id", "/admin/chamber-events/$id/edit", "/admin/chamber-events/$id/check-in"] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }

        $partner = ChamberEvent::create(['title' => 'Partner Expo', 'type' => 'Expo', 'kind' => ChamberEvent::KIND_PARTNER, 'starts_at' => now()->addDays(5), 'description' => 'x', 'partner_name' => 'ZDA']);
        $partner->interests()->create(['name' => 'A', 'email' => 'a@example.com']);
        $this->get("/admin/chamber-events/{$partner->id}")->assertOk();
        $this->assertTrue(\App\Filament\Resources\ChamberEvents\RelationManagers\InterestsRelationManager::canViewForRecord($partner, ViewChamberEvent::class));
        $this->assertFalse(OrdersRelationManager::canViewForRecord($partner, ViewChamberEvent::class));
    }

    public function test_creating_a_ticketed_event_from_the_form(): void
    {
        $this->actingAs($this->admin('events_manager'));

        Livewire::test(CreateChamberEvent::class)
            ->fillForm([
                'kind' => ChamberEvent::KIND_CHAMBER,
                'title' => 'SME Finance Clinic',
                'type' => 'Training',
                'starts_at' => '2027-06-10 09:00',
                'ends_at' => '2027-06-10 13:00',
                'venue' => 'LiVCCI Boardroom',
                'description' => 'Meet the banks.',
                'audience' => ChamberEvent::AUDIENCE_MEMBERS,
                'rsvp_status' => ChamberEvent::RSVP_OPEN,
                'ticketTypes' => [['name' => 'Member', 'price' => 0]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = ChamberEvent::where('title', 'SME Finance Clinic')->firstOrFail();
        $this->assertSame(ChamberEvent::KIND_CHAMBER, $event->kind);
        // Entered in Livingstone time (UTC+2), stored in UTC.
        $this->assertSame('2027-06-10 07:00:00', $event->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2027-06-10', $event->event_date->toDateString());
        $this->assertSame(1, $event->ticketTypes()->count());
    }

    public function test_front_desk_records_a_payment_and_sells_at_the_desk(): void
    {
        $desk = $this->admin('event_staff');
        EventStaff::create(['chamber_event_id' => $this->event->id, 'user_id' => $desk->id, 'role' => EventStaff::FRONT_DESK]);
        $this->actingAs($desk);

        Livewire::test(OrdersRelationManager::class, ['ownerRecord' => $this->event, 'pageClass' => ViewChamberEvent::class])
            ->callTableAction('recordPayment', $this->pending, ['method' => EventOrder::METHOD_CASH, 'reference' => 'CB-14'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(EventOrder::STATUS_PAID, $this->pending->fresh()->status);
        $this->assertSame($desk->id, $this->pending->fresh()->received_by);
        Mail::assertSent(EventTicketMail::class);

        Livewire::test(OrdersRelationManager::class, ['ownerRecord' => $this->event, 'pageClass' => ViewChamberEvent::class])
            ->callTableAction('newBooking', data: [
                'buyer_name' => 'Walk In',
                'buyer_email' => 'walkin@example.com',
                'attendees' => [['ticket_type_id' => $this->event->ticketTypes()->first()->id, 'name' => 'Walk In', 'email' => null]],
                'method' => EventOrder::METHOD_CASH,
            ])
            ->assertHasNoTableActionErrors();

        $walkIn = EventOrder::where('buyer_email', 'walkin@example.com')->firstOrFail();
        $this->assertSame(EventOrder::STATUS_PAID, $walkIn->status);
        $this->assertNotNull($walkIn->receipt_number);
    }

    public function test_check_in_staff_see_only_their_event_and_cannot_take_money(): void
    {
        $door = $this->admin('event_staff');
        EventStaff::create(['chamber_event_id' => $this->event->id, 'user_id' => $door->id, 'role' => EventStaff::CHECK_IN]);
        $other = ChamberEvent::create(['title' => 'Other', 'type' => 'Meeting', 'kind' => ChamberEvent::KIND_CHAMBER, 'starts_at' => now()->addDays(3), 'description' => 'x']);
        $this->actingAs($door);

        $this->get('/admin/chamber-events')->assertOk()->assertSee('Annual Business Dinner')->assertDontSee('>Other<', false);
        $this->get("/admin/chamber-events/{$this->event->id}")->assertOk();
        $this->get("/admin/chamber-events/{$this->event->id}/check-in")->assertOk();
        $this->get("/admin/chamber-events/{$other->id}")->assertNotFound(); // outside their scope
        $this->get("/admin/chamber-events/{$this->event->id}/edit")->assertForbidden();
        $this->get('/admin/chamber-events/create')->assertForbidden();

        $this->assertFalse(OrdersRelationManager::canViewForRecord($this->event, ViewChamberEvent::class));
        $this->assertTrue(AttendeesRelationManager::canViewForRecord($this->event, ViewChamberEvent::class));
    }

    public function test_check_in_screen_admits_once(): void
    {
        $staff = $this->admin();
        $order = app(\App\Services\Events\EventPaymentService::class)->recordOfficePayment($this->pending, EventOrder::METHOD_CASH, $staff);
        $ticket = $order->tickets->first();
        $this->actingAs($staff);

        Livewire::test(CheckInEvent::class, ['record' => $this->event->id])
            ->call('check', $ticket->verifyUrl())
            ->assertSet('result.state', 'checked_in')
            ->assertSee('Buyer One')
            ->set('code', $ticket->code)
            ->call('check')
            ->assertSet('result.state', 'already');

        $this->assertNotNull($ticket->fresh()->checked_in_at);
    }

    public function test_member_sees_their_tickets_in_the_portal(): void
    {
        $member = User::factory()->create(['email_verified_at' => now(), 'email' => 'one@example.com']);
        $stranger = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($member)->get('/dashboard/my-tickets')->assertOk()->assertSee('Annual Business Dinner');
        $this->actingAs($member)->get(route('events.member.order', $this->pending->reference))->assertRedirect();
        $this->actingAs($stranger)->get(route('events.member.order', $this->pending->reference))->assertForbidden();
    }
}
