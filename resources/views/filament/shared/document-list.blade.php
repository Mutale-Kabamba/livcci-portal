@php
    /** @var \App\Models\BusinessProfile $record */
    $record = $getRecord();
    $items = $record->documentItems();
    $total = count($items);
    $missing = collect($items)->where('url', null)->count();
    $uploaded = $total - $missing;
@endphp

<div class="liv-docs">
    @if ($total > 0)
        <div class="liv-docs-summary {{ $missing > 0 ? 'is-incomplete' : 'is-complete' }}">
            <span>
                @if ($missing > 0)
                    {{ $missing }} required {{ \Illuminate\Support\Str::plural('document', $missing) }} missing
                @else
                    All documents uploaded
                @endif
            </span>
            <span class="liv-docs-count">{{ $uploaded }} / {{ $total }}</span>
        </div>
    @endif

    <ul class="liv-docs-list">
        @foreach ($items as $doc)
            <li>
                @if ($doc['url'])
                    <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="liv-doc-row">
                        <span class="liv-doc-ext liv-doc-ext--{{ in_array($doc['ext'], ['PDF'], true) ? 'pdf' : (in_array($doc['ext'], ['JPG', 'JPEG', 'PNG', 'WEBP'], true) ? 'img' : 'doc') }}">{{ $doc['ext'] ?: 'FILE' }}</span>
                        <span class="liv-doc-body">
                            <span class="liv-doc-name">{{ $doc['label'] }}</span>
                        </span>
                        <span class="liv-doc-status is-open">Open
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M11 3a1 1 0 100 2h2.6l-6.3 6.3a1 1 0 101.4 1.4L15 6.4V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z"/><path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z"/></svg>
                        </span>
                    </a>
                @else
                    <div class="liv-doc-row is-missing">
                        <span class="liv-doc-ext liv-doc-ext--missing">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5.5 2.75h6l3.75 3.75v10.75H5.5z" stroke-linejoin="round"/><path d="M11.25 2.75V6.5H15" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="liv-doc-body">
                            @if (! empty($doc['options']))
                                <span class="liv-doc-name">Any one of</span>
                                <span class="liv-doc-options">
                                    @foreach ($doc['options'] as $option)
                                        <span>{{ $option }}</span>
                                    @endforeach
                                </span>
                            @else
                                <span class="liv-doc-name">{{ $doc['label'] }}</span>
                            @endif
                        </span>
                        <span class="liv-doc-status is-missing">Missing</span>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
