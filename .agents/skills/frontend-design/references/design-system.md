# Design System Tokens — Divya Shree Enterprises

## 1. Typography (Google Fonts / Bunny Fonts via CSP-safe link)
- **Display & UI Sans:** `'Plus Jakarta Sans'`, `ui-sans-serif`, `system-ui`, `sans-serif`
  - Hero headlines: `font-bold tracking-tight text-4xl sm:text-5xl leading-[1.08]`
  - Section headers: `font-semibold tracking-tight text-2xl text-[#111315]`
- **Technical Monospace:** `'JetBrains Mono'`, `ui-monospace`, `monospace`
  - Use `tabular-nums` for all INR (`₹`) prices, storage (`256GB`), battery health (`91%`), SKUs, and enquiry reference numbers (`DSE-202612-0042`).

## 2. Color Tokens
| Token | Hex | Usage |
| :--- | :--- | :--- |
| `--bg-canvas` | `#F7F6F2` | Main storefront page background (warm stone) |
| `--bg-surface` | `#FFFFFF` | Cards, drawers, modals, detail panels |
| `--bg-pedestal` | `#F1EFE9` | Product image backdrops & subtle spec chips |
| `--border-hairline` | `#E4E1D8` | Card borders, table dividers, input borders |
| `--ink-primary` | `#111315` | Primary headings, prices, active labels |
| `--ink-secondary` | `#52525B` | Descriptions, spec keys, helper text |
| `--accent-primary` | `#EA580C` | Primary CTA buttons ("Enquire Now", "Submit Enquiry"), active cart badge |
| `--accent-primary-hover` | `#C2410C` | Hover state for primary CTAs |
| `--trust-emerald` | `#047857` | Mint condition, verified repair seal, warranty badges |
| `--part-cobalt` | `#1D4ED8` | Component / spare part compatibility pills |

## 3. Component Patterns
- **Product Type Pills:**
  - Used Phone: `bg-stone-900 text-stone-50`
  - Repaired Phone: `bg-emerald-50 text-emerald-800 border border-emerald-200`
  - Mobile Component: `bg-sky-50 text-sky-800 border border-sky-200`
- **Condition Grade Badges:**
  - `Mint`: `bg-emerald-100 text-emerald-900`
  - `Good`: `bg-teal-50 text-teal-800`
  - `Fair`: `bg-amber-50 text-amber-800`
  - `Refurbished`: `bg-cyan-50 text-cyan-800`
- **Card Container:**
  - `bg-white border border-[#E4E1D8] rounded-2xl overflow-hidden transition-all duration-200 hover:border-stone-400 hover:shadow-[0_12px_30px_-12px_rgba(17,19,21,0.12)]`
- **Primary Button:**
  - `inline-flex items-center justify-center gap-2 rounded-xl bg-[#EA580C] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#C2410C] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#EA580C]`
- **Secondary Button:**
  - `inline-flex items-center justify-center gap-2 rounded-xl border border-[#D6D3C9] bg-white px-5 py-3 text-sm font-semibold text-[#111315] transition hover:bg-[#F7F6F2]`
