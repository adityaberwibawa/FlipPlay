---
name: "Acid Chrome"
slug: "acid-chrome"
schema: "freedesignmd/v2"
description: "Y2K acid-green chrome on black: Syne ExtraBold in caps, pill buttons with a banded chrome stripe, hot-pink flares and Space Mono ticket details. For clubs, festivals, labels and music platforms."
source: "https://freedesignmd.com/system/acid-chrome"
aesthetic: "expressive"
industry: "entertainment"
default_mode: "dark"
fonts:
  display: "Syne"
  body: "Archivo"
  mono: "Space Mono"
  google_fonts_url: "https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Archivo:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap"
colors:
  light:
    background: "#f0f2ea"
    foreground: "#0b0d08"
    card: "#fbfcf7"
    cardForeground: "#0b0d08"
    muted: "#e2e6d8"
    mutedForeground: "#4a5040"
    primary: "#b8f000"
    primaryForeground: "#0b0d08"
    secondary: "#dfe3d3"
    secondaryForeground: "#0b0d08"
    accent: "#d9f56a"
    accentForeground: "#2b3300"
    border: "rgba(11,13,8,0.18)"
    input: "rgba(11,13,8,0.34)"
    ring: "#3f5a00"
    destructive: "#c4143c"
    destructiveForeground: "#ffffff"
    success: "#0b7a45"
    successForeground: "#ffffff"
    warning: "#ffb020"
    warningForeground: "#1e1200"
  dark:
    background: "#07080a"
    foreground: "#f1f3ee"
    card: "#101214"
    cardForeground: "#f1f3ee"
    muted: "#1a1d20"
    mutedForeground: "#a1a79d"
    primary: "#c6ff1a"
    primaryForeground: "#0a0d02"
    secondary: "#1f2327"
    secondaryForeground: "#eef1e8"
    accent: "#2a3300"
    accentForeground: "#e6ff8a"
    border: "rgba(255,255,255,0.12)"
    input: "rgba(255,255,255,0.2)"
    ring: "#c6ff1a"
    destructive: "#ff5a7a"
    destructiveForeground: "#170409"
    success: "#4ef0a0"
    successForeground: "#03140b"
    warning: "#ffb020"
    warningForeground: "#1e1200"
chart:
  light: ["#3f5a00", "#c4107f", "#0a7e9a", "#c77d00", "#6a4fd0"]
  dark: ["#c6ff1a", "#ff4dd8", "#4df2ff", "#ffb020", "#b79cff"]
type:
  display: { font: display, size: 112, size_mobile: 63, leading: 0.92, weight: 800, tracking: "-0.04em", uppercase: true }
  h1: { font: display, size: 64, size_mobile: 44, leading: 0.98, weight: 800, tracking: "-0.035em", uppercase: true }
  h2: { font: display, size: 32, size_mobile: 26, leading: 1.05, weight: 700, tracking: "-0.02em", uppercase: true }
  h3: { font: display, size: 20, size_mobile: 20, leading: 1.2, weight: 700, tracking: "-0.01em" }
  body: { font: body, size: 16, size_mobile: 16, leading: 1.55, weight: 400, tracking: "0em" }
  small: { font: body, size: 14, size_mobile: 14, leading: 1.5, weight: 500, tracking: "0em" }
  label: { font: mono, size: 11, size_mobile: 11, leading: 1.3, weight: 700, tracking: "0.1em", uppercase: true }
  mono: { font: mono, size: 13, size_mobile: 13, leading: 1.5, weight: 400, tracking: "0em" }
spacing: [4, 8, 12, 16, 24, 32, 48, 64, 96, 128]
radius: { sm: "8px", md: "14px", lg: "24px", xl: "36px", full: "9999px" }
shadow:
  light:
    sm: "2px 2px 0 rgba(11,13,8,0.9)"
    md: "4px 4px 0 rgba(11,13,8,0.9)"
    lg: "8px 8px 0 rgba(11,13,8,0.9), 0 30px 60px -20px rgba(11,13,8,0.4)"
  dark:
    sm: "2px 2px 0 rgba(198,255,26,0.9)"
    md: "4px 4px 0 rgba(198,255,26,0.9)"
    lg: "8px 8px 0 rgba(198,255,26,0.9), 0 30px 80px -20px rgba(198,255,26,0.25)"
motion:
  duration_ms: { instant: 70, fast: 130, base: 220, slow: 520 }
  easing: { standard: "cubic-bezier(0.3, 0, 0.1, 1)", out: "cubic-bezier(0.34, 1.56, 0.64, 1)", in: "cubic-bezier(0.6, 0, 1, 0.6)" }
  reveal: { distance_px: 24, stagger_ms: 50 }
layout: { max_width: 1360, columns: 12, gutter: 20, section_y: 96, section_y_mobile: 56, measure: "52ch" }
extras:
  chrome-stripe: { light: "linear-gradient(180deg, #f6ffd2 0%, #b8f000 38%, #4f6e00 52%, #b8f000 66%, #f6ffd2 100%)", dark: "linear-gradient(180deg, #f4ffd0 0%, #c6ff1a 38%, #5a7a00 52%, #c6ff1a 66%, #f4ffd0 100%)" }
  flare: { light: "#ff2fc8", dark: "#ff4dd8" }
  ticket: { light: "rgba(11,13,8,0.06)", dark: "rgba(198,255,26,0.07)" }
---

# Acid Chrome, DESIGN.md

> Y2K acid-green chrome on black: Syne ExtraBold in caps, pill buttons with a banded chrome stripe, hot-pink flares and Space Mono ticket details. For clubs, festivals, labels and music platforms.

## How to use this file

