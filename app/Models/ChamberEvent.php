<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ChamberEvent extends Model
{
    public const KIND_NEWS = 'news';
    public const KIND_CHAMBER = 'chamber';
    public const KIND_PARTNER = 'partner';

    public const KINDS = [
        self::KIND_NEWS => 'News / announcement',
        self::KIND_CHAMBER => 'Chamber event (RSVP & tickets)',
        self::KIND_PARTNER => 'Partner event (we help mobilise)',
    ];

    public const AUDIENCE_PUBLIC = 'public';
    public const AUDIENCE_MEMBERS = 'members';
    public const AUDIENCE_SELECTED = 'selected';

    public const AUDIENCES = [
        self::AUDIENCE_PUBLIC => 'Open to the public',
        self::AUDIENCE_MEMBERS => 'Members only',
        self::AUDIENCE_SELECTED => 'Selected members (tier / paid-up)',
    ];

    public const RSVP_DRAFT = 'draft';
    public const RSVP_OPEN = 'open';
    public const RSVP_CLOSED = 'closed';

    public const RSVP_STATUSES = [
        self::RSVP_DRAFT => 'Not open yet',
        self::RSVP_OPEN => 'Open',
        self::RSVP_CLOSED => 'Closed',
    ];

    public const TZ = 'Africa/Lusaka';

    /** Default office print fee (ZMW per ticket) when the event doesn't set one. */
    public const DEFAULT_PRINT_FEE = 5.00;

    protected $fillable = [
        'title',
        'slug',
        'type',
        'kind',
        'event_date',
        'event_end_date',
        'starts_at',
        'ends_at',
        'venue',
        'venue_map_url',
        'description',
        'image_url',
        'external_link',
        'audience',
        'eligible_tier_ids',
        'require_good_standing',
        'rsvp_status',
        'rsvp_opens_at',
        'rsvp_closes_at',
        'capacity',
        'waitlist_enabled',
        'per_business_limit',
        'print_fee',
        'partner_name',
        'partner_logo',
        'partner_registration_url',
        'partner_contact',
    ];

    protected $casts = [
        'event_date' => 'date',
        'event_end_date' => 'date',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'rsvp_opens_at' => 'datetime',
        'rsvp_closes_at' => 'datetime',
        'eligible_tier_ids' => 'array',
        'require_good_standing' => 'boolean',
        'waitlist_enabled' => 'boolean',
        'capacity' => 'integer',
        'per_business_limit' => 'integer',
        'print_fee' => 'decimal:2',
    ];

    protected $attributes = [
        'kind' => self::KIND_NEWS,
        'audience' => self::AUDIENCE_PUBLIC,
        'rsvp_status' => self::RSVP_DRAFT,
    ];

    protected static function booted(): void
    {
        // The address is set once from the title and kept, so shared links keep working.
        static::saving(function (ChamberEvent $event): void {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlug((string) $event->title, $event->id);
            }

            // Events keep a time; the calendar and news pages read the plain dates, so keep them in step.
            // Times are stored in UTC; the day shown is the Livingstone day.
            if ($event->starts_at && $event->kind !== self::KIND_NEWS) {
                $start = $event->starts_at->copy()->timezone(self::TZ)->toDateString();
                $end = $event->ends_at?->copy()->timezone(self::TZ)->toDateString();
                $event->event_date = $start;
                $event->event_end_date = $end && $end !== $start ? $end : null;
            }
        });
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($title, 80, '')) ?: 'news';
        $slug = $base;
        $n = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(EventTicketType::class)->orderBy('sort')->orderBy('id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class)->orderBy('sort')->orderBy('starts_at');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(EventStaff::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(EventOrder::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    public function interests(): HasMany
    {
        return $this->hasMany(EventInterest::class);
    }

    public function scopeEvents(Builder $query): Builder
    {
        return $query->whereIn('kind', [self::KIND_CHAMBER, self::KIND_PARTNER]);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        $today = now()->startOfDay();

        return $query->where(fn (Builder $q) => $q
            ->where('ends_at', '>=', now())
            ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', $today))
            ->orWhere(fn (Builder $q) => $q->whereNull('starts_at')->where('event_date', '>=', $today->toDateString())));
    }

    public function isChamber(): bool
    {
        return $this->kind === self::KIND_CHAMBER;
    }

    public function isPartner(): bool
    {
        return $this->kind === self::KIND_PARTNER;
    }

    public function isEvent(): bool
    {
        return $this->isChamber() || $this->isPartner();
    }

    public function startsAt(): ?Carbon
    {
        return $this->starts_at ?? $this->event_date;
    }

    public function endsAt(): ?Carbon
    {
        return $this->ends_at ?? ($this->event_end_date ?? $this->event_date)?->copy()->endOfDay();
    }

    public function hasEnded(): bool
    {
        $end = $this->endsAt();

        return $end !== null && $end->isPast();
    }

    /** Is the chamber taking registrations right now? */
    public function isRsvpOpen(): bool
    {
        return $this->isChamber()
            && $this->rsvp_status === self::RSVP_OPEN
            && ! $this->hasEnded()
            && ($this->rsvp_opens_at === null || $this->rsvp_opens_at->isPast())
            && ($this->rsvp_closes_at === null || $this->rsvp_closes_at->isFuture());
    }

    public function rsvpClosedReason(): ?string
    {
        if ($this->isRsvpOpen()) {
            return null;
        }

        return match (true) {
            $this->hasEnded() => 'This event has ended.',
            $this->rsvp_status === self::RSVP_CLOSED => 'Registration is closed.',
            $this->rsvp_opens_at?->isFuture() => 'Registration opens ' . $this->rsvp_opens_at->timezone(self::TZ)->format('j M Y, H:i') . '.',
            $this->rsvp_closes_at?->isPast() => 'Registration closed ' . $this->rsvp_closes_at->timezone(self::TZ)->format('j M Y') . '.',
            default => 'Registration has not opened yet.',
        };
    }

    /** Seats held by paid, free and still-pending orders. */
    public function seatsTaken(): int
    {
        return $this->tickets()->whereIn('status', [EventTicket::STATUS_VALID, EventTicket::STATUS_RESERVED])->count();
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->seatsTaken());
    }

    public function effectivePrintFee(): float
    {
        if ($this->print_fee !== null) {
            return (float) $this->print_fee;
        }

        return (float) Setting::get('events.print_fee', self::DEFAULT_PRINT_FEE);
    }

    public function isFree(): bool
    {
        return (float) $this->ticketTypes->max('price') <= 0;
    }

    public function organiserName(): string
    {
        return $this->isPartner() && filled($this->partner_name) ? $this->partner_name : 'Livingstone Chamber of Commerce & Industry';
    }

    public function whenLabel(): string
    {
        $tz = self::TZ;
        $start = $this->starts_at?->copy()->timezone($tz);
        $end = $this->ends_at?->copy()->timezone($tz);

        if (! $start) {
            $d = $this->event_date;
            if (! $d) {
                return 'Date to be announced';
            }

            return $this->event_end_date && ! $this->event_end_date->isSameDay($d)
                ? $d->format('j M Y') . ' – ' . $this->event_end_date->format('j M Y')
                : $d->format('l, j F Y');
        }

        if (! $end) {
            return $start->format('l, j F Y · H:i');
        }

        return $start->isSameDay($end)
            ? $start->format('l, j F Y · H:i') . ' – ' . $end->format('H:i')
            : $start->format('j M Y, H:i') . ' – ' . $end->format('j M Y, H:i');
    }

    public function publicUrl(): string
    {
        return $this->isEvent() ? route('events.show', $this->slug) : route('news.show', $this->slug);
    }
}
