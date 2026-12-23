<?php

namespace Tests\Feature;

use App\Models\BusinessDocument;
use App\Services\DocumentVerification\DocumentVerifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Create a tiny real PDF file containing the given plain ASCII text (no external deps). */
    private function makePdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 50 750 Td ({$escaped}) Tj ET";
        $objects = [
            "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
            "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
            "3 0 obj << /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >> endobj\n",
            "4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
            "5 0 obj << /Length " . strlen($stream) . " >> stream\n{$stream}\nendstream endobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        $path = tempnam(sys_get_temp_dir(), 'livcci_pdf_') . '.pdf';
        file_put_contents($path, $pdf);

        return $path;
    }

    public function test_pacra_incorporation_certificate_checks(): void
    {
        $verifier = new DocumentVerifier();
        $pdf = $this->makePdf('CF45 Companies Registration No. 120259990001 Serial No. 1234567 Republic Of Zambia The Companies Act, 2017 CERTIFICATE OF INCORPORATION This is to certify that ACME TEST LIMITED is on and from the 10th day of January 2025 incorporated');

        try {
            $ok = $verifier->verifyFile('pacra_incorporation_certificate', $pdf, 'inc.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'pacra_reg_no' => '120259990001',
            ]);
            $this->assertSame(BusinessDocument::CHECK_PASSED, $ok['status']);
            $this->assertSame('120259990001', $ok['extracted']['pacra_reg_no']);

            $mismatch = $verifier->verifyFile('pacra_incorporation_certificate', $pdf, 'inc.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'pacra_reg_no' => '120250009999',
            ]);
            $this->assertSame(BusinessDocument::CHECK_FAILED, $mismatch['status']);
            $this->assertStringContainsString('mismatch', implode(' ', $mismatch['notes']));
        } finally {
            @unlink($pdf);
        }
    }

    public function test_zra_tcc_detects_valid_and_expired_certificates(): void
    {
        $verifier = new DocumentVerifier();
        $pdf = $this->makePdf('Zambia Revenue Authority General Tax Clearance Certificate TPIN: 2001234567 Taxpayer Name: ACME TEST LIMITED Certificate Number: 9988776655 SECTION 81 B CAP 323 This certificate is valid up to 31/12/2026.');

        try {
            Carbon::setTestNow('2026-12-21');
            $valid = $verifier->verifyFile('zra_tax_clearance', $pdf, 'tcc.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'tpin' => '2001234567',
            ]);
            $this->assertSame(BusinessDocument::CHECK_PASSED, $valid['status']);
            $this->assertSame('2026-12-31', $valid['expires_at']);

            Carbon::setTestNow('2027-01-05');
            $expired = $verifier->verifyFile('zra_tax_clearance', $pdf, 'tcc.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'tpin' => '2001234567',
            ]);
            $this->assertSame(BusinessDocument::CHECK_FAILED, $expired['status']);
            $this->assertStringContainsString('expired', strtolower(implode(' ', $expired['notes'])));
        } finally {
            @unlink($pdf);
        }
    }

    public function test_zra_tpin_certificate_detects_tpin_mismatch(): void
    {
        $verifier = new DocumentVerifier();
        $pdf = $this->makePdf('Zambia Revenue Authority TAXPAYER IDENTIFICATION NUMBER REGISTRATION CERTIFICATE Identity No./ NRC : 120259990001 TPIN : 2001234567 Taxpayer Name : ACME TEST LIMITED Issue date : 14 Oct 2026');

        try {
            $ok = $verifier->verifyFile('tpin_certificate', $pdf, 'tpin.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'tpin' => '2001234567',
                'pacra_reg_no' => '120259990001',
            ]);
            $this->assertSame(BusinessDocument::CHECK_PASSED, $ok['status']);

            $bad = $verifier->verifyFile('tpin_certificate', $pdf, 'tpin.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'tpin' => '2009999999',
            ]);
            $this->assertSame(BusinessDocument::CHECK_FAILED, $bad['status']);
        } finally {
            @unlink($pdf);
        }
    }

    public function test_napsa_certificate_includes_verify_url_and_checks_expiry(): void
    {
        $verifier = new DocumentVerifier();
        $pdf = $this->makePdf('NATIONAL PENSION SCHEME AUTHORITY COMPLIANCE CERTIFICATE Employer Account Number: 6743593 Certificate Number: C9TEST1234567890 This compliance certificate is issued to ACME TEST LIMITED without any alterations and is valid till 17th March 2027 icare.napsa.co.zm');

        try {
            Carbon::setTestNow('2026-12-21');
            $ok = $verifier->verifyFile('napsa_certificate', $pdf, 'napsa.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'napsa_reg_number' => '6743593',
            ]);
            $this->assertSame(BusinessDocument::CHECK_PASSED, $ok['status']);
            $this->assertSame(DocumentVerifier::NAPSA_VERIFY_URL, $ok['verify_url']);
            $this->assertSame('2027-03-17', $ok['expires_at']);
        } finally {
            @unlink($pdf);
        }
    }

    public function test_pacra_printout_warns_when_old_and_flags_wrong_type(): void
    {
        $verifier = new DocumentVerifier();
        $oldPdf = $this->makePdf('Patents and Companies Registration Agency Computer Printout - Local Company ACME TEST LIMITED Registration Number 120259990001 Printed On: 01/01/2025');

        try {
            Carbon::setTestNow('2026-12-21');
            $warn = $verifier->verifyFile('pacra_form3', $oldPdf, 'printout.pdf', [
                'company_name' => 'ACME TEST LIMITED',
                'pacra_reg_no' => '120259990001',
            ]);
            $this->assertSame(BusinessDocument::CHECK_WARNING, $warn['status']);

            $wrong = $verifier->verifyFile('zra_tax_clearance', $oldPdf, 'wrong.pdf', []);
            $this->assertSame(BusinessDocument::CHECK_FAILED, $wrong['status']);
        } finally {
            @unlink($oldPdf);
        }
    }

    public function test_check_document_endpoint_returns_instant_feedback(): void
    {
        $pdfPath = $this->makePdf('Zambia Revenue Authority General Tax Clearance Certificate TPIN: 2001234567 Taxpayer Name: ACME TEST LIMITED Certificate Number: 9988776655 SECTION 81 B CAP 323 This certificate is valid up to 31/12/2026.');

        try {
            Carbon::setTestNow('2026-12-21');
            $file = new UploadedFile($pdfPath, 'tcc.pdf', 'application/pdf', null, true);

            $response = $this->post(route('application.check-document'), [
                'document_type' => 'zra_tax_clearance',
                'file' => $file,
                'company_name' => 'ACME TEST LIMITED',
                'tpin' => '2001234567',
            ], ['Accept' => 'application/json']);

            $response->assertOk()
                ->assertJsonPath('status', BusinessDocument::CHECK_PASSED)
                ->assertJsonPath('expires_at', '2026-12-31');
        } finally {
            @unlink($pdfPath);
        }
    }
}