1. Save this file as `DESIGN.md` in the project root and paste the `tokens.css` block (section 10) into your global stylesheet, or import `https://freedesignmd.com/system/acid-chrome.css`, which also contains every component class.
2. **Claude Code:** add `Before any UI work, read @DESIGN.md and use only its tokens and component recipes.` to `CLAUDE.md`.
3. **Cursor:** create `.cursor/rules/design.mdc` with `alwaysApply: true` and the line `Follow @DESIGN.md for every color, font, radius, shadow, spacing and duration.`
4. **Lovable:** paste section 10 into `src/index.css` and add this file to Project Knowledge; ask for changes by role name (`primary`, `muted-foreground`), never by hex.
5. Default mode is **dark**: put `class="dark"` on `<html>`; light mode is the same file without the class. Use semantic names only (`bg-primary`, `text-muted-foreground`, `.btn-primary`, `var(--radius-lg)`); if a value is not in this file, it does not belong in the UI.

## 1. Overview & personality

Acid Chrome is a 2001 flyer pinned to a club wall. The canvas is near-black (`#07080a`), the hero color is an acid green (`#c6ff1a`) and the hero texture is a banded chrome stripe, bright, dark, bright, like a reflection on a bumper. Headlines are Syne ExtraBold in all caps at sizes that crowd the viewport, buttons are fat pills, and ticket information (doors, BPM, row, price) is set in Space Mono as if printed by a thermal receipt. A single hot-pink flare shows up in small doses: a sticker, a live dot, a sold-out stamp.

**At a glance**

- Aesthetic: Bold & expressive · Industry: Music & gaming · Default mode: dark
- Type: Syne (display) · Archivo (body) · Space Mono (mono)
- Brand color (`primary`): `#b8f000` light · `#c6ff1a` dark, on primary, text is `#0b0d08` / `#0a0d02`
- Corners: 8px / 14px / 24px / 36px · Container 1360px · Base motion 220ms

**Signature moves**

- `--chrome-stripe`: acid-green banded gradient on primary pills and headline fills
- Syne ExtraBold in caps at display size, tight tracking, often cropped by the viewport edge
- Sticker badges: rotated -4 degrees, 2px black outline, pink or green fill
- Space Mono ticket rows: DOORS 23:00 / BPM 138 / ROW B7 / €22
- Infinite marquee ticker of lineup names under the nav, paused on hover

## 2. Color

Roles follow shadcn/ui naming, so `primary` is always the brand / main-action color and `foreground` is always body text. Every text pair below is WCAG AA (≥ 4.5:1) in both modes.

### Light mode (`:root`)

| Role | CSS variable | Value | Contrast | Usage |
|---|---|---|---|---|
| `background` | `--background` | `#f0f2ea` |  | Page canvas |
| `foreground` | `--foreground` | `#0b0d08` | 17.29:1 on background | Body text and headings on background |
| `card` | `--card` | `#fbfcf7` |  | Cards, panels, popovers |
| `cardForeground` | `--card-foreground` | `#0b0d08` | 18.94:1 on card | Text on card |
| `muted` | `--muted` | `#e2e6d8` |  | Subtle fills: table headers, code, skeletons |
| `mutedForeground` | `--muted-foreground` | `#4a5040` | 6.58:1 on muted | Secondary text, captions, placeholders |
| `primary` | `--primary` | `#b8f000` |  | Acid green: primary pills, sticker fills, live indicators. On light it is a lime fill with black text, never a text color. |
| `primaryForeground` | `--primary-foreground` | `#0b0d08` | 14.42:1 on primary | Text and icons on primary |
| `secondary` | `--secondary` | `#dfe3d3` |  | Secondary buttons and quiet fills |
| `secondaryForeground` | `--secondary-foreground` | `#0b0d08` | 14.94:1 on secondary | Text on secondary |
| `accent` | `--accent` | `#d9f56a` |  | Hover and selected backgrounds (rows, menu items, ghost buttons) |
| `accentForeground` | `--accent-foreground` | `#2b3300` | 10.92:1 on accent | Text on accent |
| `border` | `--border` | `rgba(11,13,8,0.18)` |  | Dividers and card outlines |
| `input` | `--input` | `rgba(11,13,8,0.34)` |  | Input borders |
| `ring` | `--ring` | `#3f5a00` |  | Acid green on dark; deep olive on light so focus stays visible on pale canvas. |
| `destructive` | `--destructive` | `#c4143c` |  | Errors and destructive actions |
| `destructiveForeground` | `--destructive-foreground` | `#ffffff` | 5.98:1 on destructive | Text on destructive |
| `success` | `--success` | `#0b7a45` |  | Positive status |
| `successForeground` | `--success-foreground` | `#ffffff` | 5.41:1 on success | Text on success |
| `warning` | `--warning` | `#ffb020` |  | Caution status |
| `warningForeground` | `--warning-foreground` | `#1e1200` | 10.06:1 on warning | Text on warning |
| `chart-1…5` | `--chart-1…5` | `#3f5a00` `#c4107f` `#0a7e9a` `#c77d00` `#6a4fd0` | | Data series, in this order |

### Dark mode (`.dark`)

