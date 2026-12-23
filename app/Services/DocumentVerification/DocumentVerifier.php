<?php

namespace App\Services\DocumentVerification;

use App\Models\BusinessDocument;
use App\Models\BusinessProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

/**
 * Automated local verification for standard Zambian business documents
 * (PACRA Certificate of Incorporation, PACRA Computer Printout, ZRA TCC,
 * ZRA TPIN Certificate, NAPSA Compliance Certificate, and NRC).
 *
 * Uses local PDF text extraction (no external API keys). Flags issues for
 * staff review and gives members instant feedback before they submit.
 */
class DocumentVerifier
{
    public const STATUS_PASSED = BusinessDocument::CHECK_PASSED;
    public const STATUS_WARNING = BusinessDocument::CHECK_WARNING;
    public const STATUS_FAILED = BusinessDocument::CHECK_FAILED;
    public const STATUS_MANUAL = BusinessDocument::CHECK_MANUAL;

    public const NAPSA_VERIFY_URL = 'https://icare.napsa.co.zm/compliance/verify';

    /**
     * Check an already-stored BusinessDocument and persist the result.
     */
    public function verifyDocument(BusinessDocument $document, ?BusinessProfile $profile = null): BusinessDocument
    {
        $profile ??= $document->business;
        $fullPath = \App\Support\PrivateFiles::localPath($document->path) ?? Storage::disk(\App\Support\PrivateFiles::disk())->path($document->path);

        $context = $profile ? [
            'company_name' => $profile->company_name,
            'tpin' => $profile->tpin,
            'pacra_reg_no' => $profile->pacra_reg_no,
            'business_reg_number' => $profile->business_reg_number,
            'napsa_reg_number' => $profile->napsa_reg_number,
            'owner_director_name' => $profile->owner_director_name,
        ] : [];

        $result = $this->verifyFile($document->document_type, $fullPath, $document->original_name ?? basename($document->path), $context);

        $document->forceFill([
            'check_status' => $result['status'],
            'extracted_data' => $result['extracted'],
            'check_notes' => $result['notes'],
            'expires_at' => $result['expires_at'],
            'checked_at' => now(),
        ])->save();

        return $document->fresh();
    }

    /**
     * Verify a file (temporary upload or stored file) against expected template rules and form context.
     *
     * @param  array<string, mixed>  $context
     * @return array{status: string, label: string, notes: list<string>, extracted: array<string, mixed>, expires_at: ?string, verify_url: ?string}
     */
    public function verifyFile(string $documentType, string $absolutePath, string $originalName = '', array $context = []): array
    {
        if (! is_file($absolutePath) || filesize($absolutePath) === 0) {
            return $this->result(self::STATUS_FAILED, ['The uploaded file is empty or could not be read.']);
        }

        $ext = strtolower(pathinfo($originalName ?: $absolutePath, PATHINFO_EXTENSION));
        $isPdf = $ext === 'pdf' || str_starts_with((string) @file_get_contents($absolutePath, false, null, 0, 5), '%PDF-');

        if (! $isPdf) {
            return $this->checkImageUpload($documentType, $absolutePath);
        }

        $text = $this->extractPdfText($absolutePath);
        $normalized = $this->normalizeText($text);

        if (mb_strlen($normalized) < 40) {
            if ($documentType === 'id_document') {
                return $this->result(
                    self::STATUS_MANUAL,
                    ['Scanned ID detected (no text layer). Staff will review this copy manually — please make sure both front and back are clear and readable.'],
                );
            }

            return $this->result(
                self::STATUS_WARNING,
                ['This PDF appears to be a scanned image without selectable text. Staff will review it manually — uploading the original digital PDF gives faster verification.'],
            );
        }

        return match ($documentType) {
            'pacra_incorporation_certificate' => $this->checkPacraIncorporation($normalized, $context),
            'zra_tax_clearance' => $this->checkZraTcc($normalized, $context),
            'tpin_certificate' => $this->checkZraTpin($normalized, $context),
            'pacra_form3' => $this->checkPacraPrintout($normalized, $context),
            'napsa_certificate' => $this->checkNapsaCertificate($normalized, $context),
            'id_document' => $this->checkIdDocumentText($normalized, $context),
            default => $this->result(self::STATUS_MANUAL, ['PDF is readable and ready for staff review.']),
        };
    }

