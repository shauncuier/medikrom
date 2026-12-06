# DocFlow design system

> Renamed to **Medikrom (মেডিক্রম)** on 2026-12-07; older text may say DocFlow.

Date: 2026-12-07. Stack: Tailwind 4 tokens in `resources/css/app.css`, shadcn/Radix components in `resources/js/components/ui`, app components in `resources/js/components`. Strategy: [`UX-STRATEGY.md`](UX-STRATEGY.md). Flows: [`USER-FLOWS.md`](USER-FLOWS.md).

Direction in three words: **calm, quick, trustworthy.** One teal accent on warm-tinted neutrals; the serial number is the hero; no gradients, glows, glossy blobs or emoji UI.

---

## 1. Audit of what exists (Phase 1)

**Components reviewed:** 26 shadcn primitives + 2 app switchers · **Score:** 62/100 (good base, gaps in tokens and domain components)

| Area                       | Finding                                                                  | Action                                                       |
| -------------------------- | ------------------------------------------------------------------------ | ------------------------------------------------------------ |
| Colour tokens              | Teal `--primary`, `--success`, `--warning` added; contrast ≥ 4.5:1       | Keep                                                         |
| Neutrals                   | Pure grey (`oklch(x 0 0)`) from the starter kit; feels cold next to teal | Tint toward hue 180, chroma 0.005–0.01 (§2.1)                |
| `--destructive-foreground` | Equals `--destructive` (red on red) — starter-kit bug                    | Fix to near-white (§2.1)                                     |
| Info / queue states        | Missing                                                                  | Add `--info` and queue state tokens (§2.2)                   |
| Dark `--warning`           | Same as light                                                            | Tune for dark (§2.1)                                         |
| Typography                 | Instrument Sans + Noto Sans Bengali loaded; no type scale defined        | Add scale + Bangla line heights (§3)                         |
| Spacing                    | Tailwind default 4 px scale; ad-hoc usage                                | Document usage rules (§4)                                    |
| Domain components          | None (serial, queue row, medicine line…)                                 | Build per §7, Phase 1.5/4A/5A                                |
| Docs                       | None                                                                     | This file + a `/dev/components` page (Phase 1.5, local only) |

---

## 2. Colour

All colours are OKLCH tokens defined in `:root` and `.dark`, mapped in `@theme` as `--color-*`. Components use **semantic classes only** (`bg-primary`, `text-muted-foreground`), never raw values (spec §20; checked in review).

### 2.1 Core tokens (proposed values; ✅ = already in app.css)

| Token                      | Light                    | Dark                    | Use                                                          |
| -------------------------- | ------------------------ | ----------------------- | ------------------------------------------------------------ |
| `--background`             | `oklch(0.99 0.004 180)`  | `oklch(0.16 0.008 180)` | Page                                                         |
| `--foreground`             | `oklch(0.2 0.01 180)`    | `oklch(0.96 0.005 180)` | Body text                                                    |
| `--card`                   | `oklch(1 0 0)`           | `oklch(0.2 0.01 180)`   | Surfaces                                                     |
| `--muted`                  | `oklch(0.965 0.006 180)` | `oklch(0.25 0.01 180)`  | Subtle fills, table stripes                                  |
| `--muted-foreground`       | `oklch(0.48 0.012 180)`  | `oklch(0.72 0.01 180)`  | Secondary text (≥ 4.5:1 on background)                       |
| `--border`                 | `oklch(0.9 0.008 180)`   | `oklch(0.3 0.01 180)`   | Dividers, card and table lines                               |
| `--input`                  | `oklch(0.62 0.012 180)`  | `oklch(0.52 0.012 180)` | Input boundaries (≥ 3:1 on background and card, WCAG 1.4.11) |
| `--primary` ✅             | `oklch(0.45 0.09 180)`   | `oklch(0.72 0.11 180)`  | Brand, main actions                                          |
| `--primary-foreground` ✅  | `oklch(0.985 0 0)`       | `oklch(0.18 0.03 180)`  | Text on primary                                              |
| `--ring`                   | `oklch(0.55 0.1 180)`    | `oklch(0.75 0.1 180)`   | Focus ring (visible on both)                                 |
| `--success` ✅             | `oklch(0.45 0.12 150)`   | `oklch(0.72 0.15 150)`  | Done, verified, paid                                         |
| `--warning` ✅             | `oklch(0.8 0.15 80)`     | `oklch(0.75 0.14 80)`   | Waiting long, trial ending, offline                          |
| `--warning-foreground` ✅  | `oklch(0.2 0.04 70)`     | `oklch(0.18 0.04 70)`   | Text on warning                                              |
| `--destructive`            | `oklch(0.55 0.2 27)`     | `oklch(0.57 0.19 25)`   | No-show, cancel, errors, allergy                             |
| `--destructive-foreground` | `oklch(0.985 0 0)`       | `oklch(0.985 0 0)`      | **Fix:** text on destructive                                 |
| `--info` (new)             | `oklch(0.5 0.12 250)`    | `oklch(0.72 0.11 250)`  | Neutral notices, "booked"                                    |
| `--info-foreground` (new)  | `oklch(0.985 0 0)`       | `oklch(0.16 0.03 250)`  | Text on info                                                 |
| `--destructive-text` (new) | `oklch(0.5 0.2 27)`      | `oklch(0.7 0.19 25)`    | Destructive used as text on page/card                        |
| `--warning-text` (new)     | `oklch(0.5 0.1 70)`      | `oklch(0.75 0.14 80)`   | Warning used as text on page/card                            |

