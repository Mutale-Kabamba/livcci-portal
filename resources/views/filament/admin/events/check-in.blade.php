@php
    $counts = $this->getCounts();
    $tone = match ($result['state'] ?? null) {
        'checked_in' => 'ok',
        'already' => 'warn',
        null => null,
        default => 'bad',
    };
@endphp
<x-filament-panels::page>
    <div class="livcci-checkin" x-data="livcciCheckIn()" x-on:checked-in.window="flash($event.detail.ok)">
        <div class="livcci-checkin__bar">
            <div>
                <p class="livcci-checkin__count"><strong>{{ number_format($counts['in']) }}</strong> / {{ number_format($counts['total']) }}</p>
                <p class="livcci-checkin__muted">checked in</p>
            </div>
            <div class="livcci-checkin__muted" style="text-align:right">
                {{ $this->getRecord()->whenLabel() }}<br>{{ $this->getRecord()->venue }}
            </div>
        </div>

        <form wire:submit="check" class="livcci-checkin__form">
            <input type="text" wire:model="code" x-ref="code" autofocus autocomplete="off" autocapitalize="characters"
                   placeholder="Type or scan ticket code (e.g. 7KQ4-M2XP)" class="livcci-checkin__input">
            <button type="submit" class="livcci-checkin__go">Check in</button>
        </form>

        <div class="livcci-checkin__camera" x-show="supported">
            <button type="button" class="livcci-checkin__cam-btn" x-on:click="scanning ? stop() : start()" x-text="scanning ? 'Stop camera' : 'Scan with camera'"></button>
            <video x-ref="video" x-show="scanning" playsinline muted class="livcci-checkin__video"></video>
        </div>
        <p class="livcci-checkin__muted livcci-checkin__hint" x-show="!supported">
            This browser can't scan here. Type the code, or scan the QR with the phone's camera app: it opens the ticket page with a Check-in button.
        </p>

        @if ($result)
            <div wire:key="result-{{ $result['code'] ?? 'none' }}-{{ now()->timestamp }}" class="livcci-checkin__result livcci-checkin__result--{{ $tone }}">
                <p class="livcci-checkin__state">{{ match ($result['state']) { 'checked_in' => 'Welcome', 'already' => 'Already checked in', 'not_paid' => 'Not paid', 'cancelled' => 'Cancelled ticket', 'wrong_event' => 'Wrong event', default => 'Not valid' } }}</p>
                @if ($result['name'])
                    <p class="livcci-checkin__name">{{ $result['name'] }}</p>
                    <p>{{ $result['type'] }}@if ($result['business']) · {{ $result['business'] }}@endif · <span style="font-family:monospace">{{ $result['code'] }}</span></p>
                @endif
                <p class="livcci-checkin__msg">{{ $result['message'] }}</p>
            </div>
        @endif
    </div>

    <script>
        function livcciCheckIn() {
            return {
                supported: 'BarcodeDetector' in window && !!navigator.mediaDevices?.getUserMedia,
                scanning: false,
                stream: null,
                detector: null,
                last: null,
                async start() {
                    try {
                        this.detector = new BarcodeDetector({ formats: ['qr_code'] });
                        this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                        this.$refs.video.srcObject = this.stream;
                        await this.$refs.video.play();
                        this.scanning = true;
                        this.loop();
                    } catch (e) {
                        this.supported = false;
                    }
                },
                stop() {
                    this.scanning = false;
                    this.stream?.getTracks().forEach((t) => t.stop());
                },
                async loop() {
                    if (!this.scanning) return;
                    try {
                        const codes = await this.detector.detect(this.$refs.video);
                        const value = codes[0]?.rawValue;
                        // Ignore the same code for a few seconds so one QR isn't checked twice.
                        if (value && value !== this.last) {
                            this.last = value;
                            setTimeout(() => { if (this.last === value) this.last = null; }, 4000);
                            this.$wire.check(value);
                        }
                    } catch (e) {}
                    setTimeout(() => this.loop(), 350);
                },
                flash(ok) {
                    if (navigator.vibrate) navigator.vibrate(ok ? 80 : [60, 60, 60]);
                    this.$nextTick(() => this.$refs.code?.focus());
                },
                destroy() { this.stop(); },
            };
        }
    </script>
</x-filament-panels::page>
