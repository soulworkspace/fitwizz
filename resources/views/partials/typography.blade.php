{{-- Bilingual type system: IBM Plex Sans Arabic (RTL) ↔ Inter (LTR). Inline so it works with Vite and the CDN fallback. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,800&family=Cairo:wght@700;800;900&display=swap">
<style>
    :root {
        --font-ar: 'IBM Plex Sans Arabic', 'Noto Sans Arabic', 'Segoe UI', Tahoma, sans-serif;
        --font-latin: 'Inter', 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
        --font-body: var(--font-latin), var(--font-ar);
        --font-display: 'Barlow Condensed', 'Cairo', 'Arial Narrow', var(--font-latin);
        --lh-mega: .92;
        --tr-mega: -.01em;
        --fs-mega: clamp(3rem, 1.6rem + 6vw, 7rem);
        --lh-body: 1.6;
        --lh-heading: 1.25;
        --lh-display: 1.1;
        --tr-display: -0.025em;
        --fs-display: clamp(2rem, 1.35rem + 2.8vw, 3.75rem);
        --fs-h1: clamp(1.5rem, 1.25rem + 1.1vw, 2.25rem);
        --fs-h2: clamp(1.25rem, 1.1rem + 0.75vw, 1.875rem);
    }
    /* Arabic: Plex first (Latin falls to its paired Inter), taller lines for diacritics, no tracking. */
    :root[dir="rtl"] {
        --font-body: var(--font-ar), var(--font-latin);
        --font-display: 'Cairo', 'Barlow Condensed', var(--font-ar);
        --lh-mega: 1.3;
        --tr-mega: 0;
        --fs-mega: clamp(2.5rem, 1.5rem + 4.6vw, 5.5rem);
        --lh-body: 1.8;
        --lh-heading: 1.5;
        --lh-display: 1.4;
        --tr-display: 0;
    }

    html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; color-scheme: light; }
    ::selection { background: #a7f3d0; color: #122822; }
    body {
        font-family: var(--font-body);
        line-height: var(--lh-body);
        text-rendering: optimizeLegibility;
        -webkit-font-smoothing: antialiased;
        font-kerning: normal;
        overflow-wrap: break-word;
    }
    h1, h2, h3, h4 { line-height: var(--lh-heading); text-wrap: balance; }
    p, li, dd { text-wrap: pretty; }

    /* Tailwind leading/tracking presets clip Arabic marks and break joining: relax them in RTL. */
    [dir="rtl"] .leading-none { line-height: 1.3; }
    [dir="rtl"] .leading-tight { line-height: 1.5; }
    [dir="rtl"] .leading-snug { line-height: 1.6; }
    [dir="rtl"] .leading-normal { line-height: 1.75; }
    [dir="rtl"] .leading-relaxed { line-height: 1.85; }
    [dir="rtl"] :is(.tracking-tighter, .tracking-tight, .tracking-wide, .tracking-wider, .tracking-widest) { letter-spacing: 0; }
    [dir="rtl"] .uppercase { text-transform: none; }

    /* Mixed Latin / numeric runs inside RTL text. */
    [dir="ltr"], bdi, code, kbd, samp { unicode-bidi: isolate; }
    .num { font-variant-numeric: tabular-nums; direction: ltr; unicode-bidi: isolate; display: inline-block; }
    time, td, .tabular-nums { font-variant-numeric: tabular-nums; }
    [dir="rtl"] :is(input[type="email"], input[type="tel"], input[type="url"], input[type="number"]) { direction: ltr; text-align: right; }

    /* Fluid display type (also exposed as Tailwind `text-display`, `text-h1`, `text-h2`). */
    .text-display { font-size: var(--fs-display); line-height: var(--lh-display); letter-spacing: var(--tr-display); }
    .text-h1 { font-size: var(--fs-h1); line-height: var(--lh-heading); }
    .text-h2 { font-size: var(--fs-h2); line-height: var(--lh-heading); }

    /* Athletic display type: condensed caps in Latin, heavy Cairo in Arabic. */
    .font-display { font-family: var(--font-display); }
    [dir="ltr"] .font-display { letter-spacing: -.005em; }
    .text-mega { font-family: var(--font-display); font-size: var(--fs-mega); line-height: var(--lh-mega); letter-spacing: var(--tr-mega); font-weight: 800; }
    [dir="ltr"] .text-mega, [dir="ltr"] .caps { text-transform: uppercase; }
    [dir="rtl"] .text-mega { font-weight: 900; }
    .text-outline { color: transparent; -webkit-text-stroke: 1.5px #059669; }

    /* Gym-floor textures (pure CSS, no external images). */
    .bg-grid { background-image: linear-gradient(rgb(255 255 255 / .035) 1px, transparent 1px), linear-gradient(90deg, rgb(255 255 255 / .035) 1px, transparent 1px); background-size: 48px 48px; }
    .bg-grid-dark { background-image: linear-gradient(rgb(18 40 34 / .045) 1px, transparent 1px), linear-gradient(90deg, rgb(18 40 34 / .045) 1px, transparent 1px); background-size: 48px 48px; }
    .bg-stripes { background-image: repeating-linear-gradient(-45deg, rgb(255 255 255 / .06) 0 2px, transparent 2px 14px); }
    .mask-fade-b { -webkit-mask-image: linear-gradient(to bottom, #000 55%, transparent); mask-image: linear-gradient(to bottom, #000 55%, transparent); }
    @media (prefers-reduced-motion: reduce) {
        .animate-marquee, .animate-floaty, .animate-pulsedot { animation: none !important; }
    }

    [x-cloak] { display: none !important; }
</style>
