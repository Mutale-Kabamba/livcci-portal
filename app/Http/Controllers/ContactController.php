<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiryConfirmationMail;
use App\Mail\ContactInquiryMail;
use App\Models\ContactMessage;
use App\Services\ChamberContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public const INBOX = 'livcci2019@gmail.com';

    public function show(ChamberContentService $chamber): Response
    {
        $hq = $chamber->section('about', 'headquarters', [
            'address' => 'Room 1, Old Civic Centre, Mosi-oa-Tunya Road, Livingstone',
            'postal' => 'PO Box 4037, Livingstone',
            'email' => self::INBOX,
            'phone' => '+260 977 105068 / +260 977 885959',
        ]);

        return Inertia::render('Contact', [
            'contact' => [
                'address' => $hq['address'] ?? null,
                'postal' => $hq['postal'] ?? null,
                'email' => $hq['email'] ?? self::INBOX,
                'phones' => collect(preg_split('/\s*[\/,;]\s*/', (string) ($hq['phone'] ?? '')))->filter()->values()->all(),
                'hours' => 'Monday – Friday, 08:00 – 17:00',
                'map_query' => 'Old Civic Centre, Mosi-oa-Tunya Road, Livingstone, Zambia',
            ],
            'subjects' => ContactMessage::SUBJECTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real visitors never see or fill this field.
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thank you. Your message has been sent to the Chamber secretariat.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', Rule::in(array_keys(ContactMessage::SUBJECTS))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $inquiry = ContactMessage::create($data + ['ip_address' => $request->ip()]);

        $inbox = (string) config('mail.contact_inbox', self::INBOX);

        try {
            Mail::to($inbox)->send(new ContactInquiryMail($inquiry));
        } catch (\Throwable $e) {
            // The message is saved for the admin inbox either way.
            Log::warning('Contact inquiry email failed', ['id' => $inquiry->id, 'error' => $e->getMessage()]);
        }

        try {
            Mail::to($inquiry->email)->send(new ContactInquiryConfirmationMail($inquiry));
        } catch (\Throwable $e) {
            Log::warning('Contact confirmation email failed', ['id' => $inquiry->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', 'Thank you. Your message has been sent to the Chamber secretariat.');
    }
}