    /** @return array{status: string, label: string, notes: list<string>, extracted: array<string, mixed>, expires_at: ?string, verify_url: ?string} */
    private function checkImageUpload(string $documentType, string $absolutePath): array
    {
        $info = @getimagesize($absolutePath);
        if (! $info) {
            return $this->result(self::STATUS_FAILED, ['The uploaded image appears corrupted or unreadable. Please re-upload a clear JPG, PNG, or PDF.']);
        }

        [$w, $h] = $info;
        if ($w < 400 || $h < 250) {
            return $this->result(self::STATUS_WARNING, ["Image resolution is low ({$w}×{$h}px) and may be hard to read. Please upload a clearer scan or photo."]);
        }

        $note = $documentType === 'id_document'
            ? 'Clear ID image received. Staff will verify the details manually.'
            : 'Image received. For automatic verification, upload the original PDF if you have it; otherwise staff will review this image manually.';

        return $this->result(self::STATUS_MANUAL, [$note], ['image_dimensions' => "{$w}x{$h}"]);
    }

    private function checkPacraIncorporation(string $text, array $context): array
    {
        $notes = [];
        $extracted = [];
        $status = self::STATUS_PASSED;

        $isPacra = $this->hasAny($text, ['certificate of incorporation', 'companies act, 2017', 'pacra.org.zm', 'cf45']);
        if (! $isPacra) {
            return $this->result(
                self::STATUS_FAILED,
                ['This does not look like a PACRA Certificate of Incorporation. Please check that you uploaded the right document.'],
            );
        }

        if (preg_match('/companies\s+registration\s+no\.?\s*:?\s*(\d{8,14})/i', $text, $m)) {
            $extracted['pacra_reg_no'] = $m[1];
            $status = $this->compareValue($extracted['pacra_reg_no'], $context['pacra_reg_no'] ?? null, 'PACRA registration number', $notes, $status, digitsOnly: true);
        } else {
            $notes[] = 'Could not read the Companies Registration No. from the certificate.';
            $status = $this->escalate($status, self::STATUS_WARNING);
        }

        if (preg_match('/serial\s+no\.?\s*:?\s*(\d+)/i', $text, $m)) {
            $extracted['serial_no'] = $m[1];
        }

        if (preg_match('/this\s+is\s+to\s+certify\s+that\s+(.+?)\s+is\s+on\s+and\s+from/i', $text, $m)) {
            $extracted['company_name'] = trim($m[1]);
            $status = $this->compareCompanyName($extracted['company_name'], $context['company_name'] ?? null, $notes, $status);
        }

        if (preg_match('/on\s+and\s+from\s+the\s+(\d{1,2}(?:st|nd|rd|th)?\s+day\s+of\s+[A-Za-z]+\s+\d{4})/i', $text, $m)) {
            $extracted['incorporated_on'] = trim($m[1]);
        }

        if ($notes === []) {
            $notes[] = 'PACRA Certificate of Incorporation recognized and matches your details.';
        }

        return $this->result($status, $notes, $extracted);
    }

    private function checkZraTcc(string $text, array $context): array
    {
        $notes = [];
        $extracted = [];
        $expiresAt = null;
        $status = self::STATUS_PASSED;

        $isTcc = $this->hasAny($text, ['tax clearance certificate', 'zambia revenue authority', 'section 81', 'zra.org.zm']);
        if (! $isTcc || ! str_contains(strtolower($text), 'clearance')) {
            return $this->result(
                self::STATUS_FAILED,
                ['This does not look like a ZRA Tax Clearance Certificate. Please check that you uploaded the right document.'],
            );
        }

        if (preg_match('/\bTPIN\s*:?\s*(\d{10})\b/i', $text, $m) || preg_match('/\b(\d{10})\b/', $text, $m)) {
            $extracted['tpin'] = $m[1];
            $status = $this->compareValue($extracted['tpin'], $context['tpin'] ?? null, 'TPIN', $notes, $status, digitsOnly: true);
        } else {
            $notes[] = 'Could not read the 10-digit TPIN from this Tax Clearance Certificate.';
            $status = $this->escalate($status, self::STATUS_WARNING);
        }

        if (preg_match('/certificate\s+number\s*:?\s*(\d{6,14})/i', $text, $m)) {
            $extracted['certificate_number'] = $m[1];
        }

        if (preg_match('/taxpayer\s+name\s*:?\s*(.+?)(?:physical\s+address|province|email|date|certificate|re:)/i', $text, $m)) {
            $candidate = trim(preg_replace('/\s+/', ' ', $m[1]));
            if ($candidate !== '' && ! preg_match('/^jurisdiction/i', $candidate)) {
                $extracted['company_name'] = $candidate;
                $status = $this->compareCompanyName($candidate, $context['company_name'] ?? null, $notes, $status);
            }
        } elseif (preg_match('/certify\s+that\s+(.+?)\s+trading\s+as/i', $text, $m)) {
            $extracted['company_name'] = trim($m[1]);
            $status = $this->compareCompanyName($extracted['company_name'], $context['company_name'] ?? null, $notes, $status);
        }

        if (preg_match('/valid\s+up\s+to\s+(\d{1,2}\/\d{1,2}\/\d{4})/i', $text, $m)) {
            $date = $this->parseDate($m[1], 'd/m/Y');
            if ($date) {
                $expiresAt = $date->toDateString();
                $extracted['valid_until'] = $date->format('d M Y');
                if ($date->endOfDay()->isPast()) {
                    $notes[] = "This Tax Clearance Certificate expired on {$date->format('d M Y')}. Please upload a valid current TCC.";
                    $status = $this->escalate($status, self::STATUS_FAILED);
                } else {
                    $notes[] = "Valid until {$date->format('d M Y')}.";
                }
            }
        } else {
            $notes[] = 'Could not read the validity/expiry date from this TCC.';
            $status = $this->escalate($status, self::STATUS_WARNING);
        }

        return $this->result($status, $notes, $extracted, $expiresAt);
    }

