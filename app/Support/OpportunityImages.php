<?php

namespace App\Support;

use Thinker\JobModule\Models\JobListing;

/** Cover pictures for opportunities: the uploaded one, else a standard photo for the type. */
class OpportunityImages
{
    public const DISK = 'public';

    private const PHOTO = 'https://images.unsplash.com/photo-%s?auto=format&fit=crop&w=1200&q=70';

    private const INTERVIEW = '1551836022-d5d88e9218df';   // interview at a desk
    private const LODGE = '1566073771259-6a8506099945';       // lodge and pool
    private const HANDSHAKE = '1521791136064-7986c2920216';   // handshake
    private const TEAM = '1522202176988-66273c2fd55f';        // young team at work
    private const STUDENTS = '1531545514256-b1400bc00f31';    // students together
    private const CONFERENCE = '1540575467063-178a50c2df87';  // conference audience
    private const PAPERWORK = '1554224155-6726b3ff858f';      // paperwork
    private const MEETING = '1517048676732-d65bc937f952';     // meeting table

    /** Opportunity type => photos; a listing always gets the same one, neighbours usually differ. */
    private const BY_TYPE = [
        'job' => [self::INTERVIEW, self::LODGE, self::HANDSHAKE],
        'internship' => [self::TEAM, self::STUDENTS],
        'graduate_program' => [self::TEAM, self::STUDENTS],
        'scholarship' => [self::STUDENTS, self::TEAM],
        'fellowship' => [self::STUDENTS, self::TEAM],
        'training' => [self::CONFERENCE, self::MEETING],
        'event' => [self::CONFERENCE, self::MEETING],
        'tender' => [self::PAPERWORK, self::HANDSHAKE],
        'grant' => [self::PAPERWORK, self::HANDSHAKE],
        'consultancy' => [self::PAPERWORK, self::MEETING],
        'other' => [self::MEETING, self::HANDSHAKE],
    ];

    public static function url(JobListing $listing): string
    {
        return PublicFile::url($listing->image_path) ?? self::fallback($listing->opportunity_type, (int) $listing->getKey());
    }

    public static function isFallback(JobListing $listing): bool
    {
        return blank($listing->image_path);
    }

    public static function fallback(?string $type, int $seed = 0): string
    {
        $pool = self::BY_TYPE[$type] ?? self::BY_TYPE['other'];

        return sprintf(self::PHOTO, $pool[$seed % count($pool)]);
    }
}
