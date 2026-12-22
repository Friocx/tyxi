<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Question Generator — CSE Master</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        :root {
            --ease-out-expo: cubic-bezier(0.16, 1, 0.3, 1);
        }
        body {
            background-color: #09090b;
            color: #fafafa;
            
        }
        @keyframes riseIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .anim-rise {
            opacity: 0;
            animation: riseIn 0.65s var(--ease-out-expo) forwards;
            animation-delay: var(--d, 0ms);
        }
        @keyframes slideSwap {
            from { opacity: 0; transform: translateX(10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .swap-in {
            animation: slideSwap 0.32s var(--ease-out-expo) forwards;
        }
        .bento-card {
            position: relative;
            background: rgba(24, 24, 27, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: border-color 240ms ease;
        }
        .bento-card::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            transition: opacity 280ms ease;
            background: radial-gradient(360px circle at var(--mx, 50%) var(--my, 50%), rgba(255, 255, 255, 0.06), transparent 65%);
        }
        .bento-card:hover::before {
            opacity: 1;
        }
        .domain-choice.is-selected {
            background: rgba(255, 255, 255, 0.09);
            border-color: rgba(255, 255, 255, 0.32);
        }
        .pill-btn.is-active {
            background-color: #ffffff;
            color: #09090b;
            border-color: #ffffff;
        }
        @media (prefers-reduced-motion: reduce) {
            .anim-rise, .swap-in {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
        }
    </style>
    @include('partials.theme-pack')
</head>
<body class="antialiased selection:bg-white selection:text-zinc-950 min-h-screen overflow-x-hidden">
    <!-- Minimalist Top Navigation -->
    <header class="sticky top-0 z-30 border-b border-white/[0.06] bg-zinc-950/95">
        <div class="mx-auto flex max-w-4xl items-center justify-between px-4 py-3.5 sm:px-6 sm:py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 group min-w-0">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-white text-[11px] font-black tracking-tighter text-zinc-950 transition-transform duration-300 group-hover:scale-105">
                    CS
                </span>
                <span class="text-sm font-semibold tracking-tight text-zinc-100 truncate">
                    CSE Master
                </span>
                <span class="hidden sm:inline text-xs font-mono text-zinc-500">
                    / {{ number_format($totalQuestions) }} items
                </span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3 text-xs shrink-0">
                @include('partials.theme-switcher')
                <a href="{{ url('/') }}" class="rounded-full border border-white/12 px-3 py-1.5 font-medium text-zinc-300 hover:border-white/30 hover:text-white transition-colors">
                    &larr; Home
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-6 pb-24 sm:px-6 sm:py-10 sm:pb-12">
        <!-- =============================================================== -->
        <!-- SCREEN 1: PICK EXAM DOMAINS & SESSION SETUP                     -->
        <!-- =============================================================== -->
        <section id="setup-view" class="mx-auto max-w-2xl space-y-5">
            <!-- 4 Choices with Descriptions -->
            <div class="anim-rise bento-card rounded-2xl p-4 sm:p-6 space-y-3.5" style="--d: 40ms;">
                <div class="flex items-center justify-between border-b border-white/[0.07] pb-3.5">
                    <div>
                        <span class="text-[10px] font-mono uppercase tracking-widest text-zinc-500">Step 1 &bull; Choose Test</span>
                        <h1 class="text-base font-semibold text-white">Select Exam Domains</h1>
                    </div>
                    <button
                        id="reset-filter-btn"
                        type="button"
                        class="rounded-full border border-white/25 bg-white text-zinc-950 px-3.5 py-1.5 text-xs font-semibold hover:bg-zinc-200 transition-colors cursor-pointer"
                    >
                        All 4 ({{ $totalQuestions }})
                    </button>
                </div>

                <div id="domain-choices" class="space-y-2.5">
                    @foreach ($domains as $d)
                        <button
                            type="button"
                            data-domain="{{ $d['domain'] }}"
                            aria-pressed="true"
                            class="domain-choice is-selected w-full rounded-xl border border-white/[0.07] bg-zinc-950/60 p-3.5 sm:p-4 text-left hover:border-white/25 active:scale-[0.99] transition-all cursor-pointer"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="domain-check flex h-4 w-4 shrink-0 items-center justify-center rounded border border-white/30 bg-white text-[10px] font-bold text-zinc-950">&check;</span>
                                    <span class="font-mono text-[11px] text-zinc-500">{{ $d['number'] }}</span>
                                    <span class="text-sm font-medium text-white">{{ $d['title'] }}</span>
                                </div>
                                <span class="font-mono text-xs text-zinc-400">{{ $d['count'] }}</span>
                            </div>
                            <p class="mt-1 pl-6 text-xs text-zinc-400 leading-relaxed">
                                {{ $d['description'] }}
                            </p>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Study Mode, Count & Timer Settings -->
            <form id="generator-form" class="anim-rise bento-card rounded-2xl p-4 sm:p-6 space-y-4" style="--d: 120ms;">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-mono uppercase tracking-widest text-zinc-500">Step 2 &bull; Session Setup</span>
                    <span id="active-filter-label" class="text-xs font-medium text-zinc-300 truncate max-w-[200px]">All 4 Domains</span>
                </div>

                <!-- Mode Pills -->
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <button type="button" data-mode="drill" class="pill-btn is-active rounded-xl border border-white/10 bg-zinc-950/60 p-3 text-left text-zinc-300 transition-all cursor-pointer">
                        <span class="block font-semibold">Practice Quiz</span>
                        <span class="block text-[11px] opacity-70 mt-0.5">Pick 10–100 items</span>
                    </button>
                    <button type="button" data-mode="error_log" class="pill-btn rounded-xl border border-white/10 bg-zinc-950/60 p-3 text-left text-zinc-300 transition-all cursor-pointer">
                        <span class="block font-semibold">Missed Questions</span>
                        <span class="block text-[11px] opacity-70 mt-0.5">Retry wrong answers</span>
                    </button>
                    <button type="button" data-mode="mock_pro" class="pill-btn rounded-xl border border-white/10 bg-zinc-950/60 p-3 text-left text-zinc-300 transition-all cursor-pointer">
                        <span class="block font-semibold">Professional Exam</span>
                        <span class="block text-[11px] opacity-70 mt-0.5">170 items &bull; 3h 10m</span>
                    </button>
                    <button type="button" data-mode="mock_subpro" class="pill-btn rounded-xl border border-white/10 bg-zinc-950/60 p-3 text-left text-zinc-300 transition-all cursor-pointer">
                        <span class="block font-semibold">Sub-Professional</span>
                        <span class="block text-[11px] opacity-70 mt-0.5">165 items &bull; 2h 40m</span>
                    </button>
                </div>

                <!-- Count Pills -->
                <div id="count-wrapper" class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-zinc-400">Questions per domain</span>
                        <span id="total-preview" class="font-mono text-[11px] text-zinc-300">4 &times; 10 = 40 total</span>
                    </div>
                    <div class="grid grid-cols-4 gap-2 text-xs">
                        <button type="button" data-count="10" class="count-btn pill-btn is-active rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">10</button>
                        <button type="button" data-count="20" class="count-btn pill-btn rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">20</button>
                        <button type="button" data-count="50" class="count-btn pill-btn rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">50</button>
                        <button type="button" data-count="100" class="count-btn pill-btn rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">100</button>
                    </div>
                </div>

                <!-- Timer Toggle & Auto-Preset Pace -->
                <div class="rounded-xl border border-white/[0.08] bg-zinc-950/50 p-3.5 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <span class="block text-xs font-medium text-white">Exam Timer</span>
                            <span id="timer-preview-text" class="block text-[11px] text-zinc-400">Auto preset: 40m 00s (1 min / item)</span>
                        </div>
                        <button
                            id="timer-toggle-btn"
                            type="button"
                            aria-pressed="true"
                            class="rounded-full border border-white bg-white px-3.5 py-1.5 text-xs font-semibold text-zinc-950 transition-all cursor-pointer shrink-0"
                        >
                            Timer: ON
                        </button>
                    </div>

                    <div id="pace-wrapper" class="grid grid-cols-3 gap-2 text-xs">
                        <button type="button" data-pace="30" class="pace-btn pill-btn rounded-lg border border-white/10 bg-zinc-900/70 py-2 text-zinc-300 cursor-pointer">
                            <span class="block font-medium">Speed</span>
                            <span class="block text-[10px] opacity-70">30s / item</span>
                        </button>
                        <button type="button" data-pace="60" class="pace-btn pill-btn is-active rounded-lg border border-white/10 bg-zinc-900/70 py-2 text-zinc-300 cursor-pointer">
                            <span class="block font-medium">Standard</span>
                            <span class="block text-[10px] opacity-70">1m / item</span>
                        </button>
                        <button type="button" data-pace="90" class="pace-btn pill-btn rounded-lg border border-white/10 bg-zinc-900/70 py-2 text-zinc-300 cursor-pointer">
                            <span class="block font-medium">Relaxed</span>
                            <span class="block text-[10px] opacity-70">1.5m / item</span>
                        </button>
                    </div>
                </div>

                <!-- Auto-Next Toggle -->
                <div class="rounded-xl border border-white/[0.08] bg-zinc-950/50 p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <span class="block text-xs font-medium text-white">Auto-Advance</span>
                        <span id="autonext-preview-text" class="block text-[11px] text-zinc-400">Automatically moves to the next question after answering</span>
                    </div>
                    <button
                        id="autonext-setup-btn"
                        type="button"
                        aria-pressed="true"
                        class="rounded-full border border-white bg-white px-3.5 py-1.5 text-xs font-semibold text-zinc-950 transition-all cursor-pointer shrink-0"
                    >
                        Auto-Next: ON
                    </button>
                </div>

                <div id="form-error" class="hidden rounded-xl border border-rose-500/40 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-200"></div>

                <button
                    id="generate-btn"
                    type="submit"
                    class="w-full min-h-[48px] rounded-full bg-white px-5 py-3 text-sm font-semibold text-zinc-950 transition-all hover:bg-zinc-200 active:scale-[0.98] cursor-pointer"
                >
                    Generate Questions &rarr;
                </button>
            </form>
        </section>

        <!-- =============================================================== -->
        <!-- SCREEN 2: DEDICATED ACTIVE QUIZ PAGE (NO SCORE CARDS YET)       -->
        <!-- =============================================================== -->
        <section id="quiz-view" class="hidden mx-auto max-w-3xl space-y-5">
            <!-- Top Bar: Change Domains + Timer + Finish -->
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <button
                    id="back-to-setup-btn"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-zinc-900/80 px-4 py-2 text-xs font-medium text-zinc-200 hover:border-white/35 hover:text-white transition-all cursor-pointer"
                >
                    &larr; Change Domains
                </button>

                <div class="flex items-center gap-2">
                    <button
                        id="autonext-quiz-btn"
                        type="button"
                        aria-pressed="true"
                        class="rounded-full border border-white/20 bg-white/[0.08] px-3 py-1.5 text-xs font-medium text-white hover:border-white/35 transition-all cursor-pointer"
                    >
                        Auto-Next: ON
                    </button>
                    <span id="timer-pill" class="hidden rounded-full border border-white/15 bg-zinc-900/90 px-3.5 py-1.5 font-mono text-xs font-semibold text-white tabular-nums">
                        00:40:00
                    </span>
                    <button
                        id="finish-exam-btn"
                        type="button"
                        class="rounded-full bg-white px-4 py-2 text-xs font-semibold text-zinc-950 hover:bg-zinc-200 transition-all cursor-pointer"
                    >
                        Finish Exam
                    </button>
                </div>
            </div>

            <!-- Nav Bar: fixed bottom thumb-bar on mobile, inline top bar on sm+ -->
            <div class="fixed bottom-0 inset-x-0 z-30 border-t border-white/10 bg-zinc-950/95 px-4 py-3 sm:static sm:z-auto sm:rounded-xl sm:border sm:border-white/[0.08] sm:bg-zinc-900/60 sm:px-4 sm:py-2.5 flex items-center justify-between text-xs">
                <span id="progress-label" class="font-mono text-zinc-300">01 / 40</span>
                <div class="flex items-center gap-2">
                    <button id="prev-btn" type="button" class="min-h-[38px] sm:min-h-0 rounded-full border border-white/15 px-4 py-1.5 sm:px-3 sm:py-1 font-medium text-zinc-200 hover:border-white/30 hover:text-white cursor-pointer disabled:opacity-35">&larr; Prev</button>
                    <button id="next-btn" type="button" class="min-h-[38px] sm:min-h-0 rounded-full bg-white/10 border border-white/15 px-4 py-1.5 sm:px-3 sm:py-1 font-medium text-white hover:border-white/30 cursor-pointer disabled:opacity-35">Next &rarr;</button>
                </div>
            </div>

            <!-- Question Card -->
            <div id="question-card" class="bento-card rounded-2xl p-5 sm:p-7 space-y-5">
                <div class="border-b border-white/[0.08] pb-3.5 text-xs">
                    <span id="q-domain" class="font-medium text-white">Domain</span>
                </div>

                <div id="question-body" class="space-y-4 sm:space-y-5">
                    <p id="q-instruction" class="rounded-lg border border-white/[0.06] bg-white/[0.025] px-3.5 py-2 text-xs font-medium text-zinc-400"></p>
                    <p id="q-stem" class="text-sm sm:text-base font-normal leading-relaxed text-zinc-100 break-words whitespace-pre-line"></p>
                    <div id="q-image-wrap" class="hidden rounded-xl bg-white p-3 sm:p-4 overflow-x-auto">
                        <img id="q-image" src="" alt="Question figure diagram" class="mx-auto max-h-64 w-auto max-w-full object-contain" />
                    </div>
                    <div id="q-options" class="space-y-2.5"></div>
                    <div id="q-feedback" class="hidden rounded-xl border p-4 text-xs sm:text-sm leading-relaxed break-words"></div>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SCREEN 3: POST-EXAM RESULTS & IMPROVEMENT RECOMMENDATIONS       -->
        <!-- =============================================================== -->
        <section id="results-view" class="hidden mx-auto max-w-3xl space-y-5">
            <div class="anim-rise bento-card rounded-2xl p-5 sm:p-7 space-y-5" style="--d: 20ms;">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/[0.08] pb-4">
                    <div>
                        <span class="text-[10px] font-mono uppercase tracking-widest text-zinc-500">Exam Summary</span>
                        <h2 class="text-lg sm:text-xl font-semibold text-white">Performance Report</h2>
                    </div>
                    <span id="result-badge" class="rounded-full border px-3.5 py-1 text-xs font-semibold">
                        80.00% Target
                    </span>
                </div>

                <!-- Score Telemetry (Shown ONLY after the exam) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-xl border border-white/[0.08] bg-zinc-950/60 p-3.5">
                        <span class="block text-[10px] font-mono uppercase tracking-widest text-zinc-500">Answered</span>
                        <span id="res-answered" class="mt-1 block text-xl font-semibold text-white tabular-nums">0 / 0</span>
                    </div>
                    <div class="rounded-xl border border-white/[0.08] bg-zinc-950/60 p-3.5">
                        <span class="block text-[10px] font-mono uppercase tracking-widest text-zinc-500">Correct</span>
                        <span id="res-correct" class="mt-1 block text-xl font-semibold text-emerald-400 tabular-nums">0</span>
                    </div>
                    <div class="rounded-xl border border-white/[0.08] bg-zinc-950/60 p-3.5">
                        <span class="block text-[10px] font-mono uppercase tracking-widest text-zinc-500">Score</span>
                        <span id="res-score" class="mt-1 block text-xl font-semibold text-white tabular-nums">0.0%</span>
                    </div>
                    <div class="rounded-xl border border-white/[0.08] bg-zinc-950/60 p-3.5">
                        <span class="block text-[10px] font-mono uppercase tracking-widest text-zinc-500">Time Used</span>
                        <span id="res-time" class="mt-1 block text-xl font-semibold text-zinc-200 tabular-nums">00:00</span>
                    </div>
                </div>
            </div>

            <!-- Domain Breakdown -->
            <div class="anim-rise bento-card rounded-2xl p-5 sm:p-6 space-y-4" style="--d: 90ms;">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-mono uppercase tracking-widest text-zinc-400">Score by Domain</h3>
                    <span class="text-xs text-zinc-500">Passing: 80.00%</span>
                </div>
                <div id="domain-bars" class="space-y-3"></div>
            </div>

            <!-- What to Improve Next -->
            <div class="anim-rise bento-card rounded-2xl p-5 sm:p-6 space-y-4" style="--d: 160ms;">
                <div>
                    <span class="text-[10px] font-mono uppercase tracking-widest text-zinc-500">Action Plan</span>
                    <h3 class="text-base font-semibold text-white">What to Improve Next</h3>
                </div>
                <div id="improvement-list" class="space-y-2.5 text-xs sm:text-sm"></div>

                <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-white/[0.08]">
                    <button id="results-new-btn" type="button" class="rounded-full bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-zinc-950 hover:bg-zinc-200 transition-all cursor-pointer">
                        Take Another Test
                    </button>
                    <button id="results-missed-btn" type="button" class="hidden rounded-full border border-white/20 px-5 py-2.5 text-xs sm:text-sm font-medium text-white hover:border-white/40 transition-all cursor-pointer">
                        Retry Missed Questions &rarr;
                    </button>
                </div>
            </div>
        </section>
    </main>

    <script>
        const ALL_DOMAINS = Array.from(document.querySelectorAll('.domain-choice')).map((b) => b.dataset.domain);
        let selectedDomains = new Set(ALL_DOMAINS);
        let selectedMode = 'drill';
        let selectedCount = 10;
        let timerEnabled = true;
        let autoNextEnabled = true;
        let secondsPerItem = 60;

        let questions = [];
        let answersMap = {};
        let currentIndex = 0;
        let timerInterval = null;
        let remainingSeconds = 0;
        let examStartTime = 0;
        let autoNextTimeout = null;

        const setupView = document.getElementById('setup-view');
        const quizView = document.getElementById('quiz-view');
        const resultsView = document.getElementById('results-view');

        const domainButtons = document.querySelectorAll('.domain-choice');
        const resetFilterBtn = document.getElementById('reset-filter-btn');
        const activeFilterLabel = document.getElementById('active-filter-label');
        const totalPreview = document.getElementById('total-preview');
        const countWrapper = document.getElementById('count-wrapper');
        const timerToggleBtn = document.getElementById('timer-toggle-btn');
        const paceWrapper = document.getElementById('pace-wrapper');
        const timerPreviewText = document.getElementById('timer-preview-text');
        const timerPill = document.getElementById('timer-pill');
        const autoNextSetupBtn = document.getElementById('autonext-setup-btn');
        const autoNextQuizBtn = document.getElementById('autonext-quiz-btn');
        const autoNextPreviewText = document.getElementById('autonext-preview-text');
        const generateBtn = document.getElementById('generate-btn');
        const formError = document.getElementById('form-error');

        function formatDurationLong(sec) {
            const h = Math.floor(sec / 3600);
            const m = Math.floor((sec % 3600) / 60);
            const s = sec % 60;
            if (h > 0) return `${h}h ${String(m).padStart(2, '0')}m`;
            return `${m}m ${String(s).padStart(2, '0')}s`;
        }

        function formatClock(sec) {
            const h = Math.floor(sec / 3600);
            const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
            const s = String(sec % 60).padStart(2, '0');
            return h > 0 ? `${String(h).padStart(2, '0')}:${m}:${s}` : `${m}:${s}`;
        }

        function estimatedQuestionCount() {
            if (selectedMode === 'mock_pro') return 170;
            if (selectedMode === 'mock_subpro') return 165;
            if (selectedMode === 'error_log') return selectedCount;
            return selectedDomains.size * selectedCount;
        }

        function computedTimerSeconds(actualCount) {
            if (selectedMode === 'mock_pro' && secondsPerItem === 60) return 190 * 60;
            if (selectedMode === 'mock_subpro' && secondsPerItem === 60) return 160 * 60;
            return actualCount * secondsPerItem;
        }

        function syncDomainUI() {
            domainButtons.forEach((btn) => {
                const isSelected = selectedDomains.has(btn.dataset.domain);
                btn.classList.toggle('is-selected', isSelected);
                btn.setAttribute('aria-pressed', String(isSelected));
                const check = btn.querySelector('.domain-check');
                if (isSelected) {
                    check.classList.add('bg-white', 'text-zinc-950', 'border-white/30');
                    check.classList.remove('bg-transparent', 'text-transparent', 'border-white/20');
                    check.innerHTML = '&check;';
                } else {
                    check.classList.remove('bg-white', 'text-zinc-950', 'border-white/30');
                    check.classList.add('bg-transparent', 'text-transparent', 'border-white/20');
                    check.innerHTML = '';
                }
            });

            const n = selectedDomains.size;
            const allSelected = n === ALL_DOMAINS.length;
            resetFilterBtn.classList.toggle('bg-white', allSelected);
            resetFilterBtn.classList.toggle('text-zinc-950', allSelected);
            resetFilterBtn.classList.toggle('bg-white/[0.06]', !allSelected);
            resetFilterBtn.classList.toggle('text-white', !allSelected);

            const domLabel = allSelected
                ? 'All 4 Domains'
                : (n === 1 ? Array.from(selectedDomains)[0] : `${n} Domains Selected`);
            activeFilterLabel.textContent = domLabel;
            totalPreview.textContent = `${n} \u00d7 ${selectedCount} = ${n * selectedCount} total`;

            if (timerEnabled) {
                const estSec = computedTimerSeconds(estimatedQuestionCount());
                const paceName = secondsPerItem === 30 ? '30s / item' : (secondsPerItem === 90 ? '1.5m / item' : '1m / item');
                timerPreviewText.textContent = `Auto preset: ${formatDurationLong(estSec)} (${paceName})`;
            } else {
                timerPreviewText.textContent = 'Untimed practice (no countdown)';
            }
        }

        domainButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const dom = btn.dataset.domain;
                if (selectedDomains.has(dom)) {
                    if (selectedDomains.size > 1) selectedDomains.delete(dom);
                } else {
                    selectedDomains.add(dom);
                }
                syncDomainUI();
        syncAutoNextUI();
            });
        });

        resetFilterBtn.addEventListener('click', () => {
            selectedDomains = new Set(ALL_DOMAINS);
            syncDomainUI();
        syncAutoNextUI();
        });

        document.querySelectorAll('[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-mode]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                selectedMode = btn.dataset.mode;
                const isMock = selectedMode === 'mock_pro' || selectedMode === 'mock_subpro';
                countWrapper.classList.toggle('hidden', isMock);
                syncDomainUI();
        syncAutoNextUI();
            });
        });

        document.querySelectorAll('[data-count]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-count]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                selectedCount = parseInt(btn.dataset.count, 10);
                syncDomainUI();
        syncAutoNextUI();
            });
        });

        timerToggleBtn.addEventListener('click', () => {
            timerEnabled = !timerEnabled;
            timerToggleBtn.setAttribute('aria-pressed', String(timerEnabled));
            timerToggleBtn.textContent = timerEnabled ? 'Timer: ON' : 'Timer: OFF';
            timerToggleBtn.classList.toggle('bg-white', timerEnabled);
            timerToggleBtn.classList.toggle('text-zinc-950', timerEnabled);
            timerToggleBtn.classList.toggle('border-white', timerEnabled);
            timerToggleBtn.classList.toggle('bg-zinc-900', !timerEnabled);
            timerToggleBtn.classList.toggle('text-zinc-300', !timerEnabled);
            timerToggleBtn.classList.toggle('border-white/15', !timerEnabled);
            paceWrapper.classList.toggle('hidden', !timerEnabled);
            syncDomainUI();
        syncAutoNextUI();
        });

        function syncAutoNextUI() {
            const label = autoNextEnabled ? 'Auto-Next: ON' : 'Auto-Next: OFF';
            autoNextSetupBtn.setAttribute('aria-pressed', String(autoNextEnabled));
            autoNextSetupBtn.textContent = label;
            autoNextSetupBtn.classList.toggle('bg-white', autoNextEnabled);
            autoNextSetupBtn.classList.toggle('text-zinc-950', autoNextEnabled);
            autoNextSetupBtn.classList.toggle('border-white', autoNextEnabled);
            autoNextSetupBtn.classList.toggle('bg-zinc-900', !autoNextEnabled);
            autoNextSetupBtn.classList.toggle('text-zinc-300', !autoNextEnabled);
            autoNextSetupBtn.classList.toggle('border-white/15', !autoNextEnabled);

            autoNextQuizBtn.setAttribute('aria-pressed', String(autoNextEnabled));
            autoNextQuizBtn.textContent = label;
            autoNextQuizBtn.classList.toggle('bg-white/[0.08]', autoNextEnabled);
            autoNextQuizBtn.classList.toggle('text-white', autoNextEnabled);
            autoNextQuizBtn.classList.toggle('bg-transparent', !autoNextEnabled);
            autoNextQuizBtn.classList.toggle('text-zinc-400', !autoNextEnabled);

            autoNextPreviewText.textContent = autoNextEnabled
                ? 'Automatically moves to the next question after answering'
                : 'Manual navigation — stay on the question to read explanations';

            if (!autoNextEnabled) {
                clearTimeout(autoNextTimeout);
            }
        }

        autoNextSetupBtn.addEventListener('click', () => {
            autoNextEnabled = !autoNextEnabled;
            syncAutoNextUI();
        });

        autoNextQuizBtn.addEventListener('click', () => {
            autoNextEnabled = !autoNextEnabled;
            syncAutoNextUI();
        });

        document.querySelectorAll('.pace-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.pace-btn').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                secondsPerItem = parseInt(btn.dataset.pace, 10);
                syncDomainUI();
        syncAutoNextUI();
            });
        });

        document.getElementById('back-to-setup-btn').addEventListener('click', () => {
            clearTimeout(autoNextTimeout);
            clearInterval(timerInterval);
            quizView.classList.add('hidden');
            resultsView.classList.add('hidden');
            setupView.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        document.getElementById('results-new-btn').addEventListener('click', () => {
            resultsView.classList.add('hidden');
            setupView.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        document.getElementById('results-missed-btn').addEventListener('click', () => {
            resultsView.classList.add('hidden');
            setupView.classList.remove('hidden');
            document.querySelector('[data-mode="error_log"]').click();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        document.getElementById('finish-exam-btn').addEventListener('click', finishExam);

        // Cursor spotlight
        document.querySelectorAll('.bento-card').forEach((card) => {
            let queued = false;
            card.addEventListener('pointermove', (e) => {
                if (queued) return;
                queued = true;
                requestAnimationFrame(() => {
                    queued = false;
                    const rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
                    card.style.setProperty('--my', `${e.clientY - rect.top}px`);
                });
            });
        });

        function startTimer(totalQuestionsCount) {
            clearInterval(timerInterval);
            examStartTime = Date.now();

            if (!timerEnabled) {
                timerPill.classList.add('hidden');
                return;
            }

            remainingSeconds = computedTimerSeconds(totalQuestionsCount);
            timerPill.classList.remove('hidden', 'border-amber-400/50', 'text-amber-300', 'border-rose-500/60', 'text-rose-300');
            timerPill.textContent = formatClock(remainingSeconds);

            timerInterval = setInterval(() => {
                if (remainingSeconds > 0) {
                    remainingSeconds--;
                    timerPill.textContent = formatClock(remainingSeconds);
                    if (remainingSeconds <= 30) {
                        timerPill.classList.add('border-rose-500/60', 'text-rose-300');
                    } else if (remainingSeconds <= 120) {
                        timerPill.classList.add('border-amber-400/50', 'text-amber-300');
                    }
                } else {
                    clearInterval(timerInterval);
                    finishExam();
                }
            }, 1000);
        }

        document.getElementById('generator-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            formError.classList.add('hidden');
            generateBtn.disabled = true;
            generateBtn.textContent = 'Generating...';

            try {
                const res = await fetch('/api/questions/generate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        mode: selectedMode,
                        domains: Array.from(selectedDomains),
                        count: selectedCount,
                    }),
                });

                if (!res.ok) throw new Error(`Request failed (${res.status})`);

                const data = await res.json();
                questions = data.questions || [];
                answersMap = {};
                currentIndex = 0;

                if (questions.length === 0) {
                    formError.textContent = selectedMode === 'error_log'
                        ? 'Your Missed Questions queue is empty. Wrong answers from Practice Quiz appear here.'
                        : 'No matching questions found for the selected domains.';
                    formError.classList.remove('hidden');
                } else {
                    setupView.classList.add('hidden');
                    resultsView.classList.add('hidden');
                    quizView.classList.remove('hidden');
                    startTimer(questions.length);
                    renderQuestion(true);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            } catch (err) {
                formError.textContent = `Could not generate questions: ${err.message}`;
                formError.classList.remove('hidden');
            } finally {
                generateBtn.disabled = false;
                generateBtn.innerHTML = 'Generate Questions &rarr;';
            }
        });


        
        function inferInstruction(q) {
            if (q.instruction && q.instruction !== 'Read the item carefully and select the best answer.') {
                return q.instruction;
            }
            const text = q.question || '';
            const ql = text.toLowerCase();
            if (/\bassumption\s*:/i.test(text)) return 'Identify the underlying assumption behind the statement.';
            if (/\bconclusion\s*:/i.test(text)) return 'Determine the logical conclusion that follows from the given statements.';
            if (text.includes('::') || /\bis to\b/i.test(text)) return 'Select the word or pair of words that best completes the analogy.';
            if (/alphabetical order|proper filing/i.test(text)) return 'Arrange the given items in proper alphabetical filing order.';
            if (q.domain === 'Verbal Ability' && /^[1-5A-E]{4,5}$/i.test((q.option_a || '').trim())) {
                return 'Paragraph Organization: Arrange the sentences in logical order to form a coherent paragraph.';
            }
            if (/best supports the statement|ayon sa talata/i.test(text)) return 'Read the passage carefully and choose the statement it best supports.';
            if (/_{3,}/.test(text)) return 'Select the word or phrase that best fills in the blank.';
            if (q.domain === 'Numerical Reasoning') return 'Solve the math problem carefully and choose the correct answer.';
            if (q.domain === 'General Information') return 'Choose the correct answer based on Philippine law, civics, or general information.';
            if (q.domain === 'Verbal Ability' && (q.option_a || '').trim().length >= 10 && !text.includes('No error') && ql.includes(q.option_a.trim().toLowerCase())) {
                return 'Choose the option that best replaces the underlined portion of the sentence (Option A repeats the original text; choose A if no change is needed).';
            }
            return q.instruction || 'Read the item carefully and select the best answer.';
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatStemHtml(q) {
            const raw = q.question || '';
            const spanOpen = '<span class="underline decoration-2 underline-offset-4 decoration-current font-semibold">';
            const spanClose = '</span>';

            if (raw.includes('[[')) {
                return escapeHtml(raw).replace(/\[\[([\s\S]+?)\]\]/g, `${spanOpen}$1${spanClose}`);
            }

            const optA = (q.option_a || '').trim();
            if (q.domain === 'Verbal Ability' && optA.length >= 10 && !raw.includes('No error')) {
                const idx = raw.toLowerCase().indexOf(optA.toLowerCase());
                if (idx !== -1) {
                    const before = raw.slice(0, idx);
                    const match = raw.slice(idx, idx + optA.length);
                    const after = raw.slice(idx + optA.length);
                    return `${escapeHtml(before)}${spanOpen}${escapeHtml(match)}${spanClose}${escapeHtml(after)}`;
                }
            }

            return escapeHtml(raw);
        }

        function renderQuestion(animate = false) {
            const q = questions[currentIndex];
            const body = document.getElementById('question-body');
            if (animate) {
                body.classList.remove('swap-in');
                void body.offsetWidth;
                body.classList.add('swap-in');
            }

            document.getElementById('progress-label').textContent =
                `${String(currentIndex + 1).padStart(2, '0')} / ${String(questions.length).padStart(2, '0')}`;
            document.getElementById('prev-btn').disabled = currentIndex === 0;
            document.getElementById('next-btn').disabled = currentIndex === questions.length - 1;

            document.getElementById('q-domain').textContent = q.domain;
            document.getElementById('q-instruction').textContent = inferInstruction(q);
            document.getElementById('q-stem').innerHTML = formatStemHtml(q);

            const imgWrap = document.getElementById('q-image-wrap');
            const imgEl = document.getElementById('q-image');
            if (q.image_url) {
                imgEl.src = q.image_url;
                imgWrap.classList.remove('hidden');
            } else {
                imgEl.removeAttribute('src');
                imgWrap.classList.add('hidden');
            }

            const optsEl = document.getElementById('q-options');
            const feedbackEl = document.getElementById('q-feedback');
            optsEl.innerHTML = '';

            const opts = [
                { key: 'A', text: q.option_a },
                { key: 'B', text: q.option_b },
                { key: 'C', text: q.option_c },
                { key: 'D', text: q.option_d },
            ];
            if (q.option_e) opts.push({ key: 'E', text: q.option_e });

            const saved = answersMap[currentIndex];

            opts.forEach((opt) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full min-h-[46px] flex items-start gap-3 rounded-xl border border-white/[0.08] bg-zinc-950/60 px-4 py-3 text-left text-sm text-zinc-200 hover:border-white/25 hover:bg-white/[0.04] active:scale-[0.99] transition-all cursor-pointer break-words';

                if (saved) {
                    btn.classList.remove('hover:border-white/25', 'hover:bg-white/[0.04]');
                    if (opt.key === saved.result.correct_answer) {
                        btn.classList.add('border-emerald-500/60', 'bg-emerald-500/10', 'text-emerald-200');
                    } else if (opt.key === saved.selected && !saved.result.correct) {
                        btn.classList.add('border-rose-500/60', 'bg-rose-500/10', 'text-rose-200');
                    } else {
                        btn.classList.add('opacity-45');
                    }
                }

                btn.innerHTML = `<span class="flex h-6 w-6 shrink-0 items-center justify-center rounded border border-white/15 font-mono text-xs text-zinc-400">${opt.key}</span><span class="pt-0.5 min-w-0">${escapeHtml(opt.text)}</span>`;
                btn.addEventListener('click', () => submitAnswer(opt.key));
                optsEl.appendChild(btn);
            });

            if (saved) {
                showFeedback(saved.result);
            } else {
                feedbackEl.classList.add('hidden');
            }
        }

        function submitAnswer(selectedKey) {
            if (answersMap[currentIndex]) return;
            const q = questions[currentIndex];

            const isCorrect = selectedKey === q.correct_answer;
            const nextAttempts = (q.attempts || 0) + 1;
            const nextCorrectCount = (q.correct_count || 0) + (isCorrect ? 1 : 0);
            const nextFlagged = isCorrect
                ? (Boolean(q.flagged_as_error) && nextCorrectCount < 2)
                : true;

            const result = {
                correct: isCorrect,
                correct_answer: q.correct_answer,
                explanation: q.explanation,
                flagged_as_error: nextFlagged,
                attempts: nextAttempts,
                correct_count: nextCorrectCount,
            };

            q.attempts = nextAttempts;
            q.correct_count = nextCorrectCount;
            q.flagged_as_error = nextFlagged;

            answersMap[currentIndex] = { selected: selectedKey, result };
            renderQuestion(false);

            // Persist stats & missed-question status silently in the background.
            fetch(`/api/questions/${q.id}/answer`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ selected: selectedKey }),
                keepalive: true,
            }).catch(() => {});

            clearTimeout(autoNextTimeout);
            if (autoNextEnabled) {
                const answeredIdx = currentIndex;
                autoNextTimeout = setTimeout(() => {
                    if (!autoNextEnabled || currentIndex !== answeredIdx || quizView.classList.contains('hidden')) return;
                    if (currentIndex < questions.length - 1) {
                        currentIndex++;
                        renderQuestion(true);
                    } else {
                        finishExam();
                    }
                }, 900);
            }
        }

        function showFeedback(result) {
            const feedbackEl = document.getElementById('q-feedback');
            feedbackEl.className = `rounded-xl border p-4 text-xs sm:text-sm leading-relaxed break-words ${
                result.correct
                    ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200'
                    : 'border-rose-500/30 bg-rose-500/10 text-rose-200'
            }`;
            const expl = result.explanation ? `<p class="mt-1.5 text-zinc-300">${escapeHtml(result.explanation)}</p>` : '';
            const flagNote = result.flagged_as_error
                ? '<span class="ml-2 inline-block rounded bg-rose-500/20 px-2 py-0.5 text-[11px] text-rose-300">Saved to Missed</span>'
                : '';
            feedbackEl.innerHTML = `<strong class="font-semibold">${result.correct ? 'Correct.' : 'Incorrect.'}</strong> Answer: <strong>${result.correct_answer}</strong>${flagNote}${expl}`;
            feedbackEl.classList.remove('hidden');
        }

        function finishExam() {
            clearTimeout(autoNextTimeout);
            clearInterval(timerInterval);
            const elapsedSec = Math.max(1, Math.round((Date.now() - examStartTime) / 1000));

            const entries = Object.entries(answersMap);
            const answered = entries.length;
            const total = questions.length;
            const correct = entries.filter(([, v]) => v.result.correct).length;
            const pct = total > 0 ? ((correct / total) * 100).toFixed(1) : '0.0';
            const passed = parseFloat(pct) >= 80.0;

            document.getElementById('res-answered').textContent = `${answered} / ${total}`;
            document.getElementById('res-correct').textContent = correct;
            document.getElementById('res-score').textContent = `${pct}%`;
            document.getElementById('res-time').textContent = formatClock(elapsedSec);

            const badge = document.getElementById('result-badge');
            badge.className = `rounded-full border px-3.5 py-1 text-xs font-semibold ${
                passed
                    ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300'
                    : 'border-rose-500/40 bg-rose-500/10 text-rose-300'
            }`;
            badge.textContent = passed ? 'PASSED (\u2265 80.00%)' : 'NEEDS IMPROVEMENT (< 80.00%)';

            // Compute domain & subtopic statistics across ALL questions in the exam
            const domainStats = {};
            const missedSubtopics = {};
            let missedCount = 0;

            questions.forEach((q, idx) => {
                if (!domainStats[q.domain]) domainStats[q.domain] = { total: 0, correct: 0, missed: 0 };
                domainStats[q.domain].total++;

                const ans = answersMap[idx];
                if (ans && ans.result.correct) {
                    domainStats[q.domain].correct++;
                } else {
                    domainStats[q.domain].missed++;
                    if (ans) {
                        missedCount++;
                        const sub = q.subtopic || q.domain;
                        missedSubtopics[sub] = (missedSubtopics[sub] || 0) + 1;
                    }
                }
            });

            // Sort domains weakest first
            const sortedDomains = Object.entries(domainStats).sort((a, b) => {
                const pa = a[1].correct / a[1].total;
                const pb = b[1].correct / b[1].total;
                return pa - pb;
            });

            const barsEl = document.getElementById('domain-bars');
            barsEl.innerHTML = '';
            sortedDomains.forEach(([dom, st]) => {
                const p = Math.round((st.correct / st.total) * 100);
                const barColor = p >= 80 ? 'bg-emerald-400' : (p >= 50 ? 'bg-amber-400' : 'bg-rose-400');
                barsEl.innerHTML += `
                    <div>
                        <div class="flex justify-between text-xs mb-1.5">
                            <span class="font-medium text-zinc-200">${escapeHtml(dom)}</span>
                            <span class="font-mono text-zinc-400">${st.correct}/${st.total} (${p}%)</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-white/[0.07] overflow-hidden">
                            <div class="h-full ${barColor} rounded-full transition-all duration-500" style="width: ${p}%"></div>
                        </div>
                    </div>`;
            });

            // Build "What to Improve Next" recommendations
            const impEl = document.getElementById('improvement-list');
            impEl.innerHTML = '';

            const weakDomains = sortedDomains.filter(([, st]) => (st.correct / st.total) * 100 < 80);
            if (weakDomains.length === 0 && answered === total) {
                impEl.innerHTML = `
                    <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-emerald-200">
                        <strong>Strong performance!</strong> You cleared the 80.00% threshold across every domain. Try a faster timer pace (Speed: 30s/item) or a full 170-item Professional Exam next.
                    </div>`;
            } else {
                weakDomains.forEach(([dom, st], i) => {
                    const p = Math.round((st.correct / st.total) * 100);
                    const priority = i === 0 ? 'Priority 1' : `Priority ${i + 1}`;
                    impEl.innerHTML += `
                        <div class="rounded-xl border border-white/[0.08] bg-zinc-950/60 p-3.5 flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-mono uppercase tracking-widest text-rose-400">${priority}</span>
                                <p class="font-medium text-white mt-0.5">Focus on ${escapeHtml(dom)} (${p}%)</p>
                                <p class="text-xs text-zinc-400 mt-0.5">${st.missed} item(s) missed or unanswered — needs ${Math.max(0, Math.ceil(st.total * 0.8) - st.correct)} more correct to reach 80%.</p>
                            </div>
                        </div>`;
                });

                const topMissedSubs = Object.entries(missedSubtopics).sort((a, b) => b[1] - a[1]).slice(0, 3);
                if (topMissedSubs.length > 0) {
                    const chips = topMissedSubs.map(([sub, cnt]) => `${escapeHtml(sub)} (${cnt})`).join(' • ');
                    impEl.innerHTML += `
                        <div class="rounded-xl border border-white/[0.08] bg-zinc-950/60 p-3.5">
                            <span class="text-[10px] font-mono uppercase tracking-widest text-amber-400">Most Missed Topics</span>
                            <p class="text-xs text-zinc-200 mt-1">${chips}</p>
                        </div>`;
                }
            }

            document.getElementById('results-missed-btn').classList.toggle('hidden', missedCount === 0);

            quizView.classList.add('hidden');
            resultsView.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        document.getElementById('prev-btn').addEventListener('click', () => {
            clearTimeout(autoNextTimeout);
            if (currentIndex > 0) {
                currentIndex--;
                renderQuestion(true);
            }
        });

        document.getElementById('next-btn').addEventListener('click', () => {
            clearTimeout(autoNextTimeout);
            if (currentIndex < questions.length - 1) {
                currentIndex++;
                renderQuestion(true);
            }
        });

        syncDomainUI();
        syncAutoNextUI();
    </script>
</body>
</html>