| Role | CSS variable | Value | Contrast | Usage |
|---|---|---|---|---|
| `background` | `--background` | `#07080a` |  | Page canvas |
| `foreground` | `--foreground` | `#f1f3ee` | 17.93:1 on background | Body text and headings on background |
| `card` | `--card` | `#101214` |  | Cards, panels, popovers |
| `cardForeground` | `--card-foreground` | `#f1f3ee` | 16.80:1 on card | Text on card |
| `muted` | `--muted` | `#1a1d20` |  | Subtle fills: table headers, code, skeletons |
| `mutedForeground` | `--muted-foreground` | `#a1a79d` | 6.88:1 on muted | Secondary text, captions, placeholders |
| `primary` | `--primary` | `#c6ff1a` |  | Acid green: primary pills, sticker fills, live indicators. On light it is a lime fill with black text, never a text color. |
| `primaryForeground` | `--primary-foreground` | `#0a0d02` | 16.54:1 on primary | Text and icons on primary |
| `secondary` | `--secondary` | `#1f2327` |  | Secondary buttons and quiet fills |
| `secondaryForeground` | `--secondary-foreground` | `#eef1e8` | 13.84:1 on secondary | Text on secondary |
| `accent` | `--accent` | `#2a3300` |  | Hover and selected backgrounds (rows, menu items, ghost buttons) |
| `accentForeground` | `--accent-foreground` | `#e6ff8a` | 12.11:1 on accent | Text on accent |
| `border` | `--border` | `rgba(255,255,255,0.12)` |  | Dividers and card outlines |
| `input` | `--input` | `rgba(255,255,255,0.2)` |  | Input borders |
| `ring` | `--ring` | `#c6ff1a` |  | Acid green on dark; deep olive on light so focus stays visible on pale canvas. |
| `destructive` | `--destructive` | `#ff5a7a` |  | Errors and destructive actions |
| `destructiveForeground` | `--destructive-foreground` | `#170409` | 6.61:1 on destructive | Text on destructive |
| `success` | `--success` | `#4ef0a0` |  | Positive status |
| `successForeground` | `--success-foreground` | `#03140b` | 12.89:1 on success | Text on success |
| `warning` | `--warning` | `#ffb020` |  | Caution status |
| `warningForeground` | `--warning-foreground` | `#1e1200` | 10.06:1 on warning | Text on warning |
| `chart-1…5` | `--chart-1…5` | `#c6ff1a` `#ff4dd8` `#4df2ff` `#ffb020` `#b79cff` | | Data series, in this order |

### System extras

| Variable | Light | Dark | Usage |
|---|---|---|---|
| `--chrome-stripe` | `linear-gradient(180deg, #f6ffd2 0%, #b8f000 38%, #4f6e00 52%, #b8f000 66%, #f6ffd2 100%)` | `linear-gradient(180deg, #f4ffd0 0%, #c6ff1a 38%, #5a7a00 52%, #c6ff1a 66%, #f4ffd0 100%)` | Banded chrome fill for pills and display text (background-clip: text). |
| `--flare` | `#ff2fc8` | `#ff4dd8` | Hot-pink sticker and live-dot color; max 5% of any screen. |
| `--ticket` | `rgba(11,13,8,0.06)` | `rgba(198,255,26,0.07)` | Tint behind mono ticket rows. |

## 3. Typography

Load fonts with:

```html
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Archivo:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" />
```

| Role | Font | Size (390px → 1440px) | Line height | Weight | Tracking | Style | Class |
|---|---|---|---|---|---|---|---|
| `display` | Syne | 63px → 112px | 0.92 | 800 | -0.04em | uppercase | `.type-display` |
| `h1` | Syne | 44px → 64px | 0.98 | 800 | -0.035em | uppercase | `.type-h1` |
| `h2` | Syne | 26px → 32px | 1.05 | 700 | -0.02em | uppercase | `.type-h2` |
| `h3` | Syne | 20px | 1.2 | 700 | -0.01em | – | `.type-h3` |
| `body` | Archivo | 16px | 1.55 | 400 | 0em | – | `.type-body` |
| `small` | Archivo | 14px | 1.5 | 500 | 0em | – | `.type-small` |
| `label` | Space Mono | 11px | 1.3 | 700 | 0.1em | uppercase | `.type-label` |
| `mono` | Space Mono | 13px | 1.5 | 400 | 0em | – | `.type-mono` |

- `h1`–`h3` elements map to the roles of the same name; `display` is for one hero headline per page.
- Fluid sizes use `clamp()` between the two values (see `--type-*-size` in tokens.css).
- Only the weights in this table are loaded; never use other weights.

## 4. Spacing & layout

Spacing is a 4px scale. Use these steps only (`--space-N` = N × 4px):

| Token | `--space-1` | `--space-2` | `--space-3` | `--space-4` | `--space-6` | `--space-8` | `--space-12` | `--space-16` | `--space-24` | `--space-32` |
|---|---|---|---|---|---|---|---|---|---|---|
| px | 4 | 8 | 12 | 16 | 24 | 32 | 48 | 64 | 96 | 128 |

- Container: max 1360px, 20px side gutters (`.container`).
- Grid: 12 columns, 20px gap.
- Sections: 96px vertical padding on desktop, 56px on mobile (`.section`).
- Long text: max 52ch per line (`.prose`).
- Edge-to-edge sections: headlines may bleed past the container and clip at the viewport.
- Lineup and ticket lists use full-width rows 72px tall with a mono time column.
- Keep a marquee ticker directly under the nav on landing pages, 40px tall.

## 5. Shape & elevation

| Radius | Value | Use |
|---|---|---|
| `--radius-sm` | 8px | badges, checkboxes, small chips |
| `--radius-md` | 14px | buttons, inputs, tabs (= shadcn `--radius`) |
| `--radius-lg` | 24px | cards, panels, menus |
| `--radius-xl` | 36px | dialogs, hero media, large surfaces |
| `--radius-full` | 9999px | avatars, pills, toggles |