Fill vs text: `destructive` and `warning` are fills (paired with their `-foreground`); when the colour is text or an icon on `background`/`card`, use `text-destructive-text` / `text-warning-text`, because the fill values cannot meet 4.5:1 in both themes. `primary`, `success` and `info` serve as both.

Rule: every foreground/background pair ≥ 4.5:1 (text) or ≥ 3:1 (icons, borders that carry meaning). `scripts/check-contrast.mjs` (in `ci:check`) fails on any pair below its minimum, including `input` on `background` and `card` (3:1). `--input` is for boundaries only; don't use it as a fill.

### 2.2 Queue state colours (new, Phase 4A)

Status is never colour-only: each state has a label and an icon.

| State       | Token pair         | Icon (lucide)    | Label EN / BN            |
| ----------- | ------------------ | ---------------- | ------------------------ |
| Booked      | `info` soft        | `calendar-clock` | Booked / বুক করা           |
| Waiting     | `warning` soft     | `hourglass`      | Waiting / অপেক্ষায়         |
| With doctor | `primary` solid    | `stethoscope`    | With doctor / ডাক্তারের কাছে |
| Done        | `success` soft     | `check`          | Done / শেষ               |
| No-show     | `destructive` soft | `user-x`         | No-show / আসেননি         |
| Cancelled   | `muted`            | `x`              | Cancelled / বাতিল         |

"Soft" = `bg-{token}/12 text-{token}` in light, `bg-{token}/20` in dark (verified by `scripts/check-contrast.mjs`, which composites the tint over `background` and `card` in sRGB; ≥ 5.1:1). Text uses `text-warning-text` / `text-destructive-text` for those two.

---

## 3. Typography

**Families:** `--font-sans: 'Instrument Sans', 'Noto Sans Bengali', ui-sans-serif, system-ui, sans-serif` ✅. Latin glyphs fall through to Instrument Sans, Bangla to Noto Sans Bengali. Subset Noto Sans Bengali to Bangla + digits for the first paint on slow networks (spec §19.4).

**Numerals:** use `font-variant-numeric: tabular-nums` (`tabular-nums` class) for serials, times, money and counters so columns don't jump.

### Scale (rem at 16 px root)

| Token     | Size / line-height Latin | Line-height when `lang="bn"` | Weight       | Use                                                             |
| --------- | ------------------------ | ---------------------------- | ------------ | --------------------------------------------------------------- |
| `display` | 3rem / 1.1               | 1.25                         | 600          | Now-serving serial, ticket serial                               |
| `h1`      | 1.5rem / 1.25            | 1.45                         | 600          | Page title                                                      |
| `h2`      | 1.25rem / 1.3            | 1.5                          | 600          | Section title                                                   |
| `h3`      | 1.0625rem / 1.4          | 1.55                         | 600          | Card title                                                      |
| `body`    | 1rem / 1.5               | 1.7                          | 400          | Default text, inputs (never < 16 px on inputs: avoids iOS zoom) |
| `small`   | 0.875rem / 1.45          | 1.65                         | 400          | Meta, helper text                                               |
| `caption` | 0.75rem / 1.4            | 1.6                          | 500          | Badges, table headers (not uppercase+tracked)                   |
| `serial`  | 1.75rem / 1              | 1.15                         | 700, tabular | Serial number in queue rows                                     |

Implementation: `html:lang(bn)` overrides the `--text-*--line-height` theme variables that Tailwind's `text-*` utilities read (so an explicit `leading-*` still wins), plus heading fallbacks in `@layer base`. The blade view sets `<html lang>` on full loads and `resources/js/app.tsx` updates it after each Inertia visit, so an in-app language switch takes effect at once. Don't use `uppercase` or letter-spacing on Bangla.

---

## 4. Spacing, layout, radius, elevation, motion

