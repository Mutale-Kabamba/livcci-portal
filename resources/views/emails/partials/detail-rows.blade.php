{{-- Centered stacked detail items: small uppercase heading on top, bold value below. --}}
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">
    @foreach ($rows as $row)
        @continue(empty($row['value']))
        <tr>
            <td align="center" style="padding:10px 8px;{{ ! $loop->last ? 'border-bottom:1px solid #eef2f6;' : '' }}text-align:center;">
                <p style="margin:0 0 3px 0;font-size:11px;font-weight:700;letter-spacing:0.9px;text-transform:uppercase;color:#64748b;line-height:1.3;">{{ $row['label'] }}</p>
                <p style="margin:0;font-size:{{ $row['large'] ?? false ? '20px' : '15px' }};font-weight:{{ $row['large'] ?? false ? '800' : '700' }};color:{{ $row['color'] ?? '#111827' }};line-height:1.4;">
                    @if (!empty($row['href']))
                        <a href="{{ $row['href'] }}" style="color:{{ $row['color'] ?? '#1876C3' }};text-decoration:none;font-weight:700;">{{ $row['value'] }}</a>
                    @else
                        {{ $row['value'] }}
                    @endif
                </p>
            </td>
        </tr>
    @endforeach
</table>