| Shadow | Mode | Value |
|---|---|---|
| `--shadow-sm` | light | `2px 2px 0 rgba(11,13,8,0.9)` |
| `--shadow-md` | light | `4px 4px 0 rgba(11,13,8,0.9)` |
| `--shadow-lg` | light | `8px 8px 0 rgba(11,13,8,0.9), 0 30px 60px -20px rgba(11,13,8,0.4)` |
| `--shadow-sm` | dark | `2px 2px 0 rgba(198,255,26,0.9)` |
| `--shadow-md` | dark | `4px 4px 0 rgba(198,255,26,0.9)` |
| `--shadow-lg` | dark | `8px 8px 0 rgba(198,255,26,0.9), 0 30px 80px -20px rgba(198,255,26,0.25)` |

`sm` = resting card · `md` = hover / raised · `lg` = dialogs and popovers. Nothing else casts a shadow.

## 6. Motion

**Sticker slap.** Stickers and cards land with a springy out-curve that overshoots 6%, rotating from 8 degrees to their resting -4. Chrome pills shift their stripe 40% vertically on hover. The marquee ticker scrolls linearly at 40px per second and never eases.

| Token | Value | Use |
|---|---|---|
| `--duration-instant` | 70ms | press feedback, toggles |
| `--duration-fast` | 130ms | hover, focus, color changes |
| `--duration-base` | 220ms | menus, tabs, popovers, cards lifting |
| `--duration-slow` | 520ms | dialogs and scroll reveals |
| `--ease-standard` | `cubic-bezier(0.3, 0, 0.1, 1)` | state changes |
| `--ease-out` | `cubic-bezier(0.34, 1.56, 0.64, 1)` | entrances and reveals |
| `--ease-in` | `cubic-bezier(0.6, 0, 1, 0.6)` | exits |

- Scroll reveal (`.reveal` → `.reveal.is-in` via IntersectionObserver): rise 24px and fade over `--duration-slow` with `--ease-out`; siblings stagger by 50ms (`--reveal-index`).
- Use no durations other than the four above.
- `prefers-reduced-motion: reduce` → no transforms, reveals show immediately (included in tokens.css).

## 7. Components

Every component reads only variables from section 10, so light and dark mode work with no extra code. These are the exact rules (also in `https://freedesignmd.com/system/acid-chrome.css`). In React/shadcn projects, put the same declarations on the matching shadcn component variants.

### Button

```html
<button class="btn btn-primary">Save</button>  <!-- btn-secondary · btn-outline · btn-ghost -->
```

```css
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 52px;
  padding: 0 30px;
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 800;
  letter-spacing: 0.02em;
  text-transform: uppercase;
  border-radius: var(--radius-full);
  border: 1px solid transparent;
  white-space: nowrap;
  cursor: pointer;
  text-decoration: none;
  transition: background-color var(--duration-fast) var(--ease-standard), border-color var(--duration-fast) var(--ease-standard), color var(--duration-fast) var(--ease-standard), box-shadow var(--duration-fast) var(--ease-standard), transform var(--duration-fast) var(--ease-standard);
}
.btn-primary {
  background: var(--chrome-stripe);
  color: var(--primary-foreground);
  border-color: var(--foreground);
  box-shadow: var(--shadow-sm);
}
.btn-primary:hover:not(:disabled) {
  transform: translate(-2px, -2px);
  box-shadow: var(--shadow-md);
}
.btn-primary:active:not(:disabled) {
  transform: translate(2px, 2px);
  box-shadow: none;
}
.btn-secondary {
  background: var(--secondary);
  color: var(--secondary-foreground);
  border-color: var(--foreground);
}
.btn-secondary:hover:not(:disabled) {
  background: var(--accent);
  color: var(--accent-foreground);
}
.btn-secondary:active:not(:disabled) {
  transform: translate(2px, 2px);
}
.btn-outline {
  background: transparent;
  color: var(--foreground);
  border-color: var(--foreground);
}
.btn-outline:hover:not(:disabled) {
  background: var(--foreground);
  color: var(--background);
}
.btn-outline:active:not(:disabled) {
  transform: translate(2px, 2px);
}
.btn-ghost {
  background: transparent;
  color: var(--foreground);
}
.btn-ghost:hover:not(:disabled) {
  background: var(--ticket);
  color: var(--foreground);
}
.btn-ghost:active:not(:disabled) {
  background: var(--muted);
}
.btn:focus-visible {
  outline: 3px solid var(--ring);
  outline-offset: 3px;
}
.btn:disabled, .btn[aria-disabled="true"] {
  opacity: 0.4;
  cursor: not-allowed;
  box-shadow: none;
  filter: grayscale(1);
}
```

### Input

```html
<input class="input" placeholder="you@company.com" />  <!-- aria-invalid="true" for errors -->
```

```css
.input {
  display: block;
  width: 100%;
  height: 52px;
  padding: 0 24px;
  font-family: var(--font-mono);
  font-size: 15px;
  color: var(--foreground);
  background: var(--card);
  border: 2px solid var(--foreground);
  border-radius: var(--radius-full);
  outline: none;
  transition: border-color var(--duration-fast) var(--ease-standard), box-shadow var(--duration-fast) var(--ease-standard), background-color var(--duration-fast) var(--ease-standard);
}
.input::placeholder {
  color: var(--muted-foreground);
  opacity: 1;
}
.input:hover:not(:disabled):not(:focus) {
  border-color: var(--primary);
}
.input:focus, .input:focus-visible {
  border-color: var(--ring);
  box-shadow: var(--shadow-sm);
}
.input[aria-invalid="true"] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 3px color-mix(in oklab, var(--destructive) 22%, transparent);
}
.input:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  background: var(--muted);
}
```

### Card

```html
<article class="card">…</article>  <!-- add card-interactive when the whole card is a link -->
```

