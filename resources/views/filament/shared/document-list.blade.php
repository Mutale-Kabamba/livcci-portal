@php
    /** @var \App\Models\BusinessProfile $record */
    $record = $getRecord();
    $items = $record->documentItems();
    $missing = collect($items)->where('url', null)->count();
@endphp

<div class="liv-docs">
    @if ($missing > 0)
        <p class="liv-docs-warning">{{ $missing }} required {{ \Illuminate\Support\Str::plural('document', $missing) }} not uploaded.</p>
    @endif

    <ul class="liv-docs-grid">
        @foreach ($items as $doc)
            <li>
                @if ($doc['url'])
                    <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="liv-doc-tile">
                        <span class="liv-doc-ext liv-doc-ext--{{ in_array($doc['ext'], ['PDF'], true) ? 'pdf' : (in_array($doc['ext'], ['JPG', 'JPEG', 'PNG', 'WEBP'], true) ? 'img' : 'doc') }}">{{ $doc['ext'] ?: 'FILE' }}</span>
                        <span class="liv-doc-name">{{ $doc['label'] }}</span>
                        <span class="liv-doc-open">Open
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M11 3a1 1 0 100 2h2.6l-6.3 6.3a1 1 0 101.4 1.4L15 6.4V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z"/><path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z"/></svg>
                        </span>
                    </a>
                @else
                    <div class="liv-doc-tile is-missing">
                        <span class="liv-doc-ext">—</span>
                        <span class="liv-doc-name">{{ $doc['label'] }}</span>
                        <span class="liv-doc-open">Not uploaded</span>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
