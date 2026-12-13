<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LivCCI — New Website Coming Soon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;800;900&family=Playfair+Display:wght@400&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --violet:  #7b3fc4;
            --indigo:  #2b2a8c;
            --navy:    #1D2A68;
            --magenta: #e2338f;
            --white:   #ffffff;
        }

        html, body { min-height: 100%; }

        body {
            font-family: 'Montserrat', 'Segoe UI', Arial, sans-serif;
            min-height: 100vh;
            min-height: 100dvh;
            color: var(--white);
            overflow-x: hidden;
            background: var(--navy);
        }

        /* ── Background photo + violet/indigo wash ── */
        .bg {
            position: fixed;
            inset: 0;
            background: url('/images/bg/2.png') center / cover no-repeat;
            z-index: 0;
        }
        .bg::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(123, 63, 196, 0.86) 0%,
                rgba(86, 52, 170, 0.82) 45%,
                rgba(29, 42, 104, 0.90) 100%
            );
        }

        .page {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            padding: env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left);
        }

        /* ── Top line ── */
        .topline {
            text-align: center;
            padding: clamp(16px, 3vh, 28px) 20px 0;
            font-size: 12px;
            letter-spacing: 0.12em;
            color: rgba(255,255,255,0.75);
        }

        /* ── Hero ── */
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: clamp(24px, 4vh, 48px) clamp(20px, 5vw, 64px) clamp(40px, 6vh, 72px);
        }
        .hero { width: 100%; max-width: 1040px; }

        .emblem {
            width: clamp(84px, 11vw, 120px);
            height: auto;
            margin: 0 auto clamp(20px, 3vh, 32px);
            display: block;
            filter: drop-shadow(0 4px 18px rgba(0,0,0,0.25));
        }

        h1 {
            font-size: clamp(2rem, 6vw, 4.6rem);
            font-weight: 900;
            line-height: 1.08;
            text-transform: uppercase;
            letter-spacing: 0.01em;
            text-shadow: 0 2px 24px rgba(0,0,0,0.18);
        }

        .subtitle {
            margin-top: clamp(14px, 2vh, 22px);
            font-size: clamp(1rem, 2vw, 1.3rem);
            font-weight: 300;
            opacity: 0.92;
        }

        /* ── Countdown ── */
        .countdown {
            display: inline-flex;
            align-items: flex-start;
            justify-content: center;
            gap: clamp(10px, 2.4vw, 28px);
            margin-top: clamp(32px, 5vh, 56px);
        }
        .unit {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: clamp(64px, 11vw, 130px);
        }
        .unit-value {
            font-size: clamp(2.6rem, 7vw, 5.2rem);
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .unit-label {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(0.95rem, 1.6vw, 1.2rem);
            margin-top: 10px;
            padding: 0 6px 6px;
            border-bottom: 1px solid rgba(255,255,255,0.7);
        }
        .sep {
            font-size: clamp(2.2rem, 6vw, 4.4rem);
            font-weight: 800;
            line-height: 1;
            user-select: none;
        }

        .launch-label {
            margin-top: 18px;
            font-size: 12px;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            opacity: 0.75;
        }

        /* ── Framed CTA ── */
        .cta-frame {
            display: inline-block;
            margin-top: clamp(32px, 5vh, 52px);
            padding: 7px;
            border: 1.5px solid rgba(255,255,255,0.8);
        }
        .cta {
            display: inline-block;
            background: var(--magenta);
            color: var(--white);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.32em;
            text-transform: uppercase;
            padding: 18px 48px;
            transition: filter .2s, transform .2s;
        }
        .cta:hover { filter: brightness(1.1); transform: translateY(-1px); }

        button.cta { border: 0; cursor: pointer; font-family: inherit; }

        /* ── Footer credit ── */
        footer {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: clamp(16px, 3vh, 28px) 20px clamp(20px, 4vh, 36px);
        }
        .crafted-label {
            font-size: 11px;
            letter-spacing: 0.24em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.7);
        }
        .crafted-logo {
            height: clamp(36px, 5vw, 52px);
            width: auto;
            filter: brightness(0) invert(1);
            opacity: 0.95;
        }

        /* ── Game overlay ── */
        .game {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: max(12px, env(safe-area-inset-top)) 12px max(12px, env(safe-area-inset-bottom));
            background: rgba(14, 12, 48, 0.78);
            overscroll-behavior: contain;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        .game[hidden] { display: none; }
        .game-box {
            position: relative;
            width: min(480px, 100%, calc((100vh - 96px) * 0.75));
            width: min(480px, 100%, calc((100dvh - 96px) * 0.75));
            border: 1.5px solid rgba(255,255,255,0.8);
            padding: 7px;
            container-type: inline-size;   /* game text scales with the box, not the screen */
        }
        .game-hud {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 44px 10px 12px;
            font-size: clamp(9px, 2.6cqw, 12px);
            letter-spacing: 0.12em;
            white-space: nowrap;
            text-transform: uppercase;
            background: rgba(255,255,255,0.08);
        }
        .game-hud b { font-size: clamp(12px, 3.4cqw, 16px); letter-spacing: 0; margin-left: 4px; }
        #g-lives { color: var(--magenta); font-size: 16px; letter-spacing: 0.1em; }
        .game-close {
            position: absolute;
            top: 9px; right: 12px;
            width: 34px; height: 34px;
            border: 0;
            background: transparent;
            color: var(--white);
            font-size: 28px;
            line-height: 1;
            cursor: pointer;
        }
        #g-canvas {
            display: block;
            width: 100%;
            height: auto;
            touch-action: none;
            cursor: none;
            transition: filter .15s;
        }
        #g-canvas.hit { filter: brightness(1.7) saturate(0.3); }
        .game-panel {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: clamp(14px, 5vw, 24px);
            background: rgba(29, 22, 90, 0.72);
        }
        .game-panel[hidden] { display: none; }
        .game-stage { position: relative; }
        .game-panel h2 {
            font-size: clamp(1.1rem, 8.5cqw, 2.4rem);
            line-height: 1.1;
            font-weight: 900;
            text-transform: uppercase;
        }
        .game-panel p { margin-top: clamp(6px, 2.5cqw, 12px); font-size: clamp(0.72rem, 3.5cqw, 1rem); font-weight: 300; line-height: 1.5; }
        .game-panel .game-keys {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(0.7rem, 3cqw, 0.9rem) !important;
            opacity: 0.8;
        }
        .game-panel .cta-frame { margin-top: clamp(12px, 5cqw, 24px); padding: clamp(4px, 1.4cqw, 7px); }
        .game-panel .cta { padding: clamp(10px, 3.4cqw, 18px) clamp(20px, 9cqw, 48px); font-size: clamp(11px, 2.8cqw, 13px); }

        body.game-open { overflow: hidden; }

        /* ── Phones ── */
        @media (max-width: 720px) {
            .hero h1 br { display: none; }
            h1 { font-size: clamp(1.7rem, 8.4vw, 2.6rem); }
            .subtitle { font-size: 0.95rem; padding: 0 6px; }
            .countdown { gap: clamp(4px, 1.6vw, 10px); }
            .unit { min-width: 0; width: clamp(52px, 17vw, 76px); }
            .unit-value { font-size: clamp(1.9rem, 10vw, 2.8rem); }
            .unit-label { font-size: 0.8rem; padding: 0 2px 4px; margin-top: 6px; }
            .sep { font-size: clamp(1.6rem, 8vw, 2.4rem); }
            .launch-label { font-size: 10px; letter-spacing: 0.16em; }
            .cta { padding: 15px 26px; font-size: 12px; letter-spacing: 0.22em; }
            .crafted-label { font-size: 10px; }
            .game { padding-left: 8px; padding-right: 8px; }
            .game-hud { padding: 8px 40px 8px 10px; gap: 8px; }
            .game-close { top: 6px; right: 8px; }
        }

        /* Very narrow phones */
        @media (max-width: 340px) {
            .unit-label { font-size: 0.7rem; }
            .topline { font-size: 10px; letter-spacing: 0.06em; }
        }

        /* Laptop-height screens */
        @media (min-width: 721px) and (max-height: 900px) and (min-height: 561px) {
            main { padding-top: 12px; padding-bottom: 16px; }
            .emblem { width: 84px; margin-bottom: 16px; }
            h1 { font-size: clamp(2rem, 5vw, 3.8rem); }
            .countdown { margin-top: 26px; }
            .cta-frame { margin-top: 26px; }
            footer { padding-top: 10px; padding-bottom: 18px; }
        }

        /* Small phones (e.g. iPhone SE) */
        @media (max-width: 720px) and (max-height: 700px) {
            main { padding-top: 16px; padding-bottom: 20px; }
            .emblem { width: 64px; margin-bottom: 14px; }
            .countdown { margin-top: 22px; }
            .cta-frame { margin-top: 22px; }
            .crafted-logo { height: 30px; }
        }

        /* Short screens / phones in landscape */
        @media (max-height: 560px) {
            main { padding-top: 8px; padding-bottom: 12px; }
            .emblem { display: none; }
            h1 { font-size: clamp(1.3rem, 4.2vw, 2rem); }
            .subtitle { margin-top: 6px; font-size: 0.9rem; }
            .countdown { margin-top: 14px; }
            .unit { min-width: 0; width: clamp(56px, 10vw, 90px); }
            .unit-value { font-size: clamp(1.6rem, 5vw, 2.2rem); }
            .unit-label { font-size: 0.8rem; margin-top: 4px; padding-bottom: 3px; }
            .sep { font-size: clamp(1.4rem, 4.4vw, 2rem); }
            .cta { padding: 12px 28px; }
            .topline { padding-top: 10px; }
            .game-panel .game-keys { display: none; }
            .game-close { top: 4px; right: 6px; width: 28px; height: 28px; font-size: 22px; }
            .game-hud { padding-right: 34px; }
            .launch-label { margin-top: 10px; }
            .cta-frame { margin-top: 16px; }
            footer { padding-top: 8px; padding-bottom: 12px; gap: 6px; }
            .crafted-logo { height: 30px; }
        }
    </style>