```css
.card {
  background: var(--card);
  color: var(--card-foreground);
  border: 2px solid var(--foreground);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-md);
  padding: 24px;
  transition: border-color var(--duration-base) var(--ease-out), box-shadow var(--duration-base) var(--ease-out), transform var(--duration-base) var(--ease-out), background-color var(--duration-base) var(--ease-out);
}
.card-interactive:hover {
  transform: translate(-3px, -3px);
  box-shadow: var(--shadow-lg);
}
```

### Badge

```html
<span class="badge badge-soft" data-tone="success">Paid</span>  <!-- badge-solid · badge-outline; tones: primary (default) · success · warning · destructive -->
```

```css
.badge {
  --tone: var(--primary);
  --tone-foreground: var(--primary-foreground);
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 26px;
  padding: 0 12px;
  border-radius: var(--radius-full);
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  line-height: 1;
  white-space: nowrap;
}
.badge[data-tone="success"] {
  --tone: var(--success);
  --tone-foreground: var(--success-foreground);
}
.badge[data-tone="warning"] {
  --tone: var(--warning);
  --tone-foreground: var(--warning-foreground);
}
.badge[data-tone="destructive"] {
  --tone: var(--destructive);
  --tone-foreground: var(--destructive-foreground);
}
.badge-solid {
  background: var(--tone);
  color: var(--tone-foreground);
  border: 1px solid var(--tone);
}
.badge-soft {
  background: color-mix(in oklab, var(--tone) 18%, var(--card));
  color: var(--foreground);
  border: 1px solid color-mix(in oklab, var(--tone) 34%, transparent);
}
.badge-outline {
  background: transparent;
  color: var(--foreground);
  border: 2px solid var(--foreground);
}
```

### Navigation bar

```html
<nav class="nav"><a class="nav-link" aria-current="page">Home</a><a class="nav-link">Docs</a></nav>
```

```css
.nav {
  display: flex;
  align-items: center;
  gap: 4px;
  height: 68px;
  padding: 0 24px;
  background: color-mix(in oklab, var(--background) 86%, transparent);
  backdrop-filter: blur(14px) saturate(160%);
  -webkit-backdrop-filter: blur(14px) saturate(160%);
  border-bottom: 2px solid var(--foreground);
}
.nav-link {
  padding: 6px 12px;
  border-radius: var(--radius-full);
  font-family: var(--font-display);
  font-size: 14px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--muted-foreground);
  text-decoration: none;
  transition: color var(--duration-fast) var(--ease-standard), background-color var(--duration-fast) var(--ease-standard), border-color var(--duration-fast) var(--ease-standard);
}
.nav-link:hover {
  color: var(--foreground);
  background: var(--muted);
}
.nav-link[aria-current="page"] {
  color: var(--primary-foreground);
  background: var(--primary);
}
```

### Tabs

```html
<div class="tabs" role="tablist"><button class="tab" role="tab" aria-selected="true">Overview</button>…</div>
```

```css
.tabs {
  display: inline-flex;
  gap: 4px;
  padding: 4px;
  background: var(--muted);
  border-radius: var(--radius-full);
}
.tab {
  height: 42px;
  padding: 0 16px;
  border: 0;
  border-radius: var(--radius-full);
  background: transparent;
  color: var(--muted-foreground);
  cursor: pointer;
  font-family: var(--font-display);
  font-size: 13px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  transition: color var(--duration-base) var(--ease-standard), background-color var(--duration-base) var(--ease-standard), border-color var(--duration-base) var(--ease-standard), box-shadow var(--duration-base) var(--ease-standard);
}
.tab:hover:not([aria-selected="true"]) {
  color: var(--foreground);
}
.tab[aria-selected="true"] {
  background: var(--card);
  color: var(--foreground);
  box-shadow: var(--shadow-sm);
}
```

### Table

```html
<table class="table"><thead><tr><th>…</th></tr></thead><tbody><tr><td>…</td></tr></tbody></table>
```

```css
.table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
  font-variant-numeric: tabular-nums;
}
.table th {
  text-align: left;
  height: 40px;
  padding: 0 16px;
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  background: var(--foreground);
  color: var(--background);
}
.table td {
  height: 60px;
  padding: 0 16px;
  border-bottom: 2px solid var(--border);
  color: var(--foreground);
  transition: background-color var(--duration-fast) var(--ease-standard);
}
.table tbody tr:hover td {
  background: var(--accent);
  color: var(--accent-foreground);
}
```

### Dialog / modal

```html
<div class="dialog-overlay"><div class="dialog" role="dialog" aria-modal="true">…</div></div>
```

```css
.dialog-overlay {
  position: fixed;
  inset: 0;
  background: rgba(7,8,10,0.78);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
  display: grid;
  place-items: center;
  padding: 24px;
}
.dialog {
  width: min(520px, 100%);
  background: var(--card);
  color: var(--card-foreground);
  border: 2px solid var(--foreground);
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-lg);
  padding: 32px;
}
```

### Text link

```html
<a class="link" href="…">Read more</a>
```

```css
.link {
  color: var(--foreground);
  text-decoration: underline;
  text-decoration-color: var(--primary);
  text-decoration-thickness: 3px;
  text-underline-offset: 4px;
  transition: color var(--duration-fast) var(--ease-standard), text-decoration-color var(--duration-fast) var(--ease-standard);
}
.link:hover {
  background: var(--primary);
  color: var(--primary-foreground);
  text-decoration-color: transparent;
}
```

## 8. Imagery & iconography

**Imagery.** High-contrast flash photography of crowds, hands and lasers, desaturated and printed through a green or pink duotone. Cut-out 3D chrome shapes (stars, spheres, wordmarks) float over photos. Always add film grain at 8% and a mono caption with date and venue.

