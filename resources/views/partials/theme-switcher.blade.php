<div class="relative inline-flex" id="theme-picker-root">
    <button
        id="theme-picker-toggle"
        type="button"
        aria-expanded="false"
        class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/[0.04] px-3 py-1.5 text-xs font-medium text-zinc-200 hover:border-white/30 transition-all cursor-pointer"
    >
        <span id="theme-active-dot" class="h-2.5 w-2.5 rounded-full border border-black/20" style="background-color: #18181b;"></span>
        <span class="hidden sm:inline" id="theme-active-name">Theme</span>
    </button>

    <div
        id="theme-picker-menu"
        class="theme-popover hidden rounded-2xl p-1.5 space-y-0.5"
    >
        <div class="px-2.5 py-1 text-[10px] font-mono uppercase tracking-widest text-zinc-500">
            Theme Package
        </div>
        <button type="button" data-set-theme="obsidian" class="theme-opt w-full flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-zinc-200 transition-colors cursor-pointer">
            <span class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full border border-white/25 shrink-0" style="background:#09090b;"></span>
                <span>Obsidian Dark</span>
            </span>
            <span class="theme-check text-[11px] opacity-0">&check;</span>
        </button>
        <button type="button" data-set-theme="white" class="theme-opt w-full flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-zinc-200 transition-colors cursor-pointer">
            <span class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full border border-slate-300 shrink-0" style="background:#ffffff;"></span>
                <span>Clean White</span>
            </span>
            <span class="theme-check text-[11px] opacity-0">&check;</span>
        </button>
        <button type="button" data-set-theme="matcha" class="theme-opt w-full flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-zinc-200 transition-colors cursor-pointer">
            <span class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full border border-emerald-300 shrink-0" style="background:#d9f0e0;"></span>
                <span>Pastel Matcha</span>
            </span>
            <span class="theme-check text-[11px] opacity-0">&check;</span>
        </button>
        <button type="button" data-set-theme="sakura" class="theme-opt w-full flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-zinc-200 transition-colors cursor-pointer">
            <span class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full border border-pink-300 shrink-0" style="background:#fbcfe8;"></span>
                <span>Pastel Sakura</span>
            </span>
            <span class="theme-check text-[11px] opacity-0">&check;</span>
        </button>
        <button type="button" data-set-theme="sky" class="theme-opt w-full flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-zinc-200 transition-colors cursor-pointer">
            <span class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full border border-sky-300 shrink-0" style="background:#dbeafe;"></span>
                <span>Pastel Sky</span>
            </span>
            <span class="theme-check text-[11px] opacity-0">&check;</span>
        </button>
        <button type="button" data-set-theme="lavender" class="theme-opt w-full flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-zinc-200 transition-colors cursor-pointer">
            <span class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full border border-violet-300 shrink-0" style="background:#ede9fe;"></span>
                <span>Pastel Lavender</span>
            </span>
            <span class="theme-check text-[11px] opacity-0">&check;</span>
        </button>
    </div>
</div>

<script>
    (function () {
        const root = document.getElementById('theme-picker-root');
        const toggle = document.getElementById('theme-picker-toggle');
        const menu = document.getElementById('theme-picker-menu');
        const dot = document.getElementById('theme-active-dot');
        const opts = root.querySelectorAll('.theme-opt');

        const DOTS = {
            obsidian: '#18181b',
            white: '#ffffff',
            matcha: '#86efac',
            sakura: '#f9a8d4',
            sky: '#93c5fd',
            lavender: '#c4b5fd',
        };

        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            try { localStorage.setItem('cse-theme', theme); } catch (e) {}
            dot.style.backgroundColor = DOTS[theme] || '#18181b';
            opts.forEach((btn) => {
                const active = btn.dataset.setTheme === theme;
                btn.classList.toggle('is-current', active);
                const check = btn.querySelector('.theme-check');
                if (check) check.style.opacity = active ? '1' : '0';
            });
        }

        const initial = document.documentElement.getAttribute('data-theme') || 'obsidian';
        applyTheme(initial);

        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = menu.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', String(!isHidden));
        });

        opts.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyTheme(btn.dataset.setTheme);
                menu.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });

        document.addEventListener('click', (e) => {
            if (!root.contains(e.target)) {
                menu.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    })();
</script>
