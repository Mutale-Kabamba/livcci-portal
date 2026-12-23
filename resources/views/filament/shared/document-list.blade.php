@php
    /** @var \App\Models\BusinessProfile $record */
    $record = $getRecord();
    $items = $record->documentItems();
    $total = count($items);
    $missing = collect($items)->where('url', null)->count();
    $uploaded = $total - $missing;
    $user = auth()->user();
    $canUpload = $user && ($record->user_id === $user->id || \Illuminate\Support\Facades\Gate::forUser($user)->allows('manage_members'));
    $uploadUrl = route('profile.business.documents.upload', $record);
    $widgetId = 'liv-docs-' . $record->id;
@endphp

<div class="liv-docs" id="{{ $widgetId }}">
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

    <div id="{{ $widgetId }}-alert" style="display:none;margin-bottom:0.6rem;padding:0.6rem 0.85rem;border-radius:0.55rem;font-size:0.78rem;line-height:1.45;"></div>

    <ul class="liv-docs-list">
        @foreach ($items as $doc)
            <li>
                @if ($doc['url'])
                    @php
                        $checkStatus = $doc['check_status'] ?? 'pending';
                        $checkLabel = $doc['check_label'] ?? 'Not checked';
                        $checkNotes = (array) ($doc['check_notes'] ?? []);
                        $badgeStyle = match ($checkStatus) {
                            'passed' => 'background:#dcfce7;color:#166534;border:1px solid #86efac;',
                            'warning' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
                            'failed' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
                            'manual_review' => 'background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;',
                            default => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;',
                        };
                    @endphp
                    <div style="display:flex;flex-direction:column;gap:0.35rem;">
                        <div class="liv-doc-row" style="cursor:default;">
                            <span class="liv-doc-ext liv-doc-ext--{{ in_array($doc['ext'], ['PDF'], true) ? 'pdf' : (in_array($doc['ext'], ['JPG', 'JPEG', 'PNG', 'WEBP'], true) ? 'img' : 'doc') }}">{{ $doc['ext'] ?: 'FILE' }}</span>
                            <span class="liv-doc-body">
                                <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="liv-doc-name" style="text-decoration:none;">{{ $doc['label'] }}</a>
                                @if ($checkStatus !== 'pending')
                                    <span style="display:inline-flex;align-items:center;gap:0.3rem;margin-top:0.2rem;padding:0.1rem 0.45rem;border-radius:9999px;font-size:0.65rem;font-weight:700;{{ $badgeStyle }}">
                                        {{ $checkLabel }}
                                        @if (! empty($doc['expires_at']))
                                            · exp {{ $doc['expires_at'] }}
                                        @endif
                                    </span>
                                @endif
                            </span>
                            <span style="display:inline-flex;align-items:center;gap:0.45rem;flex-shrink:0;">
                                @if ($canUpload)
                                    <label style="display:inline-flex;align-items:center;gap:0.25rem;padding:0.28rem 0.6rem;border-radius:0.45rem;font-size:0.72rem;font-weight:600;cursor:pointer;border:1px solid #cbd5e1;background:#fff;color:#475569;">
                                        <input type="file" accept=".pdf,.jpg,.jpeg,.png" style="display:none;" onchange="window.livcciUploadDoc(this, '{{ $uploadUrl }}', '{{ $doc['key'] }}', '{{ $widgetId }}')">
                                        Replace
                                    </label>
                                @endif
                                <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="liv-doc-status is-open" style="text-decoration:none;">Open
                                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M11 3a1 1 0 100 2h2.6l-6.3 6.3a1 1 0 101.4 1.4L15 6.4V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z"/><path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z"/></svg>
                                </a>
                            </span>
                        </div>
                        @if (! empty($checkNotes) || ! empty($doc['verify_url']))
                            <div style="margin:0 0 0.35rem 2.75rem;font-size:0.72rem;line-height:1.45;color:{{ $checkStatus === 'failed' ? '#991b1b' : ($checkStatus === 'warning' ? '#92400e' : '#475569') }};">
                                @foreach ($checkNotes as $note)
                                    <div>• {{ $note }}</div>
                                @endforeach
                                @if (! empty($doc['verify_url']))
                                    <div style="margin-top:0.15rem;">
                                        <a href="{{ $doc['verify_url'] }}" target="_blank" rel="noopener" style="color:#1876c3;font-weight:600;text-decoration:underline;">
                                            Verify on official portal ↗
                                        </a>
                                        @if (! empty($doc['extracted_data']['certificate_number']))
                                            <span style="color:#64748b;"> · Cert #{{ $doc['extracted_data']['certificate_number'] }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @else
                    <div class="liv-doc-row is-missing">
                        <span class="liv-doc-ext liv-doc-ext--missing">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5.5 2.75h6l3.75 3.75v10.75H5.5z" stroke-linejoin="round"/><path d="M11.25 2.75V6.5H15" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="liv-doc-body">
                            @if (! empty($doc['options_map']))
                                <span class="liv-doc-name">Any one of{{ $canUpload ? ' (click to upload)' : '' }}</span>
                                <span class="liv-doc-options">
                                    @foreach ($doc['options_map'] as $optKey => $optLabel)
                                        @if ($canUpload)
                                            <label style="cursor:pointer;border:1px dashed #93c5fd;background:#eff6ff;color:#1d4ed8;">
                                                <input type="file" accept=".pdf,.jpg,.jpeg,.png" style="display:none;" onchange="window.livcciUploadDoc(this, '{{ $uploadUrl }}', '{{ $optKey }}', '{{ $widgetId }}')">
                                                ↑ {{ $optLabel }}
                                            </label>
                                        @else
                                            <span>{{ $optLabel }}</span>
                                        @endif
                                    @endforeach
                                </span>
                            @elseif (! empty($doc['options']))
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
                        <span style="display:inline-flex;align-items:center;gap:0.45rem;flex-shrink:0;">
                            @if ($canUpload && empty($doc['options_map']))
                                <label style="display:inline-flex;align-items:center;gap:0.25rem;padding:0.3rem 0.65rem;border-radius:0.45rem;font-size:0.72rem;font-weight:700;cursor:pointer;border:1px solid #1876c3;background:#1876c3;color:#ffffff;">
                                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" style="display:none;" onchange="window.livcciUploadDoc(this, '{{ $uploadUrl }}', '{{ $doc['key'] }}', '{{ $widgetId }}')">
                                    Upload
                                </label>
                            @else
                                <span class="liv-doc-status is-missing">Missing</span>
                            @endif
                        </span>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>