**Icons.** Chunky 2px stroke icons with round caps at 24px, always inside a 40px circle outlined in `foreground`. Play and ticket icons fill with `primary` when active. Stars and sparkles are filled four-point shapes, used as bullets.

## 9. Do / Don't

**Do**

- Set display text in uppercase Syne ExtraBold and let it crowd the viewport
- Give every interactive surface a hard offset shadow (`--shadow-md`) that collapses on press
- Print ticket details in Space Mono with times in 24-hour format
- Use pink `flare` for one sticker or live dot per screen at most
- Pair acid-green fills with black text only

**Don't**

- Don't use acid green as text on light backgrounds; it fails contrast
- Don't use soft blurred shadows; the offset shadow is the only elevation
- Don't mix chrome stripe with more than one other gradient on a screen
- Don't set body copy in Syne; it's a display-only face
- Don't use pink and green at equal weight; green leads, pink punctuates

## 10. tokens.css

Drop-in, shadcn/ui-compatible. Works with Tailwind v4 as-is (the `@theme inline` block creates `bg-primary`, `text-muted-foreground`, `font-heading`, `text-display`, `rounded-ui-lg`, `shadow-ui-md`…). Plain CSS projects can ignore the `@theme` block.

```css
/* Acid Chrome, tokens.css
 * https://freedesignmd.com/system/acid-chrome
 * shadcn/ui-compatible variables. Light on :root, dark on .dark.
 * Default mode: dark, add class="dark" to <html>.
 */
@import url("https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Archivo:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap");

:root {
  --font-display: "Syne", ui-sans-serif, system-ui, -apple-system, sans-serif;
  --font-sans: "Archivo", ui-sans-serif, system-ui, -apple-system, sans-serif;
  --font-mono: "Space Mono", ui-monospace, SFMono-Regular, Menlo, monospace;
  --type-display-size: clamp(63px, 44.80px + 4.667vw, 112px);
  --type-display-leading: 0.92;
  --type-display-weight: 800;
  --type-display-tracking: -0.04em;
  --type-h1-size: clamp(44px, 36.57px + 1.905vw, 64px);
  --type-h1-leading: 0.98;
  --type-h1-weight: 800;
  --type-h1-tracking: -0.035em;
  --type-h2-size: clamp(26px, 23.77px + 0.571vw, 32px);
  --type-h2-leading: 1.05;
  --type-h2-weight: 700;
  --type-h2-tracking: -0.02em;
  --type-h3-size: 20px;
  --type-h3-leading: 1.2;
  --type-h3-weight: 700;
  --type-h3-tracking: -0.01em;
  --type-body-size: 16px;
  --type-body-leading: 1.55;
  --type-body-weight: 400;
  --type-body-tracking: 0em;
  --type-small-size: 14px;
  --type-small-leading: 1.5;
  --type-small-weight: 500;
  --type-small-tracking: 0em;
  --type-label-size: 11px;
  --type-label-leading: 1.3;
  --type-label-weight: 700;
  --type-label-tracking: 0.1em;
  --type-mono-size: 13px;
  --type-mono-leading: 1.5;
  --type-mono-weight: 400;
  --type-mono-tracking: 0em;
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-6: 24px;
  --space-8: 32px;
  --space-12: 48px;
  --space-16: 64px;
  --space-24: 96px;
  --space-32: 128px;
  --radius: 14px;
  --radius-sm: 8px;
  --radius-md: 14px;
  --radius-lg: 24px;
  --radius-xl: 36px;
  --radius-full: 9999px;
  --duration-instant: 70ms;
  --duration-fast: 130ms;
  --duration-base: 220ms;
  --duration-slow: 520ms;
  --ease-standard: cubic-bezier(0.3, 0, 0.1, 1);
  --ease-out: cubic-bezier(0.34, 1.56, 0.64, 1);
  --ease-in: cubic-bezier(0.6, 0, 1, 0.6);
  --reveal-distance: 24px;
  --reveal-stagger: 50ms;
  --container-max: 1360px;
  --gutter: 20px;
  --section-y: 96px;
  --section-y-mobile: 56px;
  --measure: 52ch;
  --background: #f0f2ea;
  --foreground: #0b0d08;
  --card: #fbfcf7;
  --card-foreground: #0b0d08;
  --muted: #e2e6d8;
  --muted-foreground: #4a5040;
  --primary: #b8f000;
  --primary-foreground: #0b0d08;
  --secondary: #dfe3d3;
  --secondary-foreground: #0b0d08;
  --accent: #d9f56a;
  --accent-foreground: #2b3300;
  --border: rgba(11,13,8,0.18);
  --input: rgba(11,13,8,0.34);
  --ring: #3f5a00;
  --destructive: #c4143c;
  --destructive-foreground: #ffffff;
  --success: #0b7a45;
  --success-foreground: #ffffff;
  --warning: #ffb020;
  --warning-foreground: #1e1200;
  --chart-1: #3f5a00;
  --chart-2: #c4107f;
  --chart-3: #0a7e9a;
  --chart-4: #c77d00;
  --chart-5: #6a4fd0;
  --shadow-sm: 2px 2px 0 rgba(11,13,8,0.9);
  --shadow-md: 4px 4px 0 rgba(11,13,8,0.9);
  --shadow-lg: 8px 8px 0 rgba(11,13,8,0.9), 0 30px 60px -20px rgba(11,13,8,0.4);
  --chrome-stripe: linear-gradient(180deg, #f6ffd2 0%, #b8f000 38%, #4f6e00 52%, #b8f000 66%, #f6ffd2 100%);
  --flare: #ff2fc8;
  --ticket: rgba(11,13,8,0.06);
}

.dark {
  --background: #07080a;
  --foreground: #f1f3ee;
  --card: #101214;
  --card-foreground: #f1f3ee;
  --muted: #1a1d20;
  --muted-foreground: #a1a79d;
  --primary: #c6ff1a;
  --primary-foreground: #0a0d02;
  --secondary: #1f2327;
  --secondary-foreground: #eef1e8;
  --accent: #2a3300;
  --accent-foreground: #e6ff8a;
  --border: rgba(255,255,255,0.12);
  --input: rgba(255,255,255,0.2);
  --ring: #c6ff1a;
  --destructive: #ff5a7a;
  --destructive-foreground: #170409;
  --success: #4ef0a0;
  --success-foreground: #03140b;
  --warning: #ffb020;
  --warning-foreground: #1e1200;
  --chart-1: #c6ff1a;
  --chart-2: #ff4dd8;
  --chart-3: #4df2ff;
  --chart-4: #ffb020;
  --chart-5: #b79cff;
  --shadow-sm: 2px 2px 0 rgba(198,255,26,0.9);
  --shadow-md: 4px 4px 0 rgba(198,255,26,0.9);
  --shadow-lg: 8px 8px 0 rgba(198,255,26,0.9), 0 30px 80px -20px rgba(198,255,26,0.25);
  --chrome-stripe: linear-gradient(180deg, #f4ffd0 0%, #c6ff1a 38%, #5a7a00 52%, #c6ff1a 66%, #f4ffd0 100%);
  --flare: #ff4dd8;
  --ticket: rgba(198,255,26,0.07);
}

/* Tailwind v4: utilities like bg-primary, text-muted-foreground, font-heading, text-display, rounded-ui-lg, shadow-ui-md */
@theme inline {
  --color-background: var(--background);
  --color-foreground: var(--foreground);
  --color-card: var(--card);
  --color-card-foreground: var(--card-foreground);
  --color-muted: var(--muted);
  --color-muted-foreground: var(--muted-foreground);
  --color-primary: var(--primary);
  --color-primary-foreground: var(--primary-foreground);
  --color-secondary: var(--secondary);
  --color-secondary-foreground: var(--secondary-foreground);
  --color-accent: var(--accent);
  --color-accent-foreground: var(--accent-foreground);
  --color-border: var(--border);
  --color-input: var(--input);
  --color-ring: var(--ring);
  --color-destructive: var(--destructive);
  --color-destructive-foreground: var(--destructive-foreground);
  --color-success: var(--success);
  --color-success-foreground: var(--success-foreground);
  --color-warning: var(--warning);
  --color-warning-foreground: var(--warning-foreground);
  --color-chart-1: var(--chart-1);
  --color-chart-2: var(--chart-2);
  --color-chart-3: var(--chart-3);
  --color-chart-4: var(--chart-4);
  --color-chart-5: var(--chart-5);
  --font-heading: var(--font-display);
  --font-body: var(--font-sans);
  --font-code: var(--font-mono);
  --radius-ui-sm: var(--radius-sm);
  --radius-ui-md: var(--radius-md);
  --radius-ui-lg: var(--radius-lg);
  --radius-ui-xl: var(--radius-xl);
  --text-display: var(--type-display-size);
  --text-display--line-height: var(--type-display-leading);
  --text-display--letter-spacing: var(--type-display-tracking);
  --text-display--font-weight: var(--type-display-weight);
  --text-h1: var(--type-h1-size);
  --text-h1--line-height: var(--type-h1-leading);
  --text-h1--letter-spacing: var(--type-h1-tracking);
  --text-h1--font-weight: var(--type-h1-weight);
  --text-h2: var(--type-h2-size);
  --text-h2--line-height: var(--type-h2-leading);
  --text-h2--letter-spacing: var(--type-h2-tracking);
  --text-h2--font-weight: var(--type-h2-weight);
  --text-h3: var(--type-h3-size);
  --text-h3--line-height: var(--type-h3-leading);
  --text-h3--letter-spacing: var(--type-h3-tracking);
  --text-h3--font-weight: var(--type-h3-weight);
  --text-body: var(--type-body-size);
  --text-body--line-height: var(--type-body-leading);
  --text-body--letter-spacing: var(--type-body-tracking);
  --text-body--font-weight: var(--type-body-weight);
  --text-small: var(--type-small-size);
  --text-small--line-height: var(--type-small-leading);
  --text-small--letter-spacing: var(--type-small-tracking);
  --text-small--font-weight: var(--type-small-weight);
  --text-label: var(--type-label-size);
  --text-label--line-height: var(--type-label-leading);
  --text-label--letter-spacing: var(--type-label-tracking);
  --text-label--font-weight: var(--type-label-weight);
  --text-mono: var(--type-mono-size);
  --text-mono--line-height: var(--type-mono-leading);
  --text-mono--letter-spacing: var(--type-mono-tracking);
  --text-mono--font-weight: var(--type-mono-weight);
  --shadow-ui-sm: var(--shadow-sm);
  --shadow-ui-md: var(--shadow-md);
  --shadow-ui-lg: var(--shadow-lg);
}

@layer base {
  body {
    background: var(--background);
    color: var(--foreground);
    font-family: var(--font-sans);
    font-size: var(--type-body-size);
    line-height: var(--type-body-leading);
    font-weight: var(--type-body-weight);
    letter-spacing: var(--type-body-tracking);
    -webkit-font-smoothing: antialiased;
  }
  .type-display {
    font-family: var(--font-display);
    font-size: var(--type-display-size);
    line-height: var(--type-display-leading);
    font-weight: var(--type-display-weight);
    letter-spacing: var(--type-display-tracking);
    text-transform: uppercase;
  }
  .type-h1 {
    font-family: var(--font-display);
    font-size: var(--type-h1-size);
    line-height: var(--type-h1-leading);
    font-weight: var(--type-h1-weight);
    letter-spacing: var(--type-h1-tracking);
    text-transform: uppercase;
  }
  .type-h2 {
    font-family: var(--font-display);
    font-size: var(--type-h2-size);
    line-height: var(--type-h2-leading);
    font-weight: var(--type-h2-weight);
    letter-spacing: var(--type-h2-tracking);
    text-transform: uppercase;
  }
  .type-h3 {
    font-family: var(--font-display);
    font-size: var(--type-h3-size);
    line-height: var(--type-h3-leading);
    font-weight: var(--type-h3-weight);
    letter-spacing: var(--type-h3-tracking);
  }
  .type-body {
    font-family: var(--font-sans);
    font-size: var(--type-body-size);
    line-height: var(--type-body-leading);
    font-weight: var(--type-body-weight);
    letter-spacing: var(--type-body-tracking);
  }
  .type-small {
    font-family: var(--font-sans);
    font-size: var(--type-small-size);
    line-height: var(--type-small-leading);
    font-weight: var(--type-small-weight);
    letter-spacing: var(--type-small-tracking);
  }
  .type-label {
    font-family: var(--font-mono);
    font-size: var(--type-label-size);
    line-height: var(--type-label-leading);
    font-weight: var(--type-label-weight);
    letter-spacing: var(--type-label-tracking);
    text-transform: uppercase;
  }
  .type-mono {
    font-family: var(--font-mono);
    font-size: var(--type-mono-size);
    line-height: var(--type-mono-leading);
    font-weight: var(--type-mono-weight);
    letter-spacing: var(--type-mono-tracking);
  }
  h1 {
    font-family: var(--font-display);
    font-size: var(--type-h1-size);
    line-height: var(--type-h1-leading);
    font-weight: var(--type-h1-weight);
    letter-spacing: var(--type-h1-tracking);
    text-transform: uppercase;
  }
  h2 {
    font-family: var(--font-display);
    font-size: var(--type-h2-size);
    line-height: var(--type-h2-leading);
    font-weight: var(--type-h2-weight);
    letter-spacing: var(--type-h2-tracking);
    text-transform: uppercase;
  }
  h3 {
    font-family: var(--font-display);
    font-size: var(--type-h3-size);
    line-height: var(--type-h3-leading);
    font-weight: var(--type-h3-weight);
    letter-spacing: var(--type-h3-tracking);
  }
  code, kbd, samp, pre {
    font-family: var(--font-mono);
  }
  ::selection {
    background: var(--primary);
    color: var(--primary-foreground);
  }
  .container {
    width: 100%;
    max-width: var(--container-max);
    margin-inline: auto;
    padding-inline: var(--gutter);
  }
  .section {
    padding-block: var(--section-y);
  }
  .prose {
    max-width: var(--measure);
  }
  .reveal {
    opacity: 0;
    transform: translateY(var(--reveal-distance));
    transition: opacity var(--duration-slow) var(--ease-out), transform var(--duration-slow) var(--ease-out);
    transition-delay: calc(var(--reveal-index, 0) * var(--reveal-stagger));
  }
  .reveal.is-in {
    opacity: 1;
    transform: none;
  }
  @media (prefers-reduced-motion: reduce) {
    .reveal { opacity: 1; transform: none; transition: none; }
    *, *::before, *::after { transition-duration: 0s !important; animation-duration: 0s !important; animation-iteration-count: 1 !important; }
  }
}
```

