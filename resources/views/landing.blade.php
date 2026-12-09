<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CSE Master — Philippine Civil Service Exam Engine</title>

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

        /* Subtle top radial light — zero heavy blur layers */
        .hero-radial {
            background: radial-gradient(60% 50% at 50% 0%, rgba(255, 255, 255, 0.065) 0%, rgba(9, 9, 11, 0) 100%);
        }

        /* Staggered hero entrance */
        @keyframes riseIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .anim-rise {
            opacity: 0;
            animation: riseIn 0.8s var(--ease-out-expo) forwards;
            animation-delay: var(--d, 0ms);
        }

        /* Scroll-triggered reveal */
        .reveal {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.75s var(--ease-out-expo), transform 0.75s var(--ease-out-expo);
            transition-delay: var(--d, 0ms);
        }
        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Minimalist cursor spotlight on bento cards */
        .bento-card {
            position: relative;
            background: rgba(24, 24, 27, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: border-color 280ms ease, transform 280ms var(--ease-out-expo);
        }
        .bento-card::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            transition: opacity 300ms ease;
            background: radial-gradient(340px circle at var(--mx, 50%) var(--my, 50%), rgba(255, 255, 255, 0.07), transparent 65%);
        }
        .bento-card:hover {
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        .bento-card:hover::before {
            opacity: 1;
        }

        /* Infinite smooth ticker */
        @keyframes marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        .ticker-track {
            display: flex;
            width: max-content;
            animation: marquee 32s linear infinite;
        }
        .ticker-wrap:hover .ticker-track {
            animation-play-state: paused;
        }

        /* Sample card transition */
        @keyframes slideSwap {
            from { opacity: 0; transform: translateX(10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .swap-in {
            animation: slideSwap 0.35s var(--ease-out-expo) forwards;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-rise, .reveal, .ticker-track, .swap-in {
                animation: none !important;
                transition: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
        }
    </style>
    @include('partials.theme-pack')
</head>
<body class="antialiased selection:bg-white selection:text-zinc-950 overflow-x-hidden">
    <!-- Minimalist Navigation -->
    <header class="sticky top-0 z-40 border-b border-white/[0.06] bg-zinc-950/90">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-4">
            <a href="#top" class="flex items-center gap-2.5 group">
                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-white text-[10px] font-black tracking-tighter text-zinc-950 transition-transform duration-300 group-hover:scale-105">
                    CS
                </span>
                <span class="text-sm font-semibold tracking-tight text-zinc-100">
                    CSE Master
                </span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-xs font-medium text-zinc-400">
                <a href="#domains" class="hover:text-white transition-colors">Domains</a>
                <a href="#modes" class="hover:text-white transition-colors">Modes</a>
                <a href="#notes" class="hover:text-white transition-colors">Notes</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @include('partials.theme-switcher')
                <a
                    href="{{ route('generator') }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-zinc-950 transition-all hover:bg-zinc-200 active:scale-[0.98]"
                >
                    Launch Generator
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>
    </header>

    <main id="top" class="relative hero-radial">
        <!-- Minimalist Centered-Split Hero -->
        <section class="mx-auto max-w-5xl px-5 pt-20 pb-20 sm:pt-28 sm:pb-24">
            <div class="max-w-3xl space-y-6">
                <div class="anim-rise inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.03] px-3 py-1 text-[11px] font-medium text-zinc-300" style="--d: 40ms;">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ $sourceCount }} reviewer sources indexed</span>
                    <span class="text-zinc-600">/</span>
                    <span class="font-mono text-zinc-400">{{ number_format($questionCount ?? 0) }} unique items</span>
                </div>

                <h1 class="anim-rise text-4xl font-semibold tracking-[-0.035em] text-white sm:text-6xl sm:leading-[1.05]" style="--d: 110ms;">
                    Master the Philippine<br>
                    <span class="text-zinc-400">Civil Service Exam.</span>
                </h1>

                <p class="anim-rise max-w-xl text-base leading-relaxed text-zinc-400 sm:text-lg" style="--d: 180ms;">
                    A distraction-free self-study engine built directly from your PDF and DOCX reviewer archive. Focused drills, timed mock simulations, and spaced-repetition error tracking.
                </p>

                <div class="anim-rise flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 pt-2" style="--d: 250ms;">
                    <a
                        href="{{ route('generator') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-zinc-950 transition-all hover:bg-zinc-200 active:scale-[0.98]"
                    >
                        Start Practicing
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a
                        href="#live-sample"
                        class="inline-flex items-center justify-center gap-2 rounded-full border border-white/12 px-6 py-3 text-sm font-medium text-zinc-300 transition-colors hover:border-white/30 hover:text-white"
                    >
                        Try Sample Question
                    </a>
                </div>
            </div>

            <!-- Minimalist Telemetry Bar -->
            <div class="anim-rise mt-16 grid grid-cols-2 gap-6 border-y border-white/[0.08] py-7 sm:grid-cols-4" style="--d: 340ms;">
                <div>
                    <div class="text-[11px] uppercase tracking-widest text-zinc-500">Question Bank</div>
                    <div class="mt-1.5 text-2xl font-semibold tracking-tight text-white tabular-nums">
                        <span data-count-to="{{ $questionCount ?? 0 }}">0</span>
                    </div>
                </div>
                <div>
                    <div class="text-[11px] uppercase tracking-widest text-zinc-500">Source Files</div>
                    <div class="mt-1.5 text-2xl font-semibold tracking-tight text-white tabular-nums">
                        <span data-count-to="{{ $sourceCount }}">0</span>
                    </div>
                </div>
                <div>
                    <div class="text-[11px] uppercase tracking-widest text-zinc-500">Mock Format</div>
                    <div class="mt-1.5 text-2xl font-semibold tracking-tight text-white tabular-nums">170 / 165</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase tracking-widest text-zinc-500">Passing Target</div>
                    <div class="mt-1.5 flex items-center gap-2 text-2xl font-semibold tracking-tight text-emerald-400 tabular-nums">
                        80.00%
                    </div>
                </div>
            </div>
        </section>

        <!-- Minimalist Ticker -->
        <div class="ticker-wrap border-b border-white/[0.06] bg-white/[0.015] py-3 overflow-hidden select-none">
            <div class="ticker-track text-xs font-mono tracking-wider text-zinc-500 uppercase">
                <span class="mx-6">Numerical Reasoning</span> &bull;
                <span class="mx-6">Verbal Ability</span> &bull;
                <span class="mx-6">Analytical &amp; Clerical</span> &bull;
                <span class="mx-6">1987 Constitution</span> &bull;
                <span class="mx-6">RA 6713 Code of Conduct</span> &bull;
                <span class="mx-6">1/A + 1/B = 1/T</span> &bull;
                <span class="mx-6">80.00% Passing Threshold</span> &bull;
                <span class="mx-6">Numerical Reasoning</span> &bull;
                <span class="mx-6">Verbal Ability</span> &bull;
                <span class="mx-6">Analytical &amp; Clerical</span> &bull;
                <span class="mx-6">1987 Constitution</span> &bull;
                <span class="mx-6">RA 6713 Code of Conduct</span> &bull;
                <span class="mx-6">1/A + 1/B = 1/T</span> &bull;
                <span class="mx-6">80.00% Passing Threshold</span> &bull;
            </div>
        </div>

        <!-- Interactive Live Sample -->
        <section id="live-sample" class="mx-auto max-w-5xl px-5 py-20 sm:py-24">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-start">
                <div class="reveal lg:col-span-5 space-y-3" style="--d: 40ms;">
                    <span class="text-[11px] font-mono uppercase tracking-widest text-zinc-500">Interactive Preview</span>
                    <h2 class="text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                        Instant rationale on every attempt.
                    </h2>
                    <p class="text-sm leading-relaxed text-zinc-400">
                        Test the practice loop right here. Every missed question in the full generator is automatically queued for spaced repetition until you solve it twice.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('generator') }}" class="text-xs font-semibold text-white underline underline-offset-4 decoration-zinc-600 hover:decoration-white transition-colors">
                            Open full {{ number_format($questionCount ?? 0) }}-question bank &rarr;
                        </a>
                    </div>
                </div>

                <div class="reveal lg:col-span-7" style="--d: 120ms;">
                    <div id="sample-card" class="bento-card rounded-2xl p-6 sm:p-7">
                        <div class="flex items-center justify-between border-b border-white/[0.08] pb-4 text-xs">
                            <div class="flex items-center gap-2.5">
                                <span id="sample-domain" class="font-medium text-white">Numerical Reasoning</span>
                                <span class="text-zinc-600">/</span>
                                <span id="sample-subtopic" class="text-zinc-400">Work Problems</span>
                            </div>
                            <span id="sample-counter" class="font-mono text-zinc-500">01 / 03</span>
                        </div>

                        <div id="sample-body" class="mt-6 space-y-5">
                            <p id="sample-question" class="text-sm sm:text-base font-normal leading-relaxed text-zinc-100"></p>
                            <div id="sample-options" class="space-y-2"></div>
                            <div id="sample-feedback" class="hidden rounded-xl border p-3.5 text-xs sm:text-sm leading-relaxed"></div>
                        </div>

                        <div class="mt-6 flex items-center justify-between border-t border-white/[0.08] pt-4">
                            <span class="text-[11px] text-zinc-500">Select an option to check</span>
                            <button
                                id="next-sample-btn"
                                type="button"
                                class="text-xs font-medium text-zinc-300 hover:text-white transition-colors cursor-pointer"
                            >
                                Next question &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4 Domains Bento Grid -->
        <section id="domains" class="mx-auto max-w-5xl px-5 py-16 sm:py-20 border-t border-white/[0.06]">
            <div class="reveal flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="text-[11px] font-mono uppercase tracking-widest text-zinc-500">Coverage</span>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-white">Four Exam Domains</h2>
                </div>
                <p class="text-xs text-zinc-400 max-w-xs">
                    Deduplicated across 2018–2021 editions with per-domain accuracy tracking.
                </p>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="reveal bento-card rounded-2xl p-5" style="--d: 40ms;">
                    <span class="font-mono text-[11px] text-zinc-500">01</span>
                    <h3 class="mt-4 text-sm font-semibold text-white">Numerical Reasoning</h3>
                    <p class="mt-2 text-xs leading-relaxed text-zinc-400">
                        Number series, work &amp; age problems, motion, mixtures, and percentages.
                    </p>
                </div>

                <div class="reveal bento-card rounded-2xl p-5" style="--d: 100ms;">
                    <span class="font-mono text-[11px] text-zinc-500">02</span>
                    <h3 class="mt-4 text-sm font-semibold text-white">Verbal Ability</h3>
                    <p class="mt-2 text-xs leading-relaxed text-zinc-400">
                        Grammar, vocabulary in context, paragraph organization, and comprehension.
                    </p>
                </div>

                <div class="reveal bento-card rounded-2xl p-5" style="--d: 160ms;">
                    <span class="font-mono text-[11px] text-zinc-500">03</span>
                    <h3 class="mt-4 text-sm font-semibold text-white">Analytical &amp; Clerical</h3>
                    <p class="mt-2 text-xs leading-relaxed text-zinc-400">
                        Word analogies, logical reasoning, data interpretation, and filing rules.
                    </p>
                </div>

                <div class="reveal bento-card rounded-2xl p-5" style="--d: 220ms;">
                    <span class="font-mono text-[11px] text-zinc-500">04</span>
                    <h3 class="mt-4 text-sm font-semibold text-white">General Information</h3>
                    <p class="mt-2 text-xs leading-relaxed text-zinc-400">
                        1987 Constitution, RA 6713 Code of Conduct, Peace &amp; Environment.
                    </p>
                </div>
            </div>
        </section>

        <!-- Study Modes + Compressed Notes -->
        <section id="modes" class="mx-auto max-w-5xl px-5 py-16 sm:py-20 border-t border-white/[0.06]">
            <div class="grid grid-cols-1 gap-12 md:grid-cols-2">
                <div class="reveal space-y-6" style="--d: 40ms;">
                    <div>
                        <span class="text-[11px] font-mono uppercase tracking-widest text-zinc-500">Study Modes</span>
                        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-white">Deliberate Practice</h2>
                    </div>

                    <div class="divide-y divide-white/[0.07] border-y border-white/[0.07]">
                        <div class="py-4">
                            <h3 class="text-sm font-medium text-white">Domain Drill</h3>
                            <p class="mt-1 text-xs leading-relaxed text-zinc-400">10, 20, 50, or 100 targeted questions filtered by category or source file.</p>
                        </div>
                        <div class="py-4">
                            <h3 class="text-sm font-medium text-white">Timed Mock Exam</h3>
                            <p class="mt-1 text-xs leading-relaxed text-zinc-400">170 items in 3h 10m (Professional) or 165 items in 2h 40m (Sub-Professional).</p>
                        </div>
                        <div class="py-4">
                            <h3 class="text-sm font-medium text-white">Spaced-Repetition Error Log</h3>
                            <p class="mt-1 text-xs leading-relaxed text-zinc-400">Auto-flags missed questions until answered correctly twice.</p>
                        </div>
                    </div>
                </div>

                <div id="notes" class="reveal space-y-6" style="--d: 120ms;">
                    <div>
                        <span class="text-[11px] font-mono uppercase tracking-widest text-zinc-500">High-Yield Notes</span>
                        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-white">Essential References</h2>
                    </div>

                    <div class="space-y-3">
                        <div class="bento-card rounded-xl p-4">
                            <div class="flex items-center justify-between text-xs font-medium text-white">
                                <span>1987 Constitution</span>
                                <span class="font-mono text-zinc-500">1/3 &bull; 2/3 &bull; 30d</span>
                            </div>
                            <p class="mt-1.5 text-xs text-zinc-400">Impeachment votes, presidential veto window, 24 senators, CSC/COMELEC/COA terms.</p>
                        </div>

                        <div class="bento-card rounded-xl p-4">
                            <div class="flex items-center justify-between text-xs font-medium text-white">
                                <span>RA 6713 Code of Conduct</span>
                                <span class="font-mono text-zinc-500">8 Norms &bull; SALN</span>
                            </div>
                            <p class="mt-1.5 text-xs text-zinc-400">SALN filing deadlines (30 days / April 30), gift prohibitions, 60-day divestment.</p>
                        </div>

                        <div class="bento-card rounded-xl p-4">
                            <div class="flex items-center justify-between text-xs font-medium text-white">
                                <span>Math Heuristics</span>
                                <span class="font-mono text-zinc-500">1/A + 1/B = 1/T</span>
                            </div>
                            <p class="mt-1.5 text-xs text-zinc-400">Work rates, uniform motion (D = r &times; t), age tables, and series step checks.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Minimal Footer -->
    <footer class="border-t border-white/[0.06] py-8">
        <div class="mx-auto flex max-w-5xl flex-col items-center justify-between gap-3 px-5 text-[11px] text-zinc-500 sm:flex-row">
            <span>CSE Master &mdash; Local Philippine Civil Service Exam Reviewer</span>
            <span>Laravel {{ app()->version() }} &bull; {{ number_format($questionCount ?? 0) }} Questions</span>
        </div>
    </footer>

    <script>
        // Scroll reveal observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));

        // Animated counters
        document.querySelectorAll('[data-count-to]').forEach((el) => {
            const target = parseInt(el.dataset.countTo, 10) || 0;
            if (target === 0) {
                el.textContent = '0';
                return;
            }
            const duration = 900;
            const start = performance.now();
            function tick(now) {
                const p = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.round(target * eased).toLocaleString();
                if (p < 1) requestAnimationFrame(tick);
            }
            requestAnimationFrame(tick);
        });

        // Subtle cursor spotlight on bento cards (rAF-throttled)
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

        // Live Sample Quiz
        const samples = [
            {
                domain: 'Numerical Reasoning',
                subtopic: 'Work Problems',
                question: 'Pipe A can fill a tank in 6 hours, while Pipe B can fill the same tank in 3 hours. If both pipes are opened together, how many hours will it take to fill the tank?',
                options: [
                    { key: 'A', text: '1.5 hours' },
                    { key: 'B', text: '2.0 hours' },
                    { key: 'C', text: '4.5 hours' },
                    { key: 'D', text: '9.0 hours' }
                ],
                answer: 'B',
                rationale: '1/6 + 1/3 = 3/6 = 1/2. Taking the reciprocal gives 2.0 hours.'
            },
            {
                domain: 'General Information',
                subtopic: '1987 Constitution',
                question: 'Under the 1987 Philippine Constitution, what vote of all Members of the Senate is required to convict an impeached official?',
                options: [
                    { key: 'A', text: 'Majority vote' },
                    { key: 'B', text: 'One-third (1/3) vote' },
                    { key: 'C', text: 'Two-thirds (2/3) vote' },
                    { key: 'D', text: 'Three-fourths (3/4) vote' }
                ],
                answer: 'C',
                rationale: 'Article XI, Section 3(6) requires the concurrence of two-thirds (2/3) of all Members of the Senate.'
            },
            {
                domain: 'Verbal Ability',
                subtopic: 'Grammar & Usage',
                question: 'Neither the regional director nor the administrative officers _____ notified about the rescheduled examination.',
                options: [
                    { key: 'A', text: 'was' },
                    { key: 'B', text: 'were' },
                    { key: 'C', text: 'has been' },
                    { key: 'D', text: 'is being' }
                ],
                answer: 'B',
                rationale: 'With "neither...nor", the verb agrees with the nearer subject ("officers"), so "were" is correct.'
            }
        ];

        let currentIdx = 0;
        let answered = false;

        const domainEl = document.getElementById('sample-domain');
        const subtopicEl = document.getElementById('sample-subtopic');
        const counterEl = document.getElementById('sample-counter');
        const bodyEl = document.getElementById('sample-body');
        const questionEl = document.getElementById('sample-question');
        const optionsEl = document.getElementById('sample-options');
        const feedbackEl = document.getElementById('sample-feedback');
        const nextBtn = document.getElementById('next-sample-btn');

        function renderSample(animate = false) {
            const item = samples[currentIdx];
            answered = false;

            if (animate) {
                bodyEl.classList.remove('swap-in');
                void bodyEl.offsetWidth;
                bodyEl.classList.add('swap-in');
            }

            domainEl.textContent = item.domain;
            subtopicEl.textContent = item.subtopic;
            counterEl.textContent = `${String(currentIdx + 1).padStart(2, '0')} / ${String(samples.length).padStart(2, '0')}`;
            questionEl.textContent = item.question;
            feedbackEl.classList.add('hidden');
            feedbackEl.textContent = '';

            optionsEl.innerHTML = '';
            item.options.forEach((opt) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full min-h-[44px] flex items-center gap-3 rounded-xl border border-white/[0.08] bg-zinc-950/60 px-3.5 py-3 text-left text-xs sm:text-sm text-zinc-200 hover:border-white/25 hover:bg-white/[0.04] transition-all cursor-pointer break-words';
                btn.innerHTML = `<span class="flex h-5 w-5 shrink-0 items-center justify-center rounded border border-white/15 font-mono text-[11px] text-zinc-400">${opt.key}</span><span>${opt.text}</span>`;
                btn.addEventListener('click', () => handleChoice(opt.key));
                optionsEl.appendChild(btn);
            });
        }

        function handleChoice(selectedKey) {
            if (answered) return;
            answered = true;

            const item = samples[currentIdx];
            const isCorrect = selectedKey === item.answer;
            const buttons = optionsEl.querySelectorAll('button');

            buttons.forEach((btn, idx) => {
                const key = item.options[idx].key;
                btn.classList.remove('hover:border-white/25', 'hover:bg-white/[0.04]');
                if (key === item.answer) {
                    btn.classList.add('border-emerald-500/60', 'bg-emerald-500/10', 'text-emerald-200');
                } else if (key === selectedKey && !isCorrect) {
                    btn.classList.add('border-rose-500/60', 'bg-rose-500/10', 'text-rose-200');
                } else {
                    btn.classList.add('opacity-45');
                }
            });

            feedbackEl.className = `rounded-xl border p-3.5 text-xs sm:text-sm leading-relaxed ${
                isCorrect
                    ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200'
                    : 'border-rose-500/30 bg-rose-500/10 text-rose-200'
            }`;
            feedbackEl.innerHTML = `<strong class="font-semibold">${isCorrect ? 'Correct.' : 'Incorrect.'}</strong> ${item.rationale}`;
            feedbackEl.classList.remove('hidden');
        }

        nextBtn.addEventListener('click', () => {
            currentIdx = (currentIdx + 1) % samples.length;
            renderSample(true);
        });

        renderSample(false);
    </script>
</body>
</html>
