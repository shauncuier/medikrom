# Phase 1.5: Medikrom brand & hardening — design (short)

Date: 2026-12-07 · Approved by owner in chat · Roadmap: [`ROADMAP.md`](../../ROADMAP.md) Phase 1.5 · System: [`DESIGN-SYSTEM.md`](../../DESIGN-SYSTEM.md)

## Intent

The product is renamed **Medikrom (মেডিক্রম)** — "medical + in order" — because "DocFlow" is crowded (many document-workflow products, a 2024 US "DOCFLOW" software filing) and sounds like "documents". Name research: [`research_notes/product-name-check.md`](../../research_notes/product-name-check.md). Phase 1.5 makes every user-visible surface say Medikrom, applies the design-system tokens before feature screens are built on them, and closes review leftovers.

## Goals

- User-visible name = **Medikrom** (EN) / **মেডিক্রম** (BN): app name, `<title>`, sidebar/header logo, welcome page, auth layouts, emails' from-name.
- **Logo C "Pulse"** (owner's pick; chosen over A after review): teal rounded square (`--primary`) with a white heartbeat line. SVG component `AppLogoIcon`; favicon (`favicon.svg`, `favicon.ico`), `apple-touch-icon.png` (180 px). Reference drawing: mockup board `LogoOptions` option C — viewBox `0 0 48 48`, `rect width=48 height=48 rx=12` fill primary, path `M8 26h8l4-10 5 17 4-12 3 5h8`, `fill="none"`, stroke white, `stroke-width` 3.5 (≥32 px) / 4 (24–32 px) / 6 (16 px), round caps and joins. Dark variant: mark fill `oklch(0.72 0.11 180)`, line `oklch(0.16 0.008 180)`. Wordmark: "Medikrom" (Instrument Sans 700) with "মেডিক্রম" (Noto Sans Bengali 600, primary colour) beneath or beside.
- **Welcome page** (EN/BN): Medikrom promise line, three benefits (serials without the crowd; clear prescriptions with QR verify; works on a phone, even on slow internet), "For doctors — start free" → register, "Log in". No invented numbers, testimonials or prices.
- **Tokens** per DESIGN-SYSTEM.md §2.1 (tinted neutrals hue 180, `--info`/`--info-foreground`, `--destructive-foreground` fix, dark `--warning` tune, `--ring`), mapped in `@theme`; contrast ≥ 4.5:1 for text pairs verified by a test or script.
- **Type** per §3: scale utilities/classes and `:lang(bn)` line-height rules; `tabular-nums` usage for numbers.
- **`/dev/components`** page, registered only when `app()->environment('local','testing')`: shows buttons, inputs, badges (incl. queue status variants §2.2), cards, alerts, toasts, skeleton, empty state, switchers — in EN/BN and light/dark toggles; 360 px safe. Excluded from production routes (test proves 404 in production env).
- **Leftovers:** `scripts/check-raw-sql.sh` also flags `DB::connection(...)->table|select|statement|insert|update|delete(`, `DB::query(`, `->fromRaw(`, with self-test cases.

## Non-goals

Auth/onboarding (Phase 2), new domain components (`SerialNumber`, `QueueRow`… — Phase 4A), marketing site beyond the welcome page, renaming internal identifiers.

## Decisions

| Topic                                                                                   | Decision                                                                                                                                                   | By            |
| --------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------- |
| Name                                                                                    | Medikrom / মেডিক্রম                                                                                                                                         | Owner         |
| Logo                                                                                    | Option C, Pulse (heartbeat line). Claude noted the motif is common among clinics; owner chose it                                                           | Owner         |
| Internal names (`df_tenant`, `df_locale`, repo folder, `docflow` strings in code/tests) | **Keep** — renaming adds risk, no user value                                                                                                               | Claude's call |
| `APP_NAME`                                                                              | `config('app.name')` default `Medikrom`; `.env.example` `APP_NAME=Medikrom`; local `.env` line updated by the controller (implementers never touch `.env`) | Claude's call |
| Docs                                                                                    | Add a "Renamed to Medikrom" note at the top of BUILD-SPEC, PROJECT-ANALYSIS, ROADMAP, UX/DESIGN docs; don't rewrite history                                | Claude's call |
| Welcome copy                                                                            | Written natively in EN and BN; BN reviewed later by the native reviewer (known gap)                                                                        | Claude's call |

## Approaches considered

1. Full rename incl. internal identifiers — rejected: churn and risk (cookies, tests) for no user value.
2. **User-visible rename + brand assets + tokens (picked).**
3. Brand only, tokens later — rejected: Phase 2/4 screens would be built on tokens that then change.

## Done when

No user-visible "Laravel" or "DocFlow" (test greps rendered pages/props and lang files); logo renders at 16/32/180 px; welcome page EN/BN passes axe + 360 px in e2e; token contrast check passes; `/dev/components` 404s in production; raw-SQL self-test covers the new patterns; `composer ci:check` + `npm run e2e` green; STATUS/CHECKLIST updated.

## Left to the builder

Exact file names for the components page, how favicon/PNG are generated (committed static files are fine), welcome page layout details within DESIGN-SYSTEM.md rules.