Tailwind v3:

```js
// tailwind.config.js, Tailwind v3 (v4 users: the @theme block in tokens.css does this)
module.exports = {
  darkMode: "class",
  theme: {
    extend: {
      colors: {
        "background": "var(--background)",
        "foreground": "var(--foreground)",
        "card": { DEFAULT: "var(--card)", foreground: "var(--card-foreground)" },
        "muted": { DEFAULT: "var(--muted)", foreground: "var(--muted-foreground)" },
        "primary": { DEFAULT: "var(--primary)", foreground: "var(--primary-foreground)" },
        "secondary": { DEFAULT: "var(--secondary)", foreground: "var(--secondary-foreground)" },
        "accent": { DEFAULT: "var(--accent)", foreground: "var(--accent-foreground)" },
        "border": "var(--border)",
        "input": "var(--input)",
        "ring": "var(--ring)",
        "destructive": { DEFAULT: "var(--destructive)", foreground: "var(--destructive-foreground)" },
        "success": { DEFAULT: "var(--success)", foreground: "var(--success-foreground)" },
        "warning": { DEFAULT: "var(--warning)", foreground: "var(--warning-foreground)" },
        chart: { 1: "var(--chart-1)", 2: "var(--chart-2)", 3: "var(--chart-3)", 4: "var(--chart-4)", 5: "var(--chart-5)" },
      },
      fontFamily: { heading: ["var(--font-display)"], body: ["var(--font-sans)"], code: ["var(--font-mono)"] },
      borderRadius: { "ui-sm": "var(--radius-sm)", "ui-md": "var(--radius-md)", "ui-lg": "var(--radius-lg)", "ui-xl": "var(--radius-xl)" },
      boxShadow: { "ui-sm": "var(--shadow-sm)", "ui-md": "var(--shadow-md)", "ui-lg": "var(--shadow-lg)" },
      transitionDuration: { instant: "var(--duration-instant)", fast: "var(--duration-fast)", base: "var(--duration-base)", slow: "var(--duration-slow)" },
      transitionTimingFunction: { standard: "var(--ease-standard)", out: "var(--ease-out)", in: "var(--ease-in)" },
      maxWidth: { container: "var(--container-max)", measure: "var(--measure)" },
    },
  },
};
```

Dependencies: `lucide-react`
