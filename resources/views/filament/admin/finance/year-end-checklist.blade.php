<ul style="display: grid; gap: .5rem; font-size: .875rem">
    @foreach ($checks as $c)
        <li style="display: flex; gap: .5rem; align-items: flex-start">
            <span style="font-weight: 700; color: {{ $c['ok'] ? 'rgb(22 163 74)' : ($c['blocking'] ? 'rgb(220 38 38)' : 'rgb(217 119 6)') }}">{{ $c['ok'] ? '✓' : ($c['blocking'] ? '✕' : '!') }}</span>
            <span>
                {{ $c['label'] }}
                @if (! $c['ok'] && $c['detail'])<br><span style="color: rgb(107 114 128)">{{ $c['detail'] }}{{ $c['blocking'] ? ' (must be fixed)' : '' }}</span>@endif
            </span>
        </li>
    @endforeach
</ul>
