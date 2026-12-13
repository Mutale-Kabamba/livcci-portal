<?php

namespace App\Filament\Resources\ChamberEvents\Pages;

use App\Filament\Resources\ChamberEvents\ChamberEventResource;
use App\Models\ChamberEvent;
use App\Models\EventTicket;
use App\Services\Events\EventPaymentService;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

/**
 * Door screen for phones and tablets: scan a QR code with the camera (where the browser supports it)
 * or type the ticket code. Shows a large green / amber / red result with the attendee's name.
 */
class CheckInEvent extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ChamberEventResource::class;

    protected string $view = 'filament.admin.events.check-in';

    public string $code = '';

    /** @var array{ok: bool, state: string, message: string, name: ?string, type: ?string, code: ?string}|null */
    public ?array $result = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless($this->record instanceof ChamberEvent && $this->record->isChamber(), 404);
        abort_unless(Gate::allows('check_in_event', $this->record), 403);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Check-in · ' . $this->getRecord()->title;
    }

    public function check(?string $value = null): void
    {
        abort_unless(Gate::allows('check_in_event', $this->getRecord()), 403);

        $value = trim((string) ($value ?? $this->code));
        if ($value === '') {
            return;
        }

        $r = app(EventPaymentService::class)->checkIn($value, $this->getRecord(), auth()->user());
        $this->result = [
            'ok' => $r['ok'],
            'state' => $r['state'],
            'message' => $r['message'],
            'name' => $r['ticket']?->attendee_name,
            'type' => $r['ticket']?->ticketType?->name,
            'code' => $r['ticket']?->code,
            'business' => $r['ticket']?->order?->business?->company_name,
        ];
        $this->code = '';
        $this->dispatch('checked-in', ok: $r['ok']);
    }

    public function getCounts(): array
    {
        $event = $this->getRecord();
        $valid = $event->tickets()->where('status', EventTicket::STATUS_VALID);

        return [
            'in' => (clone $valid)->whereNotNull('checked_in_at')->count(),
            'total' => $valid->count(),
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [
            ChamberEventResource::getUrl('index') => 'Events',
            ChamberEventResource::getUrl('view', ['record' => $this->getRecord()]) => $this->getRecord()->title,
            'Check-in',
        ];
    }
}
