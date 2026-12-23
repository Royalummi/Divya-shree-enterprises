---
name: frontend-design
description: >-
  Guides designing and implementing distinctive, Dribbble-grade, non-AI-generic frontend interfaces in Laravel Blade, Tailwind CSS, and Alpine.js for Divya Shree Enterprises. Use whenever creating or updating storefront pages, product cards, spec tables, enquiry modals/drawers, customer dashboards, or admin UI views.
---

# Frontend Design — Precision Hardware Retail Craft

Use this skill before writing or styling any Blade view (`resources/views/**/*.blade.php`) so **Divya Shree Enterprises** feels like a curated, high-trust electronics & repair flagship — never a generic AI-generated template.

Consult [design-system.md](./references/design-system.md) for the exact typography pairings, color palette, spacing rhythm, and component tokens.

## Anti-"AI Slop" Rules (Mandatory)

Never produce generic AI web clichés:
- **No generic purple/blue SaaS gradients**, glowing blobs, or `bg-indigo-600` everywhere.
- **No cookie-cutter 3-column symmetric icon-in-a-circle feature grids.**
- **No monotonous equal-weight card walls** with bland `rounded-lg shadow-sm` boxes and placeholder marketing copy.
- **No default system fonts alone** — load an intentional editorial + technical font pairing (e.g., `Plus Jakarta Sans` / `Instrument Sans` for headings & UI + `JetBrains Mono` for prices, SKUs, storage/RAM specs, battery %, and `DSE-*` enquiry reference codes).

## Aesthetic Direction: Tactile Mobile Hardware Atelier

Think **Back Market × Teenage Engineering × Apple Refurbished Storefront**:
1. **Surface & Contrast:** Warm stone/alabaster canvas (`#F7F6F2`), crisp pure-white product pedestals (`#FFFFFF`), deep obsidian ink (`#111315`), hairline borders (`1px solid #E5E3DC`), and deliberate accent colors:
   - **Signal Orange / Terracotta (`#EA580C`)** for primary Enquiry CTAs and active cart indicators.
   - **Verified Emerald (`#0F766E` / `#059669`)** for Mint/Refurbished condition badges, battery health, and warranty seals.
   - **Slate Cobalt (`#1E3A5F`)** for technical spare-part / component compatibility tags.
2. **Editorial Hierarchy & Layout Rhythm:**
   - **Asymmetric / Bento Hero:** Pair bold typographic positioning + live search/category jump on the left with a curated hardware showcase card (featured Mint phone, certified Repaired unit, or OEM display module with real spec callouts) on the right.
   - **Product Cards That Sell:** Clean 4:3 or 1:1 studio-style image frame on `#F3F2EE` background, floating top-left condition/type pill, monospace spec strip (`128GB · 92% Batt · 30d Warranty` or `OEM Pull · iPhone 13`), clear INR `₹` tabular-nums price, and subtle hover elevation + quick-enquiry trigger.
   - **Product Detail Page (PDP):** Sticky left-column multi-image gallery with keyboard/Alpine thumbnail switching; right-column decision stack (condition badge, warranty seal, transparent repair summary or component compatibility list, dual **"Quick Enquire"** + **"Add to Enquiry Cart"** tactile actions).
3. **Micro-Interactions (Alpine.js + CSS):**
   - Smooth slide-over **Enquiry Cart Drawer** accessible from any storefront page without full page reload where appropriate, with live item count badge.
   - Crisp filter chips, range pills, and instant Alpine image preview / modal focus trapping (`x-trap` / Escape to close).
   - Subtle CSS transitions (`duration-200 ease-out`) — purposeful motion, never distracting bounce/confetti.
4. **Admin Workbench Craft:**
   - High-density, distraction-free operational layout: clear tabular-nums data tables, status pill colors (`new` amber, `contacted` sky, `quoted` violet/indigo, `closed` emerald, `cancelled` rose), split-pane enquiry detail view (Items Snapshot + Customer Details on left, Quote & Status Log Timeline on right).

## Security & Blade Discipline

- Always use `{{ $value }}` (never `{!! !!}` on dynamic content).
- Include `@csrf` in every state-changing form and `X-CSRF-TOKEN` in any Alpine `fetch()` calls.
- Ensure mobile-first responsiveness (`375px` to `1440px`) and accessible contrast (`>= 4.5:1`), visible focus rings (`focus-visible:ring-2`), and real semantic HTML (`<header>`, `<main>`, `<nav>`, `<article>`).

## Verification

Before finishing any UI change:
1. Run `npm.cmd run build` (or `npm run build`) and confirm Vite compiles Tailwind CSS + Alpine.js with zero errors.
2. Inspect rendered pages across mobile (`375px`) and desktop (`1280px`) viewports (using the `browser` subagent when a local server is running) to verify visual polish, alignment, typography, and zero horizontal overflow.