    private function checkZraTpin(string $text, array $context): array
    {
        $notes = [];
        $extracted = [];
        $status = self::STATUS_PASSED;

        $isTpinCert = $this->hasAny($text, ['taxpayer identification number registration certificate', 'taxpayer identification number', 'zambia revenue authority']);
        if (! $isTpinCert) {
            return $this->result(
                self::STATUS_FAILED,
                ['This does not look like a ZRA TPIN Registration Certificate. Please check that you uploaded the right document.'],
            );
        }

        if (preg_match('/\bTPIN\s*:?\s*(\d{10})\b/i', $text, $m)) {
            $extracted['tpin'] = $m[1];
            $status = $this->compareValue($extracted['tpin'], $context['tpin'] ?? null, 'TPIN', $notes, $status, digitsOnly: true);
        } elseif (preg_match('/\b(2\d{9}|1\d{9})\b/', $text, $m)) {
            $extracted['tpin'] = $m[1];
            $status = $this->compareValue($extracted['tpin'], $context['tpin'] ?? null, 'TPIN', $notes, $status, digitsOnly: true);
        } else {
            $notes[] = 'Could not read the 10-digit TPIN from this certificate.';
            $status = $this->escalate($status, self::STATUS_WARNING);
        }

        if (preg_match('/identity\s+no\.?\s*\/?\s*nrc\s*:?\s*([A-Z0-9\/]+)/i', $text, $m)) {
            $extracted['identity_no'] = trim($m[1]);
            $expectedReg = $context['pacra_reg_no'] ?? null;
            if ($expectedReg && ctype_digit($extracted['identity_no'])) {
                $status = $this->compareValue($extracted['identity_no'], $expectedReg, 'PACRA registration number', $notes, $status, digitsOnly: true);
            }
        }

        if (preg_match('/taxpayer\s+name\s*:?\s*(.+?)(?:trading\s+as|physical\s+address|postal\s+address|tpin\s+jurisdiction)/i', $text, $m)) {
            $candidate = trim($m[1]);
            if ($candidate !== '' && ! preg_match('/^[:\s]+$/', $candidate)) {
                $extracted['company_name'] = $candidate;
                $status = $this->compareCompanyName($candidate, $context['company_name'] ?? null, $notes, $status);
            }
        }

        if (preg_match('/issue\s+date\s*:?\s*(\d{1,2}\s+[A-Za-z]+\s+\d{4})/i', $text, $m)) {
            $extracted['issue_date'] = trim($m[1]);
        }

        if ($notes === []) {
            $notes[] = 'ZRA TPIN Certificate recognized and matches your details.';
        }

        return $this->result($status, $notes, $extracted);
    }

