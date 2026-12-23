<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventInterest;
use App\Models\EventOrder;
use App\Models\EventTicket;
use App\Models\EventTicketType;
use App\Services\Events\EventCheckoutService;
use App\Services\Events\EventEligibility;
use App\Services\Events\EventPaymentService;
use App\Services\Events\TicketRenderer;
use App\Services\LencoPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class EventController extends Controller
{
    public function __construct(
        private EventEligibility $eligibility,
        private EventCheckoutService $checkout,
        private EventPaymentService $payments,
        private TicketRenderer $renderer,
        private LencoPaymentService $lenco,
    ) {}

    public function index(): Response
    {
        $upcoming = ChamberEvent::events()->upcoming()->with('ticketTypes')->orderBy('event_date')->orderBy('starts_at')->get();
        $past = ChamberEvent::events()->whereNotIn('id', $upcoming->pluck('id'))->with('ticketTypes')
            ->latest('event_date')->limit(6)->get();

        return Inertia::render('Events/Index', [
            'upcoming' => $upcoming->map(fn (ChamberEvent $e) => $this->card($e))->values(),
            'past' => $past->map(fn (ChamberEvent $e) => $this->card($e))->values(),
        ]);
    }

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $event = ChamberEvent::where('slug', $slug)->with(['ticketTypes', 'sessions'])->firstOrFail();
        if (! $event->isEvent()) {
            return redirect()->route('news.show', $event->slug);
        }

        return Inertia::render('Events/Show', [
            'event' => $this->full($event, $request),
            'seo' => \App\Support\Seo::event($event),
            'interested' => (bool) $request->session()->get('event_interest_' . $event->id),
        ]);
    }

    public function register(Request $request, string $slug): RedirectResponse
    {
        $event = ChamberEvent::where('slug', $slug)->firstOrFail();
        $user = $request->user();

        $data = $request->validate([
            'buyer.name' => ['required', 'string', 'max:120'],
            'buyer.email' => ['required', 'email', 'max:160'],
            'buyer.phone' => ['nullable', 'string', 'max:40'],
            'business_profile_id' => ['nullable', 'integer'],
            'lines' => ['required', 'array', 'min:1', 'max:10'],
            'lines.*.ticket_type_id' => ['required', 'integer'],
            'lines.*.attendees' => ['array', 'max:20'],
            'lines.*.attendees.*.name' => ['nullable', 'string', 'max:120'],
            'lines.*.attendees.*.email' => ['nullable', 'email', 'max:160'],
            'lines.*.attendees.*.phone' => ['nullable', 'string', 'max:40'],
            'pay_with' => ['nullable', 'in:lenco,office'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $business = null;
        if (! empty($data['business_profile_id'])) {
            $business = $user?->businessProfiles()->whereKey($data['business_profile_id'])->first();
            abort_unless($business, 403);
        }

        if (($data['pay_with'] ?? null) === EventOrder::METHOD_LENCO && ! $this->lenco->isConfigured()) {
            return back()->withErrors(['pay_with' => 'Online payment is not available right now. Choose "Pay at the office".']);
        }

        $order = $this->checkout->start(
            event: $event,
            buyer: $data['buyer'],
            lines: $data['lines'],
            user: $user,
            business: $business,
            payWith: $data['pay_with'] ?? null,
        );

        $payNow = $order->payment_method === EventOrder::METHOD_LENCO && $order->isPending();

        return redirect()->to($payNow
            ? URL::signedRoute('events.order', ['order' => $order->reference, 'pay' => 1])
            : $order->ticketsUrl());
    }

    /** Partner events: "I'm going" (the chamber's mobilisation list). */
    public function interest(Request $request, string $slug): RedirectResponse
    {
        $event = ChamberEvent::where('slug', $slug)->where('kind', ChamberEvent::KIND_PARTNER)->firstOrFail();
        abort_if($event->hasEnded(), 422, 'This event has ended.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'website' => ['nullable', 'max:0'],
        ]);

        EventInterest::updateOrCreate(
            ['chamber_event_id' => $event->id, 'email' => strtolower($data['email'])],
            ['name' => $data['name'], 'phone' => $data['phone'] ?? null, 'organisation' => $data['organisation'] ?? null, 'user_id' => $request->user()?->id],
        );

        $request->session()->put('event_interest_' . $event->id, true);

        return back()->with('success', 'Thanks! We will remind you the day before.');
    }

    // ── The buyer's order page (signed link from the email) ───────

    public function order(Request $request, string $order): Response
    {
        $order = $this->findOrder($order);
        $order->load(['event', 'tickets.ticketType']);

        return Inertia::render('Events/Order', [
            'order' => $this->presentOrder($order),
            'autoPay' => $request->boolean('pay') && $order->isPending() && $order->payment_method === EventOrder::METHOD_LENCO,
        ]);
    }

    public function ticketsPdf(string $order): HttpResponse
    {
        $order = $this->findOrder($order);
        $tickets = $order->tickets()->where('status', EventTicket::STATUS_VALID)->get();
        abort_if($tickets->isEmpty(), 404);

        return response($this->renderer->ticketsPdf($tickets), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="tickets-' . $order->reference . '.pdf"',
        ]);
    }

    public function receiptPdf(string $order): HttpResponse
    {
        $order = $this->findOrder($order);
        abort_unless($order->receipt_path && Storage::disk('local')->exists($order->receipt_path), 404);

        return Storage::disk('local')->response($order->receipt_path, 'receipt-' . $order->receipt_number . '.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function calendar(string $slug): HttpResponse
    {
        $event = ChamberEvent::where('slug', $slug)->firstOrFail();

        return response($this->renderer->ics($event), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $event->slug . '.ics"',
        ]);
    }

    public function resend(string $order): RedirectResponse
    {
        $order = $this->findOrder($order);
        abort_unless($order->isSettled(), 422);
        $this->payments->sendTickets($order);

        return back()->with('success', 'Tickets sent to ' . $order->buyer_email . '.');
    }

    public function payInitiate(string $order): JsonResponse
    {
        $order = $this->findOrder($order);
        if (! $order->isPending() || $order->payment_method !== EventOrder::METHOD_LENCO) {
            return response()->json(['ok' => false, 'message' => 'This order is not waiting for an online payment.'], 422);
        }
        if (! $this->lenco->isConfigured()) {
            return response()->json(['ok' => false, 'message' => 'Online payment is not available right now.'], 422);
        }

        // Keep the seats while the checkout window is open.
        $order->update(['expires_at' => now()->addMinutes(EventCheckoutService::ONLINE_HOLD_MINUTES)]);
        [$first, $last] = array_pad(explode(' ', trim($order->buyer_name), 2), 2, '');

        return response()->json([
            'ok' => true,
            'key' => $this->lenco->getPublicKey(),
            'script' => $this->lenco->getWidgetScriptUrl(),
            'reference' => $order->gateway_reference,
            'amount' => round((float) $order->total, 2),
            'currency' => 'ZMW',
            'email' => $order->buyer_email,
            'channels' => ['card', 'mobile-money'],
            'customer' => ['firstName' => $first ?: 'Guest', 'lastName' => $last ?: '-', 'phone' => (string) $order->buyer_phone],
        ]);
    }

    public function payVerify(string $order): JsonResponse
    {
        $result = $this->payments->confirmOnline($this->findOrder($order));

        return response()->json(['ok' => $result['ok'], 'message' => $result['message']], $result['ok'] ? 200 : 422);
    }

    // ── Door: the URL inside every QR code ───────────────────────

    public function verify(Request $request, string $token): Response
    {
        $ticket = EventTicket::with(['event', 'ticketType', 'order'])->where('qr_token', $token)->first();
        $user = $request->user();
        $canCheckIn = $ticket && $user && Gate::forUser($user)->allows('check_in_event', $ticket->event);

        return Inertia::render('Events/Verify', [
            'ticket' => $ticket ? [
                'valid' => $ticket->isValid(),
                'status' => $ticket->statusLabel(),
                'attendee' => $canCheckIn ? $ticket->attendee_name : $this->maskName($ticket->attendee_name),
                'type' => $ticket->ticketType?->name,
                'code' => $ticket->code,
                'checked_in_at' => $ticket->checked_in_at?->timezone(ChamberEvent::TZ)->format('H:i, j M Y'),
                'event' => ['title' => $ticket->event->title, 'when' => $ticket->event->whenLabel(), 'venue' => $ticket->event->venue, 'slug' => $ticket->event->slug],
            ] : null,
            'token' => $token,
            'canCheckIn' => $canCheckIn,
        ]);
    }

    public function checkIn(Request $request, string $token): RedirectResponse
    {
        $ticket = EventTicket::with('event')->where('qr_token', $token)->firstOrFail();
        Gate::authorize('check_in_event', $ticket->event);

        $result = $this->payments->checkIn($token, $ticket->event, $request->user());

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /** Member portal "My tickets": open one of your own bookings (sends you to its signed page). */
    public function memberOrder(Request $request, string $order): RedirectResponse
    {
        $order = $this->findOrder($order);
        abort_unless(static::ownedBy($request->user())->whereKey($order->id)->exists(), 403);

        return redirect()->to($order->ticketsUrl());
    }

    /** Bookings that belong to a user: made while signed in, sent to their email, or for their businesses. */
    public static function ownedBy(\App\Models\User $user): \Illuminate\Database\Eloquent\Builder
    {
        return EventOrder::query()->where(fn ($q) => $q
            ->where('user_id', $user->id)
            ->when($user->email_verified_at, fn ($q) => $q->orWhere('buyer_email', strtolower($user->email)))
            ->orWhereIn('business_profile_id', $user->businessProfiles()->select('id')));
    }

    /** Front desk: print one ticket (the print fee is recorded by the admin action first). */
    public function adminTicketPdf(EventTicket $ticket): HttpResponse
    {
        Gate::authorize('take_event_payments', $ticket->event);
        abort_unless($ticket->isValid(), 422, 'Only valid tickets can be printed.');

        return response($this->renderer->ticketsPdf(collect([$ticket])), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="ticket-' . $ticket->code . '.pdf"',
        ]);
    }

    // ── Presenters ───────────────────────────────────────────────

    private function findOrder(string $reference): EventOrder
    {
        return EventOrder::where('reference', $reference)->firstOrFail();
    }

    private function card(ChamberEvent $e): array
    {
        $prices = $e->ticketTypes->pluck('price')->map(fn ($p) => (float) $p);

        return [
            'slug' => $e->slug,
            'title' => $e->title,
            'kind' => $e->kind,
            'type' => $e->type,
            'when' => $e->whenLabel(),
            'date' => $e->event_date?->toDateString(),
            'venue' => $e->venue,
            'image_url' => $e->image_url,
            'audience' => $e->audience,
            'audience_label' => ChamberEvent::AUDIENCES[$e->audience] ?? null,
            'organiser' => $e->organiserName(),
            'price_label' => match (true) {
                ! $e->isChamber() => null,
                $prices->isEmpty() || $prices->max() <= 0 => 'Free',
                $prices->min() <= 0 => 'Free – K' . number_format($prices->max(), 0),
                $prices->min() === $prices->max() => 'K' . number_format($prices->min(), 2),
                default => 'From K' . number_format($prices->min(), 2),
            },
            'rsvp_open' => $e->isRsvpOpen(),
            'ended' => $e->hasEnded(),
            'excerpt' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $e->description)), 150),
        ];
    }

    private function full(ChamberEvent $e, Request $request): array
    {
        $user = $request->user();
        $businesses = $this->eligibility->eligibleBusinesses($e, $user);

        // Which ticket types each booking option may buy: as a guest / yourself ('none') or for each business.
        $reasonsFor = fn (?BusinessProfile $b) => $e->ticketTypes
            ->mapWithKeys(fn (EventTicketType $t) => [$t->id => $this->eligibility->typeReason($t, $e, $user, $b)])
            ->all();
        $locks = ['none' => $reasonsFor(null)];
        foreach ($businesses as $b) {
            $locks[(string) $b->id] = $reasonsFor($b);
        }

        $tz = ChamberEvent::TZ;

        return $this->card($e) + [
            'description' => (string) $e->description,
            'starts_at' => $e->starts_at?->toIso8601String(),
            'venue_map_url' => $e->venue_map_url,
            'partner' => $e->isPartner() ? [
                'name' => $e->partner_name,
                'logo' => $e->partner_logo,
                'registration_url' => $e->partner_registration_url ?: $e->external_link,
                'contact' => $e->partner_contact,
            ] : null,
            'sessions' => $e->sessions->map(fn ($s) => [
                'time' => $s->starts_at ? $s->starts_at->timezone($tz)->format('H:i') . ($s->ends_at ? '–' . $s->ends_at->timezone($tz)->format('H:i') : '') : null,
                'day' => $s->starts_at && $e->event_end_date ? $s->starts_at->timezone($tz)->format('D j M') : null,
                'title' => $s->title,
                'speaker' => $s->speaker,
                'location' => $s->location,
                'description' => $s->description,
            ])->values(),
            'rsvp' => [
                'open' => $e->isRsvpOpen(),
                'reason' => $e->rsvpClosedReason(),
                'seats_left' => $e->seatsLeft(),
                'waitlist' => (bool) $e->waitlist_enabled,
                'per_business_limit' => $e->per_business_limit,
            ],
            'ticket_types' => $e->ticketTypes->map(fn (EventTicketType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'description' => $t->description,
                'price' => (float) $t->price,
                'price_label' => $t->priceLabel(),
                'left' => $t->left(),
                'on_sale' => $t->onSale(),
                'restricted' => $t->audience_restriction !== null || ! empty($t->eligible_tier_ids),
            ])->values(),
            'locks' => $locks,
            'needs_login' => ! $user && $e->audience !== ChamberEvent::AUDIENCE_PUBLIC,
            'event_reason' => $this->eligibility->eventReason($e, $user, $businesses->first()),
            'businesses' => $businesses->map(fn (BusinessProfile $b) => ['id' => $b->id, 'name' => $b->company_name])->values(),
            'buyer' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
            'lenco' => $this->lenco->isConfigured(),
            'print_fee' => $e->effectivePrintFee(),
            'calendar_url' => route('events.calendar', $e->slug),
            'login_url' => route('login'),
        ];
    }

    private function presentOrder(EventOrder $order): array
    {
        $signed = fn (string $name) => URL::signedRoute($name, ['order' => $order->reference]);
        $settled = $order->isSettled();

        return [
            'reference' => $order->reference,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'method' => $order->payment_method,
            'method_label' => $order->methodLabel(),
            'total' => (float) $order->total,
            'buyer_name' => $order->buyer_name,
            'buyer_email' => $order->buyer_email,
            'expires_at' => $order->expires_at?->timezone(ChamberEvent::TZ)->format('l, j F Y \a\t H:i'),
            'receipt_number' => $order->receipt_number,
            'event' => $this->card($order->event) + ['venue_map_url' => $order->event->venue_map_url],
            'tickets' => $order->tickets->map(fn (EventTicket $t) => [
                'code' => $t->code,
                'attendee' => $t->attendee_name,
                'type' => $t->ticketType?->name,
                'price' => (float) $t->price,
                'status' => $t->status,
                'status_label' => $t->statusLabel(),
                'checked_in' => $t->checked_in_at !== null,
                'qr' => $t->isValid() ? $this->renderer->qrDataUri($t, 280) : null,
            ])->values(),
            'urls' => [
                'tickets_pdf' => $settled && $order->tickets->contains(fn ($t) => $t->isValid()) ? $signed('events.order.tickets') : null,
                'receipt_pdf' => $order->receipt_path ? $signed('events.order.receipt') : null,
                'resend' => $settled ? $signed('events.order.resend') : null,
                'pay_initiate' => $order->isPending() && $order->payment_method === EventOrder::METHOD_LENCO ? $signed('events.order.pay') : null,
                'pay_verify' => $order->isPending() && $order->payment_method === EventOrder::METHOD_LENCO ? $signed('events.order.pay.verify') : null,
                'calendar' => route('events.calendar', $order->event->slug),
                'event' => route('events.show', $order->event->slug),
            ],
        ];
    }

    private function maskName(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))
            ->map(fn ($part, $i) => $i === 0 ? $part : mb_substr($part, 0, 1) . '.')
            ->join(' ');
    }
}
