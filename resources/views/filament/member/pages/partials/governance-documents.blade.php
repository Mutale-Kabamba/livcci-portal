@if (! empty($documents))
    <x-filament::section>
        <x-slot name="heading">Governance Documents</x-slot>
        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            @foreach ($documents as $doc)
                <div style="font-size: 0.84rem;">
                    <a href="{{ $doc['url'] }}" target="_blank" style="font-weight: 700; color: #1876C3;">{{ $doc['title'] }} (PDF)</a>
                    <span style="color: #64748b;">: {{ $doc['description'] }}</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>
@endif
