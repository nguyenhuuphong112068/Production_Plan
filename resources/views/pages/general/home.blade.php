@extends ('layout.master')

@section('topNAV')
    @include('layout.topNAV')
@endsection

@section('leftNAV')
    @include('layout.leftNAV')
@endsection


@section('mainContent')
    <div class="content-wrapper home-wrapper">
        {{-- Công tắc 2 trạng thái của Home: nền 3D  <->  bảng thẻ thông báo chưa đọc.
             Bảng thẻ = hộp thư cần xử lý; chuông bên phải vẫn là lịch sử thông báo. --}}
        <div class="home-mode-switch" role="tablist">
            <button type="button" class="hm-btn" data-mode="hero" title="Màn hình 3D">
                <i class="fas fa-cube"></i><span>Trang chủ</span>
            </button>
            <button type="button" class="hm-btn" data-mode="board" title="Thông báo chưa xem">
                <i class="fas fa-bell"></i><span>Thông báo</span>
                <b class="hm-count" id="hmCount" style="display:none">0</b>
            </button>
        </div>

        <div id="homeBoard" style="display:none">
            <div class="hb-head">
                <div>
                    <h2>Thông báo chưa xem <span id="hbTotal" class="hb-total">0</span></h2>
                    <div class="hb-sub">Bấm vào thẻ để mở chi tiết; bấm <i class="fas fa-check"></i> để đánh dấu đã
                        xem. Thông báo đã xem nằm trong <a href="#" id="hbOpenHistory">lịch sử (chuông)</a>.</div>
                </div>
                <div class="hb-actions">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="hbRefresh" title="Làm mới">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-success" id="hbReadAll">
                        <i class="fas fa-check-double"></i> <span>Đã xem tất cả</span>
                    </button>
                </div>
            </div>
            <div class="hb-filters" id="hbFilters"></div>
            <div class="hb-grid" id="hbGrid"></div>
            <div class="hb-more" id="hbMore" style="display:none"></div>
        </div>

        <div id="hero3d">
            {{-- Nền hạt bay nhẹ (parallax theo chuột) --}}
            <canvas id="heroParticles"></canvas>

            {{-- Vòng tròn đồng tâm mờ --}}
            <div class="hero-rings">
                <span></span><span></span><span></span><span></span>
            </div>

            {{-- Sân khấu 3D: nghiêng theo chuột --}}
            <div class="hero-scene">
                <div class="hero-stage" id="heroStage">

                    {{-- Logo trung tâm: khối 3D liền mảng, tự xoay + kéo xoay được --}}
                    <div class="logo-core" id="logoCore" title="PMS | Production Management System — kéo để xoay">
                        <div class="logo-glow"></div>
                        <div class="logo-spin" id="logoSpin">
                            @for ($i = 0; $i < 13; $i++)
                                <svg class="logo-layer" style="--z: {{ $i - 6 }}" viewBox="0 0 60 53"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="m116.5 2718.38-23.354 11.12v5.06a8.664 8.664 0 0 0 8.573 8.75h16.125a1.175 1.175 0 0 1 0 2.35h-16.125a8.664 8.664 0 0 0 -8.573 8.75v11.29a1.153 1.153 0 1 1 -2.305 0v-11.29a8.664 8.664 0 0 0 -8.572-8.75h-16.114a1.175 1.175 0 0 1 0-2.35h16.114a8.664 8.664 0 0 0 8.572-8.75v-5.06l-23.341-11.12a3.861 3.861 0 0 0 -5.5 3.56v29.21a5.167 5.167 0 0 0 2.52 4.45l24.963 14.7a4.944 4.944 0 0 0 5.038 0l24.963-14.7a5.167 5.167 0 0 0 2.519-4.45v-29.21a3.861 3.861 0 0 0 -5.503-3.56z"
                                        fill-rule="evenodd" transform="translate(-62 -2718)" />
                                </svg>
                            @endfor
                        </div>
                    </div>

                    {{-- 4 giá trị: khối 3D nổi tự xoay, bay quanh logo --}}
                    <div class="orbit-item" data-key="star">
                        <div class="orbit-card">
                            <div class="planet3d" style="--spin-delay: 0s">
                                @for ($i = 0; $i < 7; $i++)
                                    <svg class="planet-layer" style="--z: {{ $i - 3 }}" viewBox="0 0 100 100">
                                        <path d="M50 4 L58 42 L96 50 L58 58 L50 96 L42 58 L4 50 L42 42 Z" fill="none"
                                            stroke="currentColor" stroke-width="6" stroke-linejoin="round" />
                                    </svg>
                                @endfor
                            </div>
                            <div class="orbit-label">star<small>Hy vọng / Niềm tin</small></div>
                        </div>
                    </div>
                    <div class="orbit-item" data-key="heart">
                        <div class="orbit-card">
                            <div class="planet3d" style="--spin-delay: -3.5s">
                                @for ($i = 0; $i < 7; $i++)
                                    <svg class="planet-layer" style="--z: {{ $i - 3 }}" viewBox="0 0 100 100">
                                        <path
                                            d="M50 88 C20 66 8 48 8 32 C8 18 19 8 32 8 C40 8 47 12 50 19 C53 12 60 8 68 8 C81 8 92 18 92 32 C92 48 80 66 50 88 Z"
                                            fill="none" stroke="currentColor" stroke-width="7" stroke-linejoin="round" />
                                    </svg>
                                @endfor
                            </div>
                            <div class="orbit-label">heart<small>Tâm nghề Dược / Say mê</small></div>
                        </div>
                    </div>
                    <div class="orbit-item" data-key="shield">
                        <div class="orbit-card">
                            <div class="planet3d" style="--spin-delay: -7s">
                                @for ($i = 0; $i < 7; $i++)
                                    <svg class="planet-layer" style="--z: {{ $i - 3 }}" viewBox="0 0 100 100">
                                        <path d="M50 6 L88 20 V48 C88 70 72 86 50 95 C28 86 12 70 12 48 V20 Z"
                                            fill="none" stroke="currentColor" stroke-width="7" stroke-linejoin="round" />
                                    </svg>
                                @endfor
                            </div>
                            <div class="orbit-label">shield<small>Bảo vệ / Che chở</small></div>
                        </div>
                    </div>
                    <div class="orbit-item" data-key="medic">
                        <div class="orbit-card">
                            <div class="planet3d" style="--spin-delay: -10.5s">
                                @for ($i = 0; $i < 7; $i++)
                                    <svg class="planet-layer" style="--z: {{ $i - 3 }}" viewBox="0 0 100 100">
                                        <path d="M36 8 H64 V36 H92 V64 H64 V92 H36 V64 H8 V36 H36 Z" fill="currentColor" />
                                    </svg>
                                @endfor
                            </div>
                            <div class="orbit-label">medic<small>Y tế / Dược phẩm</small></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tiêu đề --}}
            <div class="hero-caption">
                <h1>P<span>MS</span> System</h1>
                <p class="hero-tagline">Production Management System — Hệ thống quản lý sản xuất</p>
            </div>
        </div>
    </div>

    <style>
        :root {
            --hero-gold: #cdc818;
            --hero-gold-dark: #9c980f;
            --hero-navy: #003A4F;
        }

        #hero3d {
            position: relative;
            width: 100%;
            height: calc(100vh - 57px);
            min-height: 520px;
            overflow: hidden;
            background: #ffffff;
            cursor: grab;
            user-select: none;
        }

        #hero3d.dragging {
            cursor: grabbing;
        }

        #heroParticles {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        /* ---- Vòng tròn đồng tâm nền ---- */
        .hero-rings {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .hero-rings span {
            position: absolute;
            border: 1px solid rgba(0, 58, 79, 0.045);
            border-radius: 50%;
            animation: ringPulse 9s ease-in-out infinite;
        }

        .hero-rings span:nth-child(1) {
            width: 48vmin;
            height: 48vmin;
            animation-delay: 0s;
        }

        .hero-rings span:nth-child(2) {
            width: 70vmin;
            height: 70vmin;
            animation-delay: 2.2s;
        }

        .hero-rings span:nth-child(3) {
            width: 92vmin;
            height: 92vmin;
            animation-delay: 4.4s;
        }

        .hero-rings span:nth-child(4) {
            width: 114vmin;
            height: 114vmin;
            animation-delay: 6.6s;
        }

        @keyframes ringPulse {

            0%,
            100% {
                transform: scale(1);
                opacity: 0.9;
            }

            50% {
                transform: scale(1.03);
                opacity: 0.35;
            }
        }

        /* ---- Sân khấu 3D ---- */
        .hero-scene {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 1300px;
        }

        .hero-stage {
            position: relative;
            width: 0;
            height: 0;
            transform-style: preserve-3d;
            will-change: transform;
        }

        /* ---- Logo trung tâm: khối 3D liền mảng ---- */
        .logo-core {
            position: absolute;
            width: 340px;
            height: 300px;
            left: -170px;
            top: -150px;
            transform-style: preserve-3d;
            cursor: grab;
        }

        .logo-core:active {
            cursor: grabbing;
        }

        .logo-spin {
            position: absolute;
            inset: 0;
            transform-style: preserve-3d;
            will-change: transform;
        }

        .logo-layer {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            transform: translateZ(calc(var(--z) * 4.5px));
            fill: #b3ae13;
            backface-visibility: visible;
        }

        /* Hai mặt ngoài sáng nhất, lõi tối hơn -> cảm giác khối dày */
        .logo-layer:first-child,
        .logo-layer:last-child {
            fill: var(--hero-gold);
        }

        .logo-layer:nth-child(3),
        .logo-layer:nth-child(11) {
            fill: #c2bd15;
        }

        .logo-layer:nth-child(6),
        .logo-layer:nth-child(7),
        .logo-layer:nth-child(8) {
            fill: var(--hero-gold-dark);
        }

        .logo-layer:last-child {
            filter: drop-shadow(0 0 20px rgba(205, 200, 24, 0.4));
        }

        .logo-glow {
            position: absolute;
            inset: -34%;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(205, 200, 24, 0.22) 0%, transparent 62%);
            animation: glowBreath 4.5s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes glowBreath {

            0%,
            100% {
                opacity: 0.5;
            }

            50% {
                opacity: 1;
            }
        }

        /* ---- Hành tinh 3D ---- */
        .orbit-item {
            position: absolute;
            left: 0;
            top: 0;
            transform-style: preserve-3d;
            will-change: transform;
        }

        .orbit-card {
            position: relative;
            width: 160px;
            margin-left: -80px;
            margin-top: -92px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transform-style: preserve-3d;
        }

        .planet3d {
            position: relative;
            width: 104px;
            height: 104px;
            transform-style: preserve-3d;
            color: var(--hero-gold);
            animation: planetSpin 14s linear infinite;
            animation-delay: var(--spin-delay);
            transition: filter 0.25s ease;
            filter: drop-shadow(0 10px 20px rgba(0, 58, 79, 0.12));
        }

        @keyframes planetSpin {
            from {
                transform: rotateY(0deg);
            }

            to {
                transform: rotateY(360deg);
            }
        }

        .planet-layer {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            transform: translateZ(calc(var(--z) * 3.5px));
            color: #b3ae13;
        }

        .planet-layer:first-child,
        .planet-layer:last-child {
            color: var(--hero-gold);
        }

        .planet-layer:nth-child(3),
        .planet-layer:nth-child(4),
        .planet-layer:nth-child(5) {
            color: var(--hero-gold-dark);
        }

        .orbit-item:hover .planet3d {
            animation-play-state: paused;
            filter: drop-shadow(0 0 26px rgba(205, 200, 24, 0.7));
        }

        .orbit-label {
            text-align: center;
            font-size: 16px;
            color: #9aa0a6;
            line-height: 1.3;
            white-space: nowrap;
            transition: color 0.25s ease;
        }

        .orbit-label small {
            display: block;
            font-size: 13px;
            color: #8a9096;
        }

        .orbit-item:hover .orbit-label {
            color: var(--hero-navy);
            font-weight: 600;
        }

        /* ---- Tiêu đề ---- */
        .hero-caption {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 30px;
            text-align: center;
            pointer-events: none;
            z-index: 5;
        }

        .hero-caption h1 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--hero-navy);
            letter-spacing: 1px;
            margin-bottom: 2px;
        }

        .hero-caption h1 span {
            color: var(--hero-gold);
        }

        .hero-tagline {
            color: #9aa0a6;
            font-size: 0.95rem;
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .logo-core {
                width: 220px;
                height: 194px;
                left: -110px;
                top: -97px;
            }

            .planet3d {
                width: 72px;
                height: 72px;
            }

            .orbit-label {
                font-size: 13px;
            }
        }

        /* ================= CÔNG TẮC TRẠNG THÁI HOME ================= */
        /* topNAV là fixed-top: chừa chỗ bằng chiều cao thật của nó (--home-top do JS đo lại khi
           tải / đổi cỡ cửa sổ; 70px là mặc định) — chiều cao đổi theo thu phóng / cỡ chữ trình duyệt */
        .home-wrapper {
            position: relative;
            --home-top: 70px;
            padding-top: var(--home-top);
        }

        .home-wrapper #hero3d,
        .home-wrapper #homeBoard {
            height: calc(100vh - var(--home-top));
        }

        .home-mode-switch {
            position: absolute;
            top: calc(var(--home-top) + 12px);
            right: 18px;
            z-index: 20;
            display: flex;
            gap: 2px;
            padding: 3px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid #e3e6ea;
            border-radius: 999px;
            box-shadow: 0 4px 14px rgba(0, 58, 79, 0.08);
        }

        .hm-btn {
            position: relative;
            border: 0;
            background: transparent;
            color: #5f6b75;
            font-size: 13px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: background .2s, color .2s;
        }

        .hm-btn:hover {
            color: var(--hero-navy);
        }

        .hm-btn.active {
            background: var(--hero-navy);
            color: #fff;
        }

        .hm-count {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 10px;
            background: #e53935;
            color: #fff;
            font-size: 11px;
            line-height: 20px;
            text-align: center;
        }

        .hm-btn:not(.active) .hm-count {
            animation: hmPulse 1.6s ease-in-out infinite;
        }

        @keyframes hmPulse {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(229, 57, 53, .55);
            }

            50% {
                box-shadow: 0 0 0 6px rgba(229, 57, 53, 0);
            }
        }

        /* ================= BẢNG THẺ THÔNG BÁO ================= */
        #homeBoard {
            height: calc(100vh - 57px);
            min-height: 520px;
            overflow-y: auto;
            background: #f4f6f8;
            padding: 22px 26px 30px;
        }

        .hb-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            padding-right: 250px;
            /* chừa chỗ cho công tắc ở góc phải */
            margin-bottom: 14px;
        }

        .hb-head h2 {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--hero-navy);
            margin: 0 0 4px;
        }

        .hb-total {
            display: inline-block;
            min-width: 28px;
            padding: 0 9px;
            border-radius: 14px;
            background: var(--hero-gold);
            color: #fff;
            font-size: 0.9rem;
            vertical-align: middle;
            text-align: center;
        }

        .hb-sub {
            color: #7a8590;
            font-size: 13px;
        }

        .hb-actions {
            display: flex;
            gap: 8px;
        }

        .hb-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }

        .hb-chip {
            border: 1px solid #d8dde2;
            background: #fff;
            color: #44505a;
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 12.5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .hb-chip i.dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--c, #999);
        }

        .hb-chip b {
            font-weight: 700;
            color: #8a949c;
        }

        .hb-chip.active {
            border-color: var(--hero-navy);
            background: var(--hero-navy);
            color: #fff;
        }

        .hb-chip.active b {
            color: #fff;
        }

        .hb-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 16px;
            align-items: start;
        }

        .hb-card {
            position: relative;
            background: #fff;
            border-radius: 12px;
            border-top: 4px solid var(--c, #999);
            box-shadow: 0 2px 8px rgba(0, 58, 79, 0.07);
            padding: 14px 16px 12px;
            cursor: pointer;
            transition: transform .15s, box-shadow .15s, opacity .3s;
            display: flex;
            flex-direction: column;
            gap: 8px;
            animation: hbIn .35s ease both;
        }

        @keyframes hbIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
        }

        .hb-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 58, 79, 0.13);
        }

        .hb-card.leaving {
            opacity: 0;
            transform: scale(.96);
        }

        .hb-card-top {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .hb-avatar {
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--c, #999);
            color: #fff;
            font-weight: 700;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hb-who {
            flex: 1;
            min-width: 0;
            line-height: 1.25;
        }

        .hb-who b {
            display: block;
            color: #2b3640;
            font-size: 13.5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .hb-who span {
            font-size: 11.5px;
            color: #8a949c;
        }

        .hb-type {
            font-size: 12px;
            font-weight: 700;
            color: var(--c, #555);
            text-transform: none;
        }

        .hb-msg {
            font-size: 13px;
            color: #3d4852;
            line-height: 1.45;
            max-height: 7.3em;
            overflow: hidden;
            word-break: break-word;
        }

        .hb-card-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px dashed #e6e9ec;
            padding-top: 8px;
            font-size: 12px;
            color: #8a949c;
        }

        .hb-card-foot .hb-open {
            color: var(--hero-navy);
            font-weight: 600;
        }

        .hb-done {
            border: 1px solid #cfe9d3;
            background: #effaf1;
            color: #2e7d32;
            border-radius: 8px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .hb-done:hover {
            background: #2e7d32;
            color: #fff;
        }

        .hb-mention {
            position: absolute;
            top: 10px;
            right: 12px;
            font-size: 10.5px;
        }

        .hb-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 70px 20px;
            color: #8a949c;
        }

        .hb-empty i {
            font-size: 46px;
            color: #b9d8bd;
            margin-bottom: 14px;
        }

        .hb-more {
            text-align: center;
            color: #8a949c;
            font-size: 12.5px;
            margin-top: 18px;
        }

        @media (max-width: 768px) {
            .hb-head {
                padding-right: 0;
                margin-top: 44px;
            }

            .hm-btn span {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .hm-count,
            .hb-card,
            .hero-rings span,
            .logo-glow,
            .planet3d {
                animation: none !important;
            }
        }
    </style>
@endsection

@section('script')
    <script>
        (function() {
            'use strict';

            const hero = document.getElementById('hero3d');
            const stage = document.getElementById('heroStage');
            const logoCore = document.getElementById('logoCore');
            const logoSpin = document.getElementById('logoSpin');
            const items = Array.from(document.querySelectorAll('.orbit-item'));
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            /* ================= TRẠNG THÁI ================= */
            let tiltX = 0,
                tiltY = 0;
            let targetTiltX = 0,
                targetTiltY = 0;
            let orbitAngle = 0;
            let orbitSpeed = 0.22,
                targetSpeed = 0.22;
            let mouseX = 0.5,
                mouseY = 0.5;
            let dragging = false,
                lastDragX = 0;

            // Xoay logo trung tâm
            const LOGO_IDLE_SPEED = 0.35; // độ/frame khi tự xoay
            let logoAngle = 0;
            let logoVel = LOGO_IDLE_SPEED;
            let logoDragging = false,
                logoLastX = 0;

            // Quỹ đạo hành tinh
            function orbitRadius() {
                const R = Math.min(hero.clientWidth, hero.clientHeight) * 0.44;
                return Math.min(R, hero.clientWidth * 0.36);
            }

            /* ================= TƯƠNG TÁC CHUỘT ================= */
            hero.addEventListener('mousemove', function(e) {
                const r = hero.getBoundingClientRect();
                mouseX = (e.clientX - r.left) / r.width;
                mouseY = (e.clientY - r.top) / r.height;

                if (logoDragging) {
                    const dx = e.clientX - logoLastX;
                    logoAngle += dx * 0.6;
                    logoVel = dx * 0.6;
                    logoLastX = e.clientX;
                    return;
                }
                if (dragging) {
                    orbitAngle += (e.clientX - lastDragX) * 0.45;
                    lastDragX = e.clientX;
                    return;
                }
                targetTiltY = (mouseX - 0.5) * 22;
                targetTiltX = (0.5 - mouseY) * 14;
            });

            hero.addEventListener('mouseleave', function() {
                targetTiltX = 0;
                targetTiltY = 0;
            });

            // Kéo nền: quay quỹ đạo hành tinh
            hero.addEventListener('mousedown', function(e) {
                dragging = true;
                lastDragX = e.clientX;
                targetSpeed = 0;
                hero.classList.add('dragging');
            });

            // Kéo logo: xoay chính logo (không quay quỹ đạo)
            logoCore.addEventListener('mousedown', function(e) {
                e.stopPropagation();
                logoDragging = true;
                logoLastX = e.clientX;
            });

            window.addEventListener('mouseup', function() {
                if (logoDragging) {
                    logoDragging = false; // giữ lại quán tính logoVel, sẽ tự hãm dần
                }
                if (dragging) {
                    dragging = false;
                    targetSpeed = 0.22;
                    hero.classList.remove('dragging');
                }
            });

            // Vuốt cảm ứng (tablet)
            hero.addEventListener('touchstart', function(e) {
                dragging = true;
                lastDragX = e.touches[0].clientX;
                targetSpeed = 0;
            }, {
                passive: true
            });
            logoCore.addEventListener('touchstart', function(e) {
                e.stopPropagation();
                logoDragging = true;
                logoLastX = e.touches[0].clientX;
            }, {
                passive: true
            });
            hero.addEventListener('touchmove', function(e) {
                const x = e.touches[0].clientX;
                if (logoDragging) {
                    logoAngle += (x - logoLastX) * 0.6;
                    logoVel = (x - logoLastX) * 0.6;
                    logoLastX = x;
                    return;
                }
                if (dragging) {
                    orbitAngle += (x - lastDragX) * 0.45;
                    lastDragX = x;
                }
            }, {
                passive: true
            });
            hero.addEventListener('touchend', function() {
                logoDragging = false;
                dragging = false;
                targetSpeed = 0.22;
            });

            // Hover hành tinh: quỹ đạo chậm lại để xem
            items.forEach(function(item) {
                item.addEventListener('mouseenter', function() {
                    targetSpeed = 0.02;
                });
                item.addEventListener('mouseleave', function() {
                    if (!dragging) targetSpeed = 0.22;
                });
            });

            /* ================= VÒNG LẶP RENDER ================= */
            let t0 = performance.now();

            function frame(now) {
                // Đang xem bảng thẻ thông báo: nền 3D ẩn -> không tốn CPU vẽ
                if (window.__heroPaused) {
                    requestAnimationFrame(frame);
                    return;
                }
                const t = now - t0;

                // Nghiêng sân khấu theo chuột (lerp mượt)
                tiltX += (targetTiltX - tiltX) * 0.06;
                tiltY += (targetTiltY - tiltY) * 0.06;
                orbitSpeed += (targetSpeed - orbitSpeed) * 0.05;
                if (!reduceMotion) orbitAngle += orbitSpeed;

                stage.style.transform = 'rotateX(' + tiltX + 'deg) rotateY(' + tiltY + 'deg)';

                // Logo: quán tính sau khi thả tay -> hãm dần về tốc độ tự xoay
                if (!logoDragging) {
                    logoVel += (LOGO_IDLE_SPEED - logoVel) * 0.03;
                    if (!reduceMotion) logoAngle += logoVel;
                }
                // Bồng bềnh nhẹ theo thời gian
                const bob = reduceMotion ? 0 : Math.sin(t * 0.0012) * 10;
                logoSpin.style.transform = 'translateY(' + bob + 'px) rotateY(' + logoAngle + 'deg)';

                // Hành tinh quay quanh logo
                const R = orbitRadius();
                items.forEach(function(item, idx) {
                    const a = orbitAngle + idx * 90;
                    const rad = a * Math.PI / 180;
                    const x = Math.sin(rad) * R;
                    const z = Math.cos(rad) * R * 0.55;
                    const y = Math.cos(rad) * R * -0.14;
                    const depth = (z / (R * 0.55) + 1) / 2;
                    const scale = 0.6 + depth * 0.5;
                    item.style.transform =
                        'translate3d(' + x + 'px,' + y + 'px,' + z + 'px)' +
                        ' rotateY(' + (-tiltY) + 'deg) rotateX(' + (-tiltX) + 'deg)' +
                        ' scale(' + scale + ')';
                    item.style.opacity = 0.4 + depth * 0.6;
                    item.style.zIndex = Math.round(depth * 100);
                });

                requestAnimationFrame(frame);
            }

            /* ================= NỀN HẠT BAY ================= */
            const bg = document.getElementById('heroParticles');
            const bctx = bg.getContext('2d');
            let bgDots = [];

            function initBg() {
                bg.width = hero.clientWidth;
                bg.height = hero.clientHeight;
                const count = Math.min(60, Math.floor(bg.width / 26));
                bgDots = [];
                for (let i = 0; i < count; i++) {
                    bgDots.push({
                        x: Math.random() * bg.width,
                        y: Math.random() * bg.height,
                        r: 1 + Math.random() * 2.2,
                        depth: 0.3 + Math.random() * 0.7,
                        vy: -(0.06 + Math.random() * 0.24),
                        drift: (Math.random() - 0.5) * 0.16,
                        gold: Math.random() < 0.6
                    });
                }
            }

            function drawBg() {
                if (window.__heroPaused) {
                    requestAnimationFrame(drawBg);
                    return;
                }
                bctx.clearRect(0, 0, bg.width, bg.height);
                const px = (mouseX - 0.5) * 36;
                const py = (mouseY - 0.5) * 36;
                bgDots.forEach(function(p) {
                    if (!reduceMotion) {
                        p.y += p.vy * p.depth;
                        p.x += p.drift * p.depth;
                        if (p.y < -10) {
                            p.y = bg.height + 10;
                            p.x = Math.random() * bg.width;
                        }
                        if (p.x < -10) p.x = bg.width + 10;
                        if (p.x > bg.width + 10) p.x = -10;
                    }
                    bctx.beginPath();
                    bctx.arc(p.x - px * p.depth, p.y - py * p.depth, p.r * p.depth, 0, Math.PI * 2);
                    bctx.fillStyle = p.gold ?
                        'rgba(205, 200, 24, ' + (0.10 + p.depth * 0.24) + ')' :
                        'rgba(0, 58, 79, ' + (0.04 + p.depth * 0.09) + ')';
                    bctx.fill();
                });
                requestAnimationFrame(drawBg);
            }

            /* ================= KHỞI ĐỘNG ================= */
            initBg();
            requestAnimationFrame(frame);
            requestAnimationFrame(drawBg);
            window.__heroResize = function() {
                if (!window.__heroPaused) initBg();
            };
            window.addEventListener('resize', window.__heroResize);
        })();

        /* =====================================================================
           BẢNG THẺ THÔNG BÁO (trạng thái thứ hai của Home)
           - Chỉ thông báo CHƯA XEM; xem xong (bấm thẻ / nút ✓) thẻ biến mất.
           - Chuông bên phải (master.blade) vẫn là lịch sử đầy đủ.
           - Script trang chạy TRƯỚC khi jQuery nạp (layout.js nằm sau
             @yield('script')) nên khởi động ở DOMContentLoaded.
           ===================================================================== */
        document.addEventListener('DOMContentLoaded', function() {
            'use strict';

            const LIST_URL = "{{ route('notifications.list') }}";
            const READ_URL = "{{ route('notifications.markAsRead') }}";
            const READ_ALL_URL = "{{ route('notifications.markAllAsRead') }}";
            const TOKEN = "{{ csrf_token() }}";

            // Chừa chỗ cho topNAV (fixed-top) theo chiều cao thật, đo lại khi đổi cỡ cửa sổ
            function fitTop() {
                const nav = $('nav.main-header.fixed-top');
                if (nav.length) {
                    document.querySelector('.home-wrapper').style.setProperty('--home-top', Math.ceil(nav.outerHeight()) + 'px');
                }
                if (window.__heroResize) window.__heroResize(); // canvas hạt theo chiều cao mới
            }
            fitTop();
            $(window).on('resize', fitTop);

            const $board = $('#homeBoard');
            const $hero = $('#hero3d');
            const $grid = $('#hbGrid');

            let items = [];
            let total = 0;
            let filter = '';
            let loadedOnce = false;
            let busy = false;

            const PALETTE = ['#1e88e5', '#8e24aa', '#00897b', '#f4511e', '#3949ab', '#6d4c41', '#c0ca33', '#d81b60'];
            const FIXED = {
                'Nhắc tên': '#e53935',
                'Nhắc nhở lịch chưa sắp': '#f9a825'
            };

            function colorOf(type) {
                if (FIXED[type]) return FIXED[type];
                let h = 0;
                for (let i = 0; i < (type || '').length; i++) h = (h * 31 + type.charCodeAt(i)) >>> 0;
                return PALETTE[h % PALETTE.length];
            }

            function esc(s) {
                return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [c]));
            }

            function initials(name) {
                const p = String(name || 'PMS').trim().split(/\s+/);
                return (p.length > 1 ? p[p.length - 2][0] + p[p.length - 1][0] : p[0].slice(0, 2)).toUpperCase();
            }

            function timeText(ts) {
                const m = moment(ts);
                if (moment().diff(m, 'hours') < 24) return m.fromNow() + ' · ' + m.format('HH:mm');
                return m.format('HH:mm DD/MM/YYYY');
            }

            /* ---------- Chuyển trạng thái ---------- */
            // Mặc định luôn là nền 3D; bảng thẻ chỉ mở khi bấm nút chuyển (không tự mở, không nhớ)
            function setMode(mode) {
                const board = mode === 'board';
                $board.toggle(board);
                $hero.toggle(!board);
                window.__heroPaused = board;
                if (!board && window.__heroResize) window.__heroResize(); // canvas lấy lại kích thước
                $('.hm-btn').removeClass('active').filter('[data-mode="' + mode + '"]').addClass('active');
                if (board) load();
            }

            $('.hm-btn').on('click', function() {
                setMode($(this).data('mode'), true);
            });

            /* ---------- Tải dữ liệu ---------- */
            function load() {
                if (busy) return;
                busy = true;
                $.get(LIST_URL, {
                    unread: 1
                }, function(res) {
                    items = res.items || [];
                    total = res.total || 0;
                    loadedOnce = true;
                    render();
                }).always(function() {
                    busy = false;
                });
            }

            function render() {
                $('#hmCount').text(total > 99 ? '99+' : total).toggle(total > 0);
                $('#hbTotal').text(total);

                // Bộ lọc theo loại hoạt động
                const counts = {};
                items.forEach(n => counts[n.activity_type] = (counts[n.activity_type] || 0) + 1);
                if (filter && !counts[filter]) filter = '';
                let chips = `<span class="hb-chip ${filter ? '' : 'active'}" data-f="">Tất cả <b>${items.length}</b></span>`;
                Object.keys(counts).sort((a, b) => counts[b] - counts[a]).forEach(t => {
                    chips += `<span class="hb-chip ${filter === t ? 'active' : ''}" data-f="${esc(t)}" style="--c:${colorOf(t)}">
                        <i class="dot"></i>${esc(t)} <b>${counts[t]}</b></span>`;
                });
                $('#hbFilters').html(items.length ? chips : '');

                const shown = filter ? items.filter(n => n.activity_type === filter) : items;
                $('#hbReadAll span').text(filter ? 'Đã xem nhóm này (' + shown.length + ')' : 'Đã xem tất cả');
                $('#hbReadAll').prop('disabled', shown.length === 0);

                if (!shown.length) {
                    $grid.html(`<div class="hb-empty"><div><i class="fas fa-check-circle"></i></div>
                        <h5>Bạn đã xem hết thông báo</h5>
                        <div>Thông báo cũ vẫn xem lại được trong lịch sử (chuông góc trên).</div></div>`);
                } else {
                    $grid.html(shown.map(card).join(''));
                }
                $('#hbMore').toggle(total > items.length)
                    .text('Đang hiện ' + items.length + '/' + total +
                        ' thông báo mới nhất — xem bớt để hiện tiếp các thông báo cũ hơn.');
            }

            function card(n) {
                const c = colorOf(n.activity_type);
                const sender = n.sender_name || 'PMS';
                const hasTarget = !!n.modal_content_extend || (n.url && n.url !== 'null');
                const mention = n.activity_type === 'Nhắc tên' ?
                    '<span class="badge badge-danger hb-mention">Bạn được nhắc đến</span>' : '';
                return `<div class="hb-card" data-id="${n.id}" style="--c:${c}">
                    ${mention}
                    <div class="hb-card-top">
                        <div class="hb-avatar">${esc(initials(sender))}</div>
                        <div class="hb-who"><b>${esc(sender)}</b><span>${esc(timeText(n.created_at))}</span></div>
                    </div>
                    <div class="hb-type">${esc(n.activity_type)}</div>
                    <div class="hb-msg">${n.message || ''}</div>
                    <div class="hb-card-foot">
                        <span class="hb-open">${hasTarget ? '<i class="fas fa-external-link-alt"></i> Mở chi tiết' : ''}</span>
                        <button type="button" class="hb-done" title="Đánh dấu đã xem"><i class="fas fa-check"></i> Đã xem</button>
                    </div>
                </div>`;
            }

            /* ---------- Thao tác ---------- */
            function removeLocal(ids) {
                const set = new Set(ids.map(Number));
                items = items.filter(n => !set.has(Number(n.id)));
                total = Math.max(0, total - ids.length);
            }

            function syncBell() {
                if (window.pmsLoadNotifications) window.pmsLoadNotifications();
            }

            $grid.on('click', '.hb-done', function(e) {
                e.stopPropagation();
                const $c = $(this).closest('.hb-card');
                const id = $c.data('id');
                $c.addClass('leaving');
                $.post(READ_URL, {
                    _token: TOKEN,
                    notification_id: id
                }, function() {
                    removeLocal([id]);
                    setTimeout(render, 250);
                    syncBell();
                });
            });

            // Bấm thẻ = như bấm trong chuông: đánh dấu đã xem + mở modal chi tiết / chuyển trang
            $grid.on('click', '.hb-card', function() {
                const id = $(this).data('id');
                const n = items.find(x => Number(x.id) === Number(id));
                if (!n) return;
                const extend = n.modal_content_extend ? btoa(unescape(encodeURIComponent(n.modal_content_extend))) : '';
                removeLocal([id]);
                render();
                if (window.handleNotifClick) window.handleNotifClick(n.id, n.url, extend);
            });

            $('#hbFilters').on('click', '.hb-chip', function() {
                filter = String($(this).data('f') || '');
                render();
            });

            $('#hbRefresh').on('click', load);

            $('#hbOpenHistory').on('click', function(e) {
                e.preventDefault();
                $('#notif-bell-btn').trigger('click');
            });

            $('#hbReadAll').on('click', function() {
                const shown = filter ? items.filter(n => n.activity_type === filter) : items;
                if (!shown.length) return;
                const all = !filter;
                const label = all ? 'tất cả ' + total : shown.length;
                if (!confirm('Đánh dấu đã xem ' + label + ' thông báo?')) return;
                $.post(READ_ALL_URL, {
                    _token: TOKEN,
                    // Không lọc: gửi rỗng = mọi thông báo chưa xem (kể cả ngoài 200 thẻ đang hiện)
                    notification_ids: all ? [] : shown.map(n => n.id)
                }, function() {
                    if (all) {
                        items = [];
                        total = 0;
                    } else {
                        removeLocal(shown.map(n => n.id));
                    }
                    filter = '';
                    render();
                    syncBell();
                    if (all || total > items.length) load();
                });
            });

            // Chuông tự làm mới mỗi 60 giây / sau khi bấm đọc -> làm mới bảng thẻ theo
            $(document).on('pms:notifications-loaded', function() {
                load();
            });

            /* ---------- Khởi động ---------- */
            setMode('hero');
            if (!loadedOnce) load();
        });
    </script>
@endsection
