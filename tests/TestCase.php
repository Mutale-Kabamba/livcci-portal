<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never write receipts, documents or uploads into the real storage folders: generated test
        // files share names (receipts/profile-1-payment-1.pdf) with real members' files.
        Storage::fake('local');
        Storage::fake('public');
    }
}