- **Spacing:** Tailwind 4 px scale. Use 2/3/4/6/8/12 (8/12/16/24/32/48 px). Card padding 16 px mobile, 24 px desktop. Gap between list rows 8 px; between sections 24–32 px.
- **Layout:** mobile-first; breakpoints `sm 640`, `md 768`, `lg 1024`, `xl 1280`. Front desk: one column < 1024; queue + patient panel side by side ≥ 1024. Max content width 1200 px; forms 640 px.
- **Touch:** min 44 px; front-desk primary actions 48 px; 8 px minimum between adjacent destructive and primary actions.
- **Radius:** `--radius: 0.625rem` ✅ (10 px); inputs/buttons `md`, cards `lg`, pills full.
- **Elevation:** borders first; shadows only for overlays: `sm` (cards on muted bg), `md` (popovers), `lg` (dialogs/sheets). No coloured shadows or glows.
- **Motion:** 120 ms (hover/press), 200 ms (enter/exit), ease-out; respect `prefers-reduced-motion` (fades only). New queue row: 600 ms background highlight fade, no bounce.
- **Icons:** lucide-react, 20 px default, 24 px in the front-desk bar, stroke 2; always paired with text in navigation and status.

---

## 5. Content and number formatting

| Thing                             | Format                                                                               |
| --------------------------------- | ------------------------------------------------------------------------------------ |
| Serial                            | `১৮` in Bangla UI, `18` in English; prefixed "Serial / সিরিয়াল" in prose              |
| Time                              | 12-hour with সকাল/দুপুর/বিকাল/সন্ধ্যা/রাত in Bangla; `7:30 PM` in English; always Asia/Dhaka |
| Date                              | `শনি, ৭ ডিসে` / `Sat, 7 Dec`                                                         |
| Money                             | `৳৯৯৯` / `৳999`, no decimals                                                         |
| Phone, BMDC, TrxID, drug strength | Always Latin digits                                                                  |
| Names                             | Never truncate in the queue; wrap to 2 lines                                         |

---

## 6. Core components (shadcn, existing — usage rules)

| Component                                | Variants                                                                                                                     | Rules                                                                                                                     |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Button                                   | `default` (primary), `secondary`, `outline`, `ghost`, `destructive`, `link`; sizes `sm`, `default`, `lg` (48 px, front desk) | One primary per view; destructive needs text, not just an icon; loading state keeps width and shows a spinner + "Saving…" |
| Input / Select / Checkbox / Toggle-group | —                                                                                                                            | Label above, helper below, error replaces helper in `destructive` with icon; 16 px text                                   |
| Input-OTP                                | 6 slots                                                                                                                      | Auto-advance, paste whole code, numeric keyboard                                                                          |
| Dialog / Sheet                           | Sheet on mobile, Dialog ≥ md                                                                                                 | Only for irreversible or multi-field tasks; Esc closes; focus trapped and returned                                        |
| Badge                                    | `default`, `secondary`, `outline`, + status variants (§2.2)                                                                  | Text + icon, never colour alone                                                                                           |
| Card                                     | —                                                                                                                            | Border, no shadow by default                                                                                              |
| Skeleton                                 | —                                                                                                                            | Matches final layout; no shimmer on reduced motion                                                                        |
| Sonner (toast)                           | success, error, **undo**                                                                                                     | Bottom on mobile, bottom-right desktop; undo toasts 6 s; errors stay until dismissed                                      |
| Tooltip                                  | —                                                                                                                            | Never the only place information lives (touch devices)                                                                    |
| Sidebar / bottom tabs                    | —                                                                                                                            | ≤ 5 items; active item uses `primary` text + indicator bar                                                                |

---

## 7. Domain components (new)

### 7.1 `SerialNumber` (Phase 4A)

Displays a serial in the screen language with tabular digits. Props: `value: number`, `size: 'row' | 'ticket' | 'display'`, `source?: 'walk_in' | 'phone' | 'online'` (small icon). A11y: `aria-label="Serial 18"` / `"সিরিয়াল ১৮"`.

### 7.2 `QueueRow` (Phase 4A)

Serial (left, `serial` type) · name (2-line wrap) + age/sex + phone last 4 · status badge · primary row action (state-dependent: Check in / Call / Done) · overflow menu. Height ≥ 64 px; whole row tappable to open the patient panel; the row action has its own 48 px hit area. States: default, highlighted (just added), current (with doctor: primary left border), muted (done/cancelled, collapsed under "Done (12)").

### 7.3 `FrontDeskBar` (Phase 4A)

Fixed bottom bar on mobile (top toolbar on desktop): **+ Walk-in** (primary lg), **Call next** (secondary lg when a doctor is in session), counters. Keyboard: `N`, `Enter`.

### 7.4 `PatientQuickAdd` (Phase 4A)

Sheet with phone field first (numeric keypad, `01` hint, live match list after 6 digits), then name, age (number), gender (3-way toggle). Submit on Enter. Shows "Already serial 12 today" warning.