</head>
<body>

    <div class="bg"></div>

    <div class="page">

        <header class="topline">&copy; {{ date('Y') }} LivCCI &mdash; Livingstone, Zambia</header>

        <main>
            <div class="hero">

                <img class="emblem" src="/images/logo-white.png" alt="">

                <h1>Our new website <br>is coming soon!</h1>

                <p class="subtitle">Livingstone Chamber of Commerce and Industry &mdash; stay tuned.</p>

                <div class="countdown" role="timer" aria-label="Time until launch">
                    <div class="unit">
                        <div class="unit-value" id="cd-days">00</div>
                        <div class="unit-label">Days</div>
                    </div>
                    <div class="sep">:</div>
                    <div class="unit">
                        <div class="unit-value" id="cd-hours">00</div>
                        <div class="unit-label">Hours</div>
                    </div>
                    <div class="sep">:</div>
                    <div class="unit">
                        <div class="unit-value" id="cd-minutes">00</div>
                        <div class="unit-label">Minutes</div>
                    </div>
                    <div class="sep">:</div>
                    <div class="unit">
                        <div class="unit-value" id="cd-seconds">00</div>
                        <div class="unit-label">Seconds</div>
                    </div>
                </div>
                <p class="launch-label">Launching January 15, 2027</p>

                <div class="cta-frame">
                    <button type="button" class="cta" id="play-btn">Play a game</button>
                </div>

            </div>
        </main>

        <footer>
            <span class="crafted-label">Being crafted by</span>
            <img class="crafted-logo" src="/images/ori1.png" alt="Ori Studio Limited">
        </footer>

    </div>

    {{-- ── Falls Catcher mini-game ── --}}
    <div class="game" id="game" hidden role="dialog" aria-modal="true" aria-label="Falls Catcher game">
        <div class="game-box">
            <div class="game-hud">
                <span>Score <b id="g-score">0</b></span>
                <span id="g-lives" aria-label="Lives"></span>
                <span>Best <b id="g-best">0</b></span>
                <button type="button" class="game-close" id="g-close" aria-label="Close game">&times;</button>
            </div>
            <div class="game-stage">
            <canvas id="g-canvas" width="480" height="640"></canvas>
            <div class="game-panel" id="g-panel">
                <h2 id="g-title">Falls Catcher</h2>
                <p id="g-text">Catch the coins tumbling over the Falls.<br>Stars are worth 5. Dodge the rocks!</p>
                <p class="game-keys">Drag, move the mouse, or use &larr; &rarr;</p>
                <div class="cta-frame"><button type="button" class="cta" id="g-start">Start</button></div>
            </div>
            </div>
        </div>
    </div>

    <script>
        const target = new Date('2027-01-15T00:00:00').getTime();
        const pad    = n => String(n).padStart(2, '0');

        function tick() {
            const diff    = Math.max(0, target - Date.now());
            const days    = Math.floor(diff / 86400000);
            const hours   = Math.floor((diff % 86400000) / 3600000);
            const minutes = Math.floor((diff % 3600000)  / 60000);
            const seconds = Math.floor((diff % 60000)    / 1000);

            document.getElementById('cd-days').textContent    = pad(days);
            document.getElementById('cd-hours').textContent   = pad(hours);
            document.getElementById('cd-minutes').textContent = pad(minutes);
            document.getElementById('cd-seconds').textContent = pad(seconds);
        }

        tick();
        setInterval(tick, 1000);

        /* ───────── Falls Catcher ───────── */
        (() => {
            const W = 480, H = 640, BASKET_W = 86, BASKET_H = 22, MAX_LIVES = 3;
            const overlay = document.getElementById('game');
            const canvas  = document.getElementById('g-canvas');
            const ctx     = canvas.getContext('2d');
            const panel   = document.getElementById('g-panel');
            const $ = id => document.getElementById(id);
            const BEST_KEY = 'livcci-falls-best';

            let best = Number(localStorage.getItem(BEST_KEY) || 0);
            let state = 'idle';           // idle | playing | over
            let score, lives, items, sparks, basketX, targetX, spawnIn, elapsed, last, raf, keys = {};

            // Background "falls" streaks, drawn once per frame
            const streaks = Array.from({ length: 34 }, () => ({
                x: Math.random() * W, y: Math.random() * H,
                len: 40 + Math.random() * 90, v: 160 + Math.random() * 220,
                a: 0.05 + Math.random() * 0.12,
            }));

            $('g-best').textContent = best;

            function reset() {
                score = 0; lives = MAX_LIVES; items = []; sparks = [];
                basketX = targetX = W / 2; spawnIn = 0.4; elapsed = 0;
                updateHud();
            }

            function updateHud() {
                $('g-score').textContent = score;
                $('g-lives').textContent = '♥'.repeat(lives) + '♡'.repeat(MAX_LIVES - lives);
            }

            function spawn() {
                const level = 1 + elapsed / 20;               // difficulty ramps over time
                const r = Math.random();
                const kind = r < 0.08 ? 'star' : r < 0.30 + Math.min(0.25, elapsed / 200) ? 'rock' : 'coin';
                items.push({
                    kind,
                    x: 24 + Math.random() * (W - 48),
                    y: -24,
                    r: kind === 'rock' ? 16 + Math.random() * 6 : kind === 'star' ? 15 : 13,
                    v: (150 + Math.random() * 90) * level,
                    spin: Math.random() * Math.PI * 2,
                    sway: (Math.random() - 0.5) * 40,
                });
                spawnIn = Math.max(0.28, 0.85 / level) * (0.6 + Math.random() * 0.8);
            }

            function burst(x, y, color) {
                for (let i = 0; i < 12; i++) {
                    const a = Math.random() * Math.PI * 2, s = 60 + Math.random() * 160;
                    sparks.push({ x, y, vx: Math.cos(a) * s, vy: Math.sin(a) * s - 60, life: 0.6, color });
                }
            }

            function update(dt) {
                elapsed += dt;

                // Keyboard steering
                if (keys.ArrowLeft || keys.a)  targetX -= 520 * dt;
                if (keys.ArrowRight || keys.d) targetX += 520 * dt;
                targetX = Math.max(BASKET_W / 2, Math.min(W - BASKET_W / 2, targetX));
                basketX += (targetX - basketX) * Math.min(1, dt * 18);

                if ((spawnIn -= dt) <= 0) spawn();

                const by = H - 46;
                for (let i = items.length - 1; i >= 0; i--) {
                    const it = items[i];
                    it.y += it.v * dt;
                    it.x += Math.sin(it.y / 60) * it.sway * dt;
                    it.spin += dt * 3;

                    const caught = it.y + it.r >= by && it.y - it.r <= by + BASKET_H
                        && Math.abs(it.x - basketX) <= BASKET_W / 2 + it.r * 0.5;

                    if (caught) {
                        items.splice(i, 1);
                        if (it.kind === 'rock') {
                            lives--; burst(it.x, by, '#b9b4c9');
                            canvas.classList.add('hit'); setTimeout(() => canvas.classList.remove('hit'), 150);
                        } else {
                            score += it.kind === 'star' ? 5 : 1;
                            burst(it.x, by, it.kind === 'star' ? '#ffffff' : '#F4B223');
                        }
                        updateHud();
                        if (lives <= 0) return gameOver();
                    } else if (it.y - it.r > H) {
                        items.splice(i, 1);                   // missed coins are fine; only rocks hurt
                    }
                }

                for (let i = sparks.length - 1; i >= 0; i--) {
                    const s = sparks[i];
                    s.life -= dt; s.x += s.vx * dt; s.y += s.vy * dt; s.vy += 400 * dt;
                    if (s.life <= 0) sparks.splice(i, 1);
                }
            }

            function drawCoin(it) {
                ctx.save();
                ctx.translate(it.x, it.y);
                ctx.scale(Math.max(0.25, Math.abs(Math.cos(it.spin))), 1);
                ctx.fillStyle = '#F4B223';
                ctx.beginPath(); ctx.arc(0, 0, it.r, 0, Math.PI * 2); ctx.fill();
                ctx.strokeStyle = '#c98a0c'; ctx.lineWidth = 2; ctx.stroke();
                ctx.fillStyle = '#8a5a00';
                ctx.font = '800 14px Montserrat, sans-serif';
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText('K', 0, 1);
                ctx.restore();
            }

            function drawStar(it) {
                ctx.save();
                ctx.translate(it.x, it.y); ctx.rotate(it.spin);
                ctx.fillStyle = '#ffffff';
                ctx.shadowColor = '#e2338f'; ctx.shadowBlur = 14;
                ctx.beginPath();
                for (let i = 0; i < 10; i++) {
                    const r = i % 2 ? it.r * 0.45 : it.r, a = i * Math.PI / 5 - Math.PI / 2;
                    ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r);
                }
                ctx.closePath(); ctx.fill();
                ctx.restore();
            }

            function drawRock(it) {
                ctx.save();
                ctx.translate(it.x, it.y); ctx.rotate(it.spin * 0.4);
                ctx.fillStyle = '#4a4560';
                ctx.strokeStyle = '#2a2640'; ctx.lineWidth = 2;
                ctx.beginPath();
                const pts = 7;
                for (let i = 0; i < pts; i++) {
                    const a = i / pts * Math.PI * 2, r = it.r * (0.8 + ((i * 37) % 5) / 20);
                    ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r);
                }
                ctx.closePath(); ctx.fill(); ctx.stroke();
                ctx.restore();
            }

            function draw(dt) {
                const g = ctx.createLinearGradient(0, 0, 0, H);
                g.addColorStop(0, '#5b34b0'); g.addColorStop(1, '#1D2A68');
                ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

                // falling-water streaks
                ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 2;
                for (const s of streaks) {
                    s.y += s.v * dt; if (s.y > H) { s.y = -s.len; s.x = Math.random() * W; }
                    ctx.globalAlpha = s.a;
                    ctx.beginPath(); ctx.moveTo(s.x, s.y); ctx.lineTo(s.x, s.y + s.len); ctx.stroke();
                }
                ctx.globalAlpha = 1;

                // spray at the bottom
                ctx.fillStyle = 'rgba(255,255,255,0.08)';
                ctx.fillRect(0, H - 18, W, 18);

                for (const it of items) (it.kind === 'coin' ? drawCoin : it.kind === 'star' ? drawStar : drawRock)(it);

                for (const s of sparks) {
                    ctx.globalAlpha = Math.max(0, s.life / 0.6);
                    ctx.fillStyle = s.color;
                    ctx.fillRect(s.x - 2, s.y - 2, 4, 4);
                }
                ctx.globalAlpha = 1;

                // basket
                const by = H - 46, bx = basketX - BASKET_W / 2;
                ctx.fillStyle = '#e2338f';
                ctx.beginPath();
                ctx.moveTo(bx, by); ctx.lineTo(bx + BASKET_W, by);
                ctx.lineTo(bx + BASKET_W - 10, by + BASKET_H); ctx.lineTo(bx + 10, by + BASKET_H);
                ctx.closePath(); ctx.fill();
                ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 2;
                ctx.strokeRect(bx - 4, by - 4, BASKET_W + 8, 3);
            }

            function loop(t) {
                const dt = Math.min(0.033, (t - (last || t)) / 1000);
                last = t;
                if (state === 'playing') update(dt);
                draw(state === 'playing' ? dt : dt * 0.4);
                raf = requestAnimationFrame(loop);
            }

            function start() {
                reset();
                state = 'playing';
                panel.hidden = true;
            }

            function gameOver() {
                state = 'over';
                const isBest = score > best;
                if (isBest) { best = score; localStorage.setItem(BEST_KEY, best); $('g-best').textContent = best; }
                $('g-title').textContent = isBest ? 'New best!' : 'Game over';
                $('g-text').innerHTML = 'You caught <b>' + score + '</b> point' + (score === 1 ? '' : 's') + ' worth of trade.'
                    + '<br>The new LivCCI website is on its way.';
                $('g-start').textContent = 'Play again';
                panel.hidden = false;
            }

            function open() {
                overlay.hidden = false;
                document.body.classList.add('game-open');
                reset();
                state = 'idle';
                $('g-title').textContent = 'Falls Catcher';
                $('g-start').textContent = 'Start';
                panel.hidden = false;
                last = 0;
                cancelAnimationFrame(raf);
                raf = requestAnimationFrame(loop);
                $('g-start').focus();
            }

            function close() {
                overlay.hidden = true;
                document.body.classList.remove('game-open');
                state = 'idle';
                cancelAnimationFrame(raf);
                $('play-btn').focus();
            }

            // Pointer → canvas coordinates
            function steer(e) {
                const rect = canvas.getBoundingClientRect();
                targetX = (e.clientX - rect.left) / rect.width * W;
            }
            canvas.addEventListener('pointermove', steer);
            canvas.addEventListener('pointerdown', e => { canvas.setPointerCapture(e.pointerId); steer(e); });

            window.addEventListener('keydown', e => {
                if (overlay.hidden) return;
                if (e.key === 'Escape') return close();
                if (['ArrowLeft', 'ArrowRight', 'a', 'd'].includes(e.key)) { keys[e.key] = true; e.preventDefault(); }
                if ((e.key === ' ' || e.key === 'Enter') && state !== 'playing' && document.activeElement !== $('g-start')) start();
            });
            window.addEventListener('keyup', e => { keys[e.key] = false; });

            // Avoid a time jump when returning to the tab
            document.addEventListener('visibilitychange', () => { last = 0; });

            $('play-btn').addEventListener('click', open);
            $('g-start').addEventListener('click', start);
            $('g-close').addEventListener('click', close);
            overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
        })();
    </script>
</body>
</html>
