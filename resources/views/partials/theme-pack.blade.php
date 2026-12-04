<script>
    (function () {
        try {
            var saved = localStorage.getItem('cse-theme') || 'obsidian';
            document.documentElement.setAttribute('data-theme', saved);
        } catch (e) {
            document.documentElement.setAttribute('data-theme', 'obsidian');
        }
    })();
</script>

<style>
    html[data-theme="white"] {
        --tp-bg: #f8fafc;
        --tp-header: rgba(255, 255, 255, 0.92);
        --tp-surface: #ffffff;
        --tp-surface-subtle: #f1f5f9;
        --tp-border: rgba(15, 23, 42, 0.10);
        --tp-border-strong: rgba(15, 23, 42, 0.26);
        --tp-ink: #0f172a;
        --tp-ink-secondary: #334155;
        --tp-ink-muted: #64748b;
        --tp-accent: #0f172a;
        --tp-accent-hover: #1e293b;
        --tp-accent-fg: #ffffff;
        --tp-selected-bg: rgba(15, 23, 42, 0.05);
    }

    html[data-theme="matcha"] {
        --tp-bg: #f3f8f4;
        --tp-header: rgba(243, 248, 244, 0.92);
        --tp-surface: #ffffff;
        --tp-surface-subtle: #e8f2ea;
        --tp-border: rgba(28, 69, 50, 0.12);
        --tp-border-strong: rgba(28, 69, 50, 0.30);
        --tp-ink: #163326;
        --tp-ink-secondary: #2f5443;
        --tp-ink-muted: #587b6b;
        --tp-accent: #2f6f52;
        --tp-accent-hover: #255941;
        --tp-accent-fg: #ffffff;
        --tp-selected-bg: rgba(47, 111, 82, 0.09);
    }

    html[data-theme="sakura"] {
        --tp-bg: #fdf5f7;
        --tp-header: rgba(253, 245, 247, 0.92);
        --tp-surface: #ffffff;
        --tp-surface-subtle: #fae9ee;
        --tp-border: rgba(112, 36, 65, 0.12);
        --tp-border-strong: rgba(112, 36, 65, 0.28);
        --tp-ink: #3b1726;
        --tp-ink-secondary: #683449;
        --tp-ink-muted: #8f5b70;
        --tp-accent: #c24d77;
        --tp-accent-hover: #a83d64;
        --tp-accent-fg: #ffffff;
        --tp-selected-bg: rgba(194, 77, 119, 0.09);
    }

    html[data-theme="sky"] {
        --tp-bg: #f2f7fd;
        --tp-header: rgba(242, 247, 253, 0.92);
        --tp-surface: #ffffff;
        --tp-surface-subtle: #e6f0fb;
        --tp-border: rgba(23, 58, 99, 0.12);
        --tp-border-strong: rgba(23, 58, 99, 0.28);
        --tp-ink: #122b49;
        --tp-ink-secondary: #2e4f75;
        --tp-ink-muted: #5b7a9e;
        --tp-accent: #2b6cb0;
        --tp-accent-hover: #22568d;
        --tp-accent-fg: #ffffff;
        --tp-selected-bg: rgba(43, 108, 176, 0.09);
    }

    html[data-theme="lavender"] {
        --tp-bg: #f6f4fc;
        --tp-header: rgba(246, 244, 252, 0.92);
        --tp-surface: #ffffff;
        --tp-surface-subtle: #ece8f8;
        --tp-border: rgba(59, 38, 107, 0.12);
        --tp-border-strong: rgba(59, 38, 107, 0.28);
        --tp-ink: #251942;
        --tp-ink-secondary: #493870;
        --tp-ink-muted: #736299;
        --tp-accent: #6b46c1;
        --tp-accent-hover: #5736a3;
        --tp-accent-fg: #ffffff;
        --tp-selected-bg: rgba(107, 70, 193, 0.09);
    }

    /* Light & Pastel Theme Overrides */
    html[data-theme]:not([data-theme="obsidian"]) body {
        background-color: var(--tp-bg) !important;
        color: var(--tp-ink) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .hero-radial {
        background: radial-gradient(60% 50% at 50% 0%, var(--tp-surface-subtle) 0%, transparent 100%) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) header,
    html[data-theme]:not([data-theme="obsidian"]) .fixed.bottom-0 {
        background-color: var(--tp-header) !important;
        border-color: var(--tp-border) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .bento-card {
        background: var(--tp-surface) !important;
        border-color: var(--tp-border) !important;
        box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06);
    }

    html[data-theme]:not([data-theme="obsidian"]) .bento-card:hover {
        border-color: var(--tp-border-strong) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .bento-card::before {
        background: radial-gradient(360px circle at var(--mx, 50%) var(--my, 50%), var(--tp-selected-bg), transparent 65%) !important;
    }

    /* Subtle inner surfaces (exclude hover-only utilities) */
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-950,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-950\/50,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-950\/60,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-900,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-900\/60,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-900\/70,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-900\/80,
    html[data-theme]:not([data-theme="obsidian"]) .bg-zinc-900\/90,
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.015\],
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.025\],
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.03\],
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.04\],
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.06\],
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.07\],
    html[data-theme]:not([data-theme="obsidian"]) .bg-white\/\[0\.08\] {
        background-color: var(--tp-surface-subtle) !important;
    }

    /* Borders & Dividers */
    html[data-theme]:not([data-theme="obsidian"]) [class*="border-white"] {
        border-color: var(--tp-border) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .divide-white\/\[0\.07\] > :not([hidden]) ~ :not([hidden]) {
        border-color: var(--tp-border) !important;
    }

    /* Typography mapping */
    html[data-theme]:not([data-theme="obsidian"]) .text-white,
    html[data-theme]:not([data-theme="obsidian"]) .text-zinc-100,
    html[data-theme]:not([data-theme="obsidian"]) .text-zinc-200 {
        color: var(--tp-ink) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .text-zinc-300,
    html[data-theme]:not([data-theme="obsidian"]) .text-zinc-400 {
        color: var(--tp-ink-secondary) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .text-zinc-500,
    html[data-theme]:not([data-theme="obsidian"]) .text-zinc-600 {
        color: var(--tp-ink-muted) !important;
    }

    /* Selected domain card */
    html[data-theme]:not([data-theme="obsidian"]) .domain-choice.is-selected {
        background-color: var(--tp-selected-bg) !important;
        border-color: var(--tp-accent) !important;
    }

    /* Primary buttons, brand badge & active pills */
    html[data-theme]:not([data-theme="obsidian"]) a.bg-white,
    html[data-theme]:not([data-theme="obsidian"]) button.bg-white,
    html[data-theme]:not([data-theme="obsidian"]) span.bg-white,
    html[data-theme]:not([data-theme="obsidian"]) .pill-btn.is-active {
        background-color: var(--tp-accent) !important;
        color: var(--tp-accent-fg) !important;
        border-color: var(--tp-accent) !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) a.bg-white:hover,
    html[data-theme]:not([data-theme="obsidian"]) button.bg-white:hover {
        background-color: var(--tp-accent-hover) !important;
    }

    /* Readable feedback text in light/pastel modes */
    html[data-theme]:not([data-theme="obsidian"]) .text-emerald-200,
    html[data-theme]:not([data-theme="obsidian"]) .text-emerald-300,
    html[data-theme]:not([data-theme="obsidian"]) .text-emerald-400 {
        color: #047857 !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .text-rose-200,
    html[data-theme]:not([data-theme="obsidian"]) .text-rose-300,
    html[data-theme]:not([data-theme="obsidian"]) .text-rose-400 {
        color: #be123c !important;
    }

    html[data-theme]:not([data-theme="obsidian"]) .text-amber-300,
    html[data-theme]:not([data-theme="obsidian"]) .text-amber-400 {
        color: #b45309 !important;
    }
    /* Theme switcher floating popover */
    .theme-popover {
        position: absolute !important;
        top: calc(100% + 8px);
        right: 0;
        width: 12.5rem;
        background-color: #18181b;
        border: 1px solid rgba(255, 255, 255, 0.12);
        box-shadow: 0 16px 36px -8px rgba(0, 0, 0, 0.45);
        z-index: 60;
    }

    html[data-theme]:not([data-theme="obsidian"]) .theme-popover {
        background-color: var(--tp-surface) !important;
        border-color: var(--tp-border-strong) !important;
        box-shadow: 0 14px 32px -8px rgba(15, 23, 42, 0.14);
    }

    .theme-opt:hover,
    .theme-opt.is-current {
        background-color: rgba(255, 255, 255, 0.08);
    }

    html[data-theme]:not([data-theme="obsidian"]) .theme-opt:hover,
    html[data-theme]:not([data-theme="obsidian"]) .theme-opt.is-current {
        background-color: var(--tp-surface-subtle) !important;
    }
</style>