    private function checkPacraPrintout(string $text, array $context): array
    {
        $notes = [];
        $extracted = [];
        $status = self::STATUS_PASSED;

        $isPrintout = $this->hasAny($text, ['computer printout', 'patents and companies registration agency', 'form 3', 'annual return']);
        if (! $isPrintout) {
            return $this->result(
                self::STATUS_FAILED,
                ['This does not look like a PACRA Computer Printout, Form 3, or Annual Return. Please check that you uploaded the right document.'],
            );
        }

        if (preg_match('/registration\s+number\s*:?\s*(\d{8,14})/i', $text, $m)) {
            $extracted['pacra_reg_no'] = $m[1];
            $status = $this->compareValue($extracted['pacra_reg_no'], $context['pacra_reg_no'] ?? null, 'PACRA registration number', $notes, $status, digitsOnly: true);
        }

        if (preg_match('/printed\s+on\s*:?\s*(\d{1,2}\/\d{1,2}\/\d{4})/i', $text, $m)) {
            $date = $this->parseDate($m[1], 'd/m/Y');
            if ($date) {
                $extracted['printed_on'] = $date->format('d M Y');
                if ($date->lt(now()->subMonths(6))) {
                    $notes[] = "This PACRA printout is from {$date->format('d M Y')} (older than 6 months). Consider uploading a more recent copy.";
                    $status = $this->escalate($status, self::STATUS_WARNING);
                }
            }
        }

        // Red-flag status checks (ensure no struck-off / liquidation / receivership date is recorded).
        foreach ([
            'struck off/ceased' => '/struck\s+off\s*\/?\s*ceased\s+on\s*:?\s*(\d{1,2}[\/\s]+[A-Za-z0-9]+)/i',
            'liquidation' => '/company\s+liquidated\s+date\s*:?\s*(\d{1,2}[\/\s]+[A-Za-z0-9]+)/i',
            'receivership' => '/company\s+in\s+receivership\s+date\s*:?\s*(\d{1,2}[\/\s]+[A-Za-z0-9]+)/i',
        ] as $label => $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $notes[] = "Warning: PACRA printout shows a {$label} date ({$m[1]}).";
                $status = $this->escalate($status, self::STATUS_FAILED);
            }
        }

        if (filled($context['company_name'] ?? null) && ! $this->textContainsCompany($text, (string) $context['company_name'])) {
            $notes[] = "Could not find \"{$context['company_name']}\" on this PACRA printout — please double-check the business name.";
            $status = $this->escalate($status, self::STATUS_WARNING);
        }

        // Extract NRC numbers listed in the Directors/Shareholders table.
        if (preg_match_all('/\b(\d{6}\/\d{2}\/\d)\b/', $text, $matches)) {
            $extracted['director_nrcs'] = array_values(array_unique($matches[1]));
        }

        if ($notes === []) {
            $notes[] = 'PACRA Computer Printout recognized and matches your details.';
        }

