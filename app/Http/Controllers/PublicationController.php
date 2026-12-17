<?php

namespace App\Http\Controllers;

use App\Models\PortalDocument;
use App\Support\PublicFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public Publications page: chamber documents an admin has marked "Show on public website".
 */
class PublicationController extends Controller
{
    public function index(): Response
    {
        $disk = Storage::disk('public');

        $documents = PortalDocument::query()
            ->where('scope', 'chamber')
            ->where('show_on_website', true)
            ->orderByDesc('document_date')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (PortalDocument $d) => empty(array_filter((array) $d->eligible_tier_ids)))
            ->map(function (PortalDocument $d) use ($disk) {
                $path = (string) $d->file_path;
                $exists = $path !== '' && ! str_starts_with($path, 'http') && $disk->exists($path);

                return [
                    'id' => $d->id,
                    'title' => $d->title,
                    'description' => $d->description,
                    'category' => $d->category,
                    'date' => ($d->document_date ?? $d->created_at)?->format('j M Y'),
                    'year' => ($d->document_date ?? $d->created_at)?->format('Y'),
                    'url' => PublicFile::url($path),
                    'type' => strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: 'File'),
                    'size' => $exists ? $this->humanSize($disk->size($path)) : null,
                ];
            })
            ->values();

        return Inertia::render('Publications', [
            'documents' => $documents,
        ]);
    }

    private function humanSize(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