### 7.5 `SessionHeader` (Phase 4A)

Chamber name · date · time range · capacity meter (`23/40`) · delay button · now-serving link.

### 7.6 `NowServingDisplay` (Phase 4A)

Full-screen, `display` serial, next 3 serials, chamber name, clock; high contrast; dark by default.

### 7.7 `MedicineLine` (Phase 5A)

Line text per spec §13.2 (`Tab. Napa 500 mg`), dose quick picks, duration chips, meal toggle, instructions, steps; allergy warning strip (`destructive`) with "may" wording; drag handle to reorder; delete with undo.

### 7.8 `MedicineSearch` (Phase 5A)

Combobox: results show form abbreviation, brand with matched letters bold, strength, generic, maker, badges (favourite, used ×n, custom); Enter adds and focuses dose. Empty query → "Your usual medicines".

### 7.9 `DocumentUploadSlot` (Phase 3A)

Title + why it's needed · camera / file buttons · preview thumbnail · size/type hint · progress · states: empty, uploading (%), uploaded, rejected (admin note), error (retry). Compresses images client-side before upload.

### 7.10 `VerificationStatusCard` (Phase 3A)

Not submitted (muted) · Under review (info) · Verified (success, BMDC shown) · Needs changes (warning + note + action).

### 7.11 `ConnectivityBanner` (Phase 8A)

Online (hidden) · Slow (muted, "Slow connection") · Offline (warning, "No internet — changes are saved and will sync") · Syncing (info, count).

### 7.12 `PlanCard` and `ManualPaymentSteps` (Phase 6A)

Plan cards with yearly default and monthly equivalent; payment steps with copy buttons (number, amount digits only, reference) and TrxID field with format help.

### 7.13 `EmptyState`

Icon (muted, 32 px) · one-line title · one-line help · one primary action. No illustrations.

### 7.14 `PhoneInput`

Country fixed to +880, accepts `01XXXXXXXXX`, Bangla digits converted to Latin on input, validates 11 digits, displays grouped `01712-345678`.

---

## 8. Patterns

- **Forms:** single column; required fields unmarked, optional ones labelled "(optional)"; validate on blur, re-validate on change after an error; submit button never disabled for validation — show errors instead.
- **Lists vs tables:** mobile = card/row lists; desktop ≥ lg may use tables with sticky header; > 100 rows virtualised.
- **Destructive actions:** routine reversible → act + undo toast; irreversible → dialog naming the object ("Void prescription RX-…?") with a reason field where the spec requires one.
- **Loading:** skeletons for first load; inline spinners for actions; optimistic updates on the front desk with rollback on error.
- **Errors:** inline near the cause; page-level error state with retry; never raw codes to users (API codes stay for clients).
- **Empty → first action:** every empty list states the next step (e.g. "No serials yet. Add the first walk-in.").
- **Language:** switching language never loses form input.
- **Printing:** print CSS for prescription and tickets; A5 portrait default; QR ≥ 22 mm.

---

## 9. Accessibility checklist (per component)

Role and name set · keyboard reachable in visual order (no positive `tabIndex`) · focus ring visible (2 px `ring` + offset) · state changes announced (`aria-live="polite"` for queue updates, `assertive` for errors) · contrast checked in light and dark · 360 px without horizontal scroll · Bangla labels fit without truncation · axe has no serious/critical issues (e2e).

---

## 10. Do and don't

| Do                                                      | Don't                                     |
| ------------------------------------------------------- | ----------------------------------------- |
| Make the serial number the largest thing in a queue row | Hide the serial in a secondary column     |
| Use one primary button per view                         | Stack two teal buttons side by side       |
| Pair every status colour with a label and icon          | Rely on red/green alone                   |
| Write Bangla copy natively, then English                | Machine-translate English UI into Bangla  |
| Keep drug names and strengths in Latin script           | Transliterate drug names into Bangla      |
| Show undo for routine queue actions                     | Ask "Are you sure?" for every tap         |
| Use tinted neutrals and borders for structure           | Use gradients, glows, glass, emoji labels |

---

## 11. Next steps

1. Phase 1.5: apply §2.1 token changes, add `--info`, fix `--destructive-foreground`, add the type scale and `:lang(bn)` rules, build a local `/dev/components` page.
2. Phase 3A: `DocumentUploadSlot`, `VerificationStatusCard`, `PhoneInput`.
3. Phase 4A: `SerialNumber`, `QueueRow`, `FrontDeskBar`, `PatientQuickAdd`, `SessionHeader`, `NowServingDisplay`.
4. Phase 5A: `MedicineSearch`, `MedicineLine`, prescription print CSS.
5. Every new component lands with EN/BN copy, light/dark check, 360 px check and an axe pass.
