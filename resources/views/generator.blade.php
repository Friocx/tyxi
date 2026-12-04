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
            animation: riseIn 0.7s var(--ease-out-expo) forwards;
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
</head>
<body class="antialiased selection:bg-white selection:text-zinc-950 min-h-screen overflow-x-hidden">
    <!-- Minimalist Top Navigation -->
    <header class="sticky top-0 z-30 border-b border-white/[0.06] bg-zinc-950/95">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-5 sm:py-4">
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
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.03] px-2.5 py-1 text-zinc-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span>
                    <span class="hidden sm:inline">Missed:</span>
                    <strong id="flagged-counter" class="font-mono text-white">{{ $flaggedCount }}</strong>
                </span>
                <a href="{{ url('/') }}" class="rounded-full border border-white/12 px-3 py-1.5 font-medium text-zinc-300 hover:border-white/30 hover:text-white transition-colors">
                    &larr; Home
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-5 pb-24 sm:px-5 sm:py-10 sm:pb-12">
        <!-- Mobile Compact Setup Toggle Bar (visible only on < lg when quiz is active or setup collapsed) -->
        <div id="mobile-setup-bar" class="lg:hidden mb-4 hidden">
            <button
                id="toggle-setup-btn"
                type="button"
                class="w-full flex items-center justify-between rounded-2xl border border-white/12 bg-zinc-900/80 px-4 py-3 text-xs font-medium text-zinc-200 active:scale-[0.99] transition-all cursor-pointer"
            >
                <span class="truncate">Setup: <strong id="mobile-setup-summary" class="text-white">All 4 Domains &bull; Practice Quiz</strong></span>
                <span id="toggle-setup-label" class="font-mono text-zinc-400 shrink-0 ml-2">Edit &darr;</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:gap-6">
            <!-- Left Sidebar: 4 Clean Domain Choices & Controls -->
            <aside id="setup-panel" class="lg:col-span-5 space-y-4 sm:space-y-5">
                <!-- 4 Choices with Descriptions -->
                <div class="anim-rise bento-card rounded-2xl p-4 sm:p-5 space-y-3" style="--d: 40ms;">
                    <div class="flex items-center justify-between border-b border-white/[0.07] pb-3">
                        <div>
                            <span class="text-[10px] font-mono uppercase tracking-widest text-zinc-500">Choose Test</span>
                            <h1 class="text-sm font-semibold text-white">4 Exam Domains</h1>
                        </div>
                        <button
                            id="reset-filter-btn"
                            type="button"
                            class="rounded-full border border-white/15 bg-white/[0.06] px-3.5 py-1.5 text-xs font-medium text-white hover:bg-white/[0.12] transition-colors cursor-pointer"
                        >
                            All ({{ $totalQuestions }})
                        </button>
                    </div>

                    <div id="domain-choices" class="space-y-2">
                        @foreach ($domains as $d)
                            <button
                                type="button"
                                data-domain="{{ $d['domain'] }}"
                                class="domain-choice w-full rounded-xl border border-white/[0.07] bg-zinc-950/60 p-3.5 text-left hover:border-white/25 active:scale-[0.99] transition-all cursor-pointer"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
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

                <!-- Study Mode & Generation Settings -->
                <form id="generator-form" class="anim-rise bento-card rounded-2xl p-4 sm:p-5 space-y-4" style="--d: 120ms;">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-mono uppercase tracking-widest text-zinc-500">Session Setup</span>
                        <span id="active-filter-label" class="text-xs font-medium text-zinc-300 truncate max-w-[180px]">All 4 Domains</span>
                    </div>

                    <!-- Mode Pills -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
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
                        <span class="block text-xs text-zinc-400">Questions per set</span>
                        <div class="grid grid-cols-4 gap-2 text-xs">
                            <button type="button" data-count="10" class="count-btn pill-btn is-active rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">10</button>
                            <button type="button" data-count="20" class="count-btn pill-btn rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">20</button>
                            <button type="button" data-count="50" class="count-btn pill-btn rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">50</button>
                            <button type="button" data-count="100" class="count-btn pill-btn rounded-lg border border-white/10 bg-zinc-950/60 py-2.5 font-mono font-medium text-zinc-300 cursor-pointer">100</button>
                        </div>
                    </div>

                    <div id="form-error" class="hidden rounded-xl border border-rose-500/40 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-200"></div>

                    <button
                        id="generate-btn"
                        type="submit"
                        class="w-full min-h-[46px] rounded-full bg-white px-5 py-3 text-sm font-semibold text-zinc-950 transition-all hover:bg-zinc-200 active:scale-[0.98] cursor-pointer"
                    >
                        Generate Questions &rarr;
                    </button>
                </form>
            </aside>

            <!-- Right Stage: Active Question & Session Telemetry -->
            <section class="lg:col-span-7 space-y-4 sm:space-y-5 min-w-0">
                <!-- Minimalist Telemetry Strip -->
                <div class="anim-rise grid grid-cols-3 gap-2.5 sm:gap-3" style="--d: 80ms;">
                    <div class="bento-card rounded-2xl px-3 py-3 sm:px-4 sm:py-3.5">
                        <span class="block text-[10px] font-mono uppercase tracking-widest text-zinc-500">Answered</span>
                        <span id="stat-answered" class="mt-1 block text-lg sm:text-xl font-semibold text-white tabular-nums">0</span>
                    </div>
                    <div class="bento-card rounded-2xl px-3 py-3 sm:px-4 sm:py-3.5">
                        <span class="block text-[10px] font-mono uppercase tracking-widest text-zinc-500">Correct</span>
                        <span id="stat-correct" class="mt-1 block text-lg sm:text-xl font-semibold text-emerald-400 tabular-nums">0</span>
                    </div>
                    <div class="bento-card rounded-2xl px-3 py-3 sm:px-4 sm:py-3.5">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] font-mono uppercase tracking-widest text-zinc-500">Score</span>
                            <span id="timer-display" class="font-mono text-[10px] sm:text-[11px] text-zinc-300 hidden">00:00:00</span>
                        </div>
                        <span id="stat-score" class="mt-1 block text-lg sm:text-xl font-semibold text-white tabular-nums">0.0%</span>
                    </div>
                </div>

                <!-- Empty State -->
                <div id="empty-state" class="anim-rise bento-card rounded-2xl p-8 sm:p-12 text-center space-y-2" style="--d: 160ms;">
                    <span class="inline-block font-mono text-[11px] uppercase tracking-widest text-zinc-500">Ready</span>
                    <h2 class="text-base font-semibold text-white">Choose a domain to begin</h2>
                    <p class="text-xs sm:text-sm text-zinc-400 max-w-md mx-auto leading-relaxed">
                        Pick any of the 4 exam domains (or keep <strong class="text-white">All</strong> selected) and tap <strong class="text-white">Generate Questions</strong>.
                    </p>
                </div>

                <!-- Active Quiz Card -->
                <div id="quiz-container" class="hidden space-y-4">
                    <!-- Nav Bar: fixed bottom thumb-bar on mobile, inline top bar on sm+ -->
                    <div class="fixed bottom-0 inset-x-0 z-30 border-t border-white/10 bg-zinc-950/95 px-4 py-3 sm:static sm:z-auto sm:rounded-xl sm:border sm:border-white/[0.08] sm:bg-zinc-900/60 sm:px-4 sm:py-2.5 flex items-center justify-between text-xs">
                        <span id="progress-label" class="font-mono text-zinc-300">01 / 10</span>
                        <div class="flex items-center gap-2">
                            <button id="prev-btn" type="button" class="min-h-[38px] sm:min-h-0 rounded-full border border-white/15 px-4 py-1.5 sm:px-3 sm:py-1 font-medium text-zinc-200 hover:border-white/30 hover:text-white cursor-pointer disabled:opacity-35">&larr; Prev</button>
                            <button id="next-btn" type="button" class="min-h-[38px] sm:min-h-0 rounded-full bg-white/10 border border-white/15 px-4 py-1.5 sm:px-3 sm:py-1 font-medium text-white hover:border-white/30 cursor-pointer disabled:opacity-35">Next &rarr;</button>
                        </div>
                    </div>

                    <div id="question-card" class="bento-card rounded-2xl p-4 sm:p-7 space-y-4 sm:space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/[0.08] pb-3 text-xs">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span id="q-code" class="font-mono text-zinc-400">NUM_001</span>
                                <span class="text-zinc-600">/</span>
                                <span id="q-domain" class="font-medium text-white">Domain</span>
                                <span class="text-zinc-600">/</span>
                                <span id="q-subtopic" class="text-zinc-400">Subtopic</span>
                            </div>
                            <span id="q-source" class="text-[11px] font-mono text-zinc-500 truncate max-w-full sm:max-w-[200px]"></span>
                        </div>

                        <div id="question-body" class="space-y-4 sm:space-y-5">
                            <p id="q-stem" class="text-sm sm:text-base font-normal leading-relaxed text-zinc-100 break-words"></p>
                            <div id="q-options" class="space-y-2.5"></div>
                            <div id="q-feedback" class="hidden rounded-xl border p-4 text-xs sm:text-sm leading-relaxed break-words"></div>
                        </div>
                    </div>

                    <!-- Domain Analytics -->
                    <div id="domain-analytics" class="hidden bento-card rounded-2xl p-4 sm:p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-[11px] font-mono uppercase tracking-widest text-zinc-500">Domain Breakdown</h3>
                            <span id="passing-banner" class="text-xs text-zinc-400">Target: 80.00%</span>
                        </div>
                        <div id="domain-bars" class="space-y-2.5"></div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
        let selectedDomain = 'all';
        let selectedMode = 'drill';
        let selectedCount = 10;

        let questions = [];
        let answersMap = {};
        let currentIndex = 0;
        let timerInterval = null;
        let remainingSeconds = 0;

        const domainButtons = document.querySelectorAll('.domain-choice');
        const activeFilterLabel = document.getElementById('active-filter-label');
        const countWrapper = document.getElementById('count-wrapper');
        const emptyState = document.getElementById('empty-state');
        const quizContainer = document.getElementById('quiz-container');
        const timerDisplay = document.getElementById('timer-display');
        const generateBtn = document.getElementById('generate-btn');
        const formError = document.getElementById('form-error');
        const setupPanel = document.getElementById('setup-panel');
        const mobileSetupBar = document.getElementById('mobile-setup-bar');
        const mobileSetupSummary = document.getElementById('mobile-setup-summary');
        const toggleSetupBtn = document.getElementById('toggle-setup-btn');
        const toggleSetupLabel = document.getElementById('toggle-setup-label');

        const MODE_LABELS = {
            drill: 'Practice Quiz',
            error_log: 'Missed Questions',
            mock_pro: 'Professional Exam',
            mock_subpro: 'Sub-Professional',
        };

        function updateMobileSummary() {
            const domLabel = selectedDomain === 'all' ? 'All 4 Domains' : selectedDomain;
            mobileSetupSummary.textContent = `${domLabel} \u2022 ${MODE_LABELS[selectedMode]}`;
        }

        toggleSetupBtn.addEventListener('click', () => {
            const isHidden = setupPanel.classList.toggle('hidden');
            toggleSetupLabel.textContent = isHidden ? 'Edit \u2193' : 'Hide \u2191';
        });

        // 4 Domain choices
        domainButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                domainButtons.forEach((b) => b.classList.remove('is-selected'));
                btn.classList.add('is-selected');
                selectedDomain = btn.dataset.domain;
                activeFilterLabel.textContent = selectedDomain;
                updateMobileSummary();
            });
        });

        document.getElementById('reset-filter-btn').addEventListener('click', () => {
            domainButtons.forEach((b) => b.classList.remove('is-selected'));
            selectedDomain = 'all';
            activeFilterLabel.textContent = 'All 4 Domains';
            updateMobileSummary();
        });

        // Mode pills
        document.querySelectorAll('[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-mode]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                selectedMode = btn.dataset.mode;
                const isMock = selectedMode === 'mock_pro' || selectedMode === 'mock_subpro';
                countWrapper.classList.toggle('hidden', isMock);
                updateMobileSummary();
            });
        });

        // Count pills
        document.querySelectorAll('[data-count]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-count]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                selectedCount = parseInt(btn.dataset.count, 10);
            });
        });

        // Subtle cursor spotlight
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

        function formatTime(sec) {
            const h = String(Math.floor(sec / 3600)).padStart(2, '0');
            const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
            const s = String(sec % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        function startTimer(mode) {
            clearInterval(timerInterval);
            if (mode === 'mock_pro') {
                remainingSeconds = 190 * 60;
            } else if (mode === 'mock_subpro') {
                remainingSeconds = 160 * 60;
            } else {
                timerDisplay.classList.add('hidden');
                return;
            }
            timerDisplay.classList.remove('hidden');
            timerDisplay.textContent = formatTime(remainingSeconds);
            timerInterval = setInterval(() => {
                if (remainingSeconds > 0) {
                    remainingSeconds--;
                    timerDisplay.textContent = formatTime(remainingSeconds);
                } else {
                    clearInterval(timerInterval);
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
                        domain: selectedDomain,
                        count: selectedCount,
                    }),
                });

                if (!res.ok) {
                    throw new Error(`Request failed (${res.status})`);
                }

                const data = await res.json();
                questions = data.questions || [];
                answersMap = {};
                currentIndex = 0;

                if (questions.length === 0) {
                    emptyState.classList.remove('hidden');
                    emptyState.querySelector('h2').textContent = 'No matching questions found';
                    emptyState.querySelector('p').textContent = selectedMode === 'error_log'
                        ? 'Your Missed Questions queue is empty. Wrong answers from Practice Quiz appear here.'
                        : 'Try selecting All 4 Domains.';
                    quizContainer.classList.add('hidden');
                } else {
                    emptyState.classList.add('hidden');
                    quizContainer.classList.remove('hidden');
                    startTimer(selectedMode);
                    updateStats();
                    renderQuestion(true);

                    // On mobile/tablet (<1024px), collapse setup panel & scroll straight to the question
                    if (window.innerWidth < 1024) {
                        updateMobileSummary();
                        mobileSetupBar.classList.remove('hidden');
                        setupPanel.classList.add('hidden');
                        toggleSetupLabel.textContent = 'Edit \u2193';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                }
            } catch (err) {
                formError.textContent = `Could not generate questions: ${err.message}`;
                formError.classList.remove('hidden');
            } finally {
                generateBtn.disabled = false;
                generateBtn.innerHTML = 'Generate Questions &rarr;';
            }
        });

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

            document.getElementById('q-code').textContent = q.code;
            document.getElementById('q-domain').textContent = q.domain;
            document.getElementById('q-subtopic').textContent = q.subtopic || 'General';
            document.getElementById('q-source').textContent = q.source_file;
            document.getElementById('q-stem').textContent = q.question;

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

        async function submitAnswer(selectedKey) {
            if (answersMap[currentIndex]) return;
            const q = questions[currentIndex];

            const res = await fetch(`/api/questions/${q.id}/answer`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ selected: selectedKey }),
            });
            if (!res.ok) return;
            const result = await res.json();
            answersMap[currentIndex] = { selected: selectedKey, result };
            renderQuestion(false);
            updateStats();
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

        function updateStats() {
            const entries = Object.entries(answersMap);
            const answered = entries.length;
            const correct = entries.filter(([, v]) => v.result.correct).length;
            const pct = answered > 0 ? ((correct / answered) * 100).toFixed(1) : '0.0';

            document.getElementById('stat-answered').textContent = answered;
            document.getElementById('stat-correct').textContent = correct;
            document.getElementById('stat-score').textContent = `${pct}%`;

            const banner = document.getElementById('passing-banner');
            if (answered > 0) {
                const passed = parseFloat(pct) >= 80.0;
                banner.innerHTML = passed
                    ? `<span class="text-emerald-400 font-medium">Above 80.00% threshold</span>`
                    : `<span class="text-rose-400 font-medium">Below 80.00% threshold</span>`;
            }

            const domainStats = {};
            entries.forEach(([idx, v]) => {
                const dom = questions[idx].domain;
                if (!domainStats[dom]) domainStats[dom] = { total: 0, correct: 0 };
                domainStats[dom].total++;
                if (v.result.correct) domainStats[dom].correct++;
            });

            const analyticsEl = document.getElementById('domain-analytics');
            const barsEl = document.getElementById('domain-bars');
            if (answered > 0) {
                analyticsEl.classList.remove('hidden');
                barsEl.innerHTML = '';
                Object.entries(domainStats).forEach(([dom, st]) => {
                    const p = Math.round((st.correct / st.total) * 100);
                    const barColor = p >= 80 ? 'bg-emerald-400' : 'bg-rose-400';
                    barsEl.innerHTML += `
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-zinc-300">${escapeHtml(dom)}</span>
                                <span class="font-mono text-zinc-400">${st.correct}/${st.total} (${p}%)</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-white/[0.07] overflow-hidden">
                                <div class="h-full ${barColor} rounded-full transition-all duration-500" style="width: ${p}%"></div>
                            </div>
                        </div>`;
                });
            }
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        document.getElementById('prev-btn').addEventListener('click', () => {
            if (currentIndex > 0) {
                currentIndex--;
                renderQuestion(true);
            }
        });

        document.getElementById('next-btn').addEventListener('click', () => {
            if (currentIndex < questions.length - 1) {
                currentIndex++;
                renderQuestion(true);
            }
        });
    </script>
</body>
</html>