        return $this->result($status, $notes, $extracted);
    }

    private function checkNapsaCertificate(string $text, array $context): array
    {
        $notes = [];
        $extracted = [];
        $expiresAt = null;
        $status = self::STATUS_PASSED;

        $isNapsa = $this->hasAny($text, ['national pension scheme authority', 'compliance certificate', 'napsa.co.zm']);
        if (! $isNapsa) {
            return $this->result(
                self::STATUS_FAILED,
                ['This does not look like a NAPSA Compliance Certificate. Please check that you uploaded the right document.'],
            );
        }

        if (preg_match('/employer\s+account\s+number\s*:?\s*(\d{5,12})/i', $text, $m)) {
            $extracted['napsa_reg_number'] = $m[1];
            $status = $this->compareValue($extracted['napsa_reg_number'], $context['napsa_reg_number'] ?? null, 'NAPSA Employer Account Number', $notes, $status, digitsOnly: true);
        }

        if (preg_match('/certificate\s+number\s*:?\s*([A-Z0-9]{10,40})/i', $text, $m)) {
            $extracted['certificate_number'] = $m[1];
        }

        if (preg_match('/issued\s+to\s+(.+?)\s+without\s+any\s+alterations/i', $text, $m)) {
            $extracted['company_name'] = trim($m[1]);
            $status = $this->compareCompanyName($extracted['company_name'], $context['company_name'] ?? null, $notes, $status);
        }

        if (preg_match('/valid\s+(?:till|until)\s+(\d{1,2}(?:st|nd|rd|th)?\s+[A-Za-z]+\s+\d{4})/i', $text, $m)) {
            $cleanDate = preg_replace('/(\d+)(st|nd|rd|th)\b/i', '$1', $m[1]);
            $date = $this->parseDate((string) $cleanDate, 'j F Y');
            if ($date) {
                $expiresAt = $date->toDateString();
                $extracted['valid_until'] = $date->format('d M Y');
                if ($date->endOfDay()->isPast()) {
                    $notes[] = "This NAPSA Compliance Certificate expired on {$date->format('d M Y')}. Please upload a valid current certificate.";
                    $status = $this->escalate($status, self::STATUS_FAILED);
                } else {
                    $notes[] = "Valid until {$date->format('d M Y')}.";
                }
            }
        } else {
            $notes[] = 'Could not read the validity/expiry date from this NAPSA certificate.';
            $status = $this->escalate($status, self::STATUS_WARNING);
        }

        return $this->result($status, $notes, $extracted, $expiresAt, self::NAPSA_VERIFY_URL);
    }

    private function checkIdDocumentText(string $text, array $context): array
    {
        $extracted = [];
        if (preg_match('/\b(\d{6}\/\d{2}\/\d)\b/', $text, $m)) {
            $extracted['nrc_number'] = $m[1];
        }
        if (preg_match('/\b(Z\d{8})\b/i', $text, $m)) {
            $extracted['card_no'] = strtoupper($m[1]);
        }

        if ($extracted !== []) {
            return $this->result(self::STATUS_PASSED, ['ID document recognized. Staff will confirm against the application.'], $extracted);
        }

        return $this->result(self::STATUS_MANUAL, ['ID document uploaded. Staff will review it manually.']);
    }

    private function extractPdfText(string $absolutePath): string
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);

            return (string) $pdf->getText();
        } catch (\Throwable) {
            return '';
        }
    }

    private function normalizeText(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /** @param list<string> $needles */
    private function hasAny(string $text, array $needles): bool
    {
        $lower = strtolower($text);
        foreach ($needles as $needle) {
            if (str_contains($lower, strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $notes */
    private function compareValue(string $actual, ?string $expected, string $label, array &$notes, string $status, bool $digitsOnly = false): string
    {
        if (blank($expected)) {
            return $status;
        }

        $a = $digitsOnly ? preg_replace('/\D/', '', $actual) : strtoupper(trim($actual));
        $e = $digitsOnly ? preg_replace('/\D/', '', $expected) : strtoupper(trim($expected));

        if ($a !== '' && $e !== '' && $a !== $e) {
            $notes[] = "{$label} mismatch: document shows {$actual}, form has {$expected}.";

            return $this->escalate($status, self::STATUS_FAILED);
        }

        return $status;
    }

    /** @param list<string> $notes */
    private function compareCompanyName(string $actual, ?string $expected, array &$notes, string $status): string
    {
        if (blank($expected)) {
            return $status;
        }

        $clean = fn (string $s): string => trim((string) preg_replace('/\b(LIMITED|LTD|PLC|ZAMBIA|THE)\b/i', '', strtoupper((string) preg_replace('/[^a-zA-Z0-9\s]/', ' ', $s))));
        $a = preg_replace('/\s+/', ' ', $clean($actual));
        $e = preg_replace('/\s+/', ' ', $clean($expected));

        if ($a === '' || $e === '') {
            return $status;
        }

        if ($a === $e || str_contains($a, $e) || str_contains($e, $a)) {
            return $status;
        }

        similar_text($a, $e, $percent);
        if ($percent < 70) {
            $notes[] = "Business name mismatch: document shows \"{$actual}\", form has \"{$expected}\".";

            return $this->escalate($status, self::STATUS_WARNING);
        }

        return $status;
    }

    private function textContainsCompany(string $text, string $companyName): bool
    {
        $needle = trim((string) preg_replace('/\b(LIMITED|LTD|PLC)\b/i', '', $companyName));
        $needle = trim((string) preg_replace('/\s+/', ' ', $needle));

        return $needle === '' || stripos($text, $needle) !== false;
    }

    private function parseDate(string $value, string $format): ?Carbon
    {
        try {
            return Carbon::createFromFormat($format, trim($value));
        } catch (\Throwable) {
            try {
                return Carbon::parse($value);
            } catch (\Throwable) {
                return null;
            }
        }
    }

    private function escalate(string $current, string $next): string
    {
        $rank = [
            self::STATUS_PASSED => 0,
            self::STATUS_MANUAL => 1,
            self::STATUS_WARNING => 2,
            self::STATUS_FAILED => 3,
        ];

        return ($rank[$next] ?? 0) > ($rank[$current] ?? 0) ? $next : $current;
    }

    /**
     * @param  list<string>  $notes
     * @param  array<string, mixed>  $extracted
     * @return array{status: string, label: string, notes: list<string>, extracted: array<string, mixed>, expires_at: ?string, verify_url: ?string}
     */
    private function result(string $status, array $notes, array $extracted = [], ?string $expiresAt = null, ?string $verifyUrl = null): array
    {
        return [
            'status' => $status,
            'label' => BusinessDocument::CHECK_LABELS[$status] ?? 'Checked',
            'notes' => array_values($notes),
            'extracted' => $extracted,
            'expires_at' => $expiresAt,
            'verify_url' => $verifyUrl,
        ];
    }
}