@if ($canUpload)
    @once
        <script>
        window.livcciUploadDoc = async function (input, url, type, widgetId) {
            const file = input?.files?.[0];
            if (!file) return;
            input.value = '';

            const box = document.getElementById(widgetId + '-alert');
            const showAlert = (msg, status) => {
                if (!box) return;
                const styles = {
                    info: 'background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;',
                    passed: 'background:#dcfce7;color:#166534;border:1px solid #86efac;',
                    warning: 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
                    failed: 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
                    manual_review: 'background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;',
                };
                box.setAttribute('style', 'display:block;margin-bottom:0.6rem;padding:0.6rem 0.85rem;border-radius:0.55rem;font-size:0.78rem;line-height:1.45;' + (styles[status] || styles.info));
                box.innerText = msg;
            };

            if (file.size > 10 * 1024 * 1024) {
                showAlert('File is larger than 10 MB. Please choose a smaller PDF, JPG, or PNG.', 'failed');
                return;
            }

            showAlert('Uploading and checking ' + file.name + '…', 'info');

            const fd = new FormData();
            fd.append('document_type', type);
            fd.append('file', file);

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    const errMsg = data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Upload failed. Please try again.';
                    showAlert(errMsg, 'failed');
                    return;
                }

                const doc = data.document || {};
                const notes = Array.isArray(doc.check_notes) && doc.check_notes.length ? ' — ' + doc.check_notes.join(' ') : '';
                showAlert((doc.label || 'Document') + ': ' + (doc.check_label || 'Uploaded') + notes, doc.check_status || 'passed');

                setTimeout(() => window.location.reload(), doc.check_status === 'passed' ? 900 : 2200);
            } catch (err) {
                showAlert('Upload failed: ' + (err?.message || 'Unexpected error'), 'failed');
            }
        };
        </script>
    @endonce
@endif
