# CLAUDE.md

Behavioral guidelines to reduce common LLM coding mistakes, merged with Hugo Petshop project specifications.

**Tradeoff:** These guidelines bias toward caution over speed. For trivial tasks, use judgment.

## 1. Think Before Coding

**Don't assume. Don't hide confusion. Surface tradeoffs.**

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them - don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

## 2. Simplicity First

**Minimum code that solves the problem. Nothing speculative.**

- No features beyond what was asked.
- No abstractions for single-use code.
- No "flexibility" or "configurability" that wasn't requested.
- No error handling for impossible scenarios.
- If you write 200 lines and it could be 50, rewrite it.

Ask yourself: "Would a senior engineer say this is overcomplicated?" If yes, simplify.

## 3. Surgical Changes

**Touch only what you must. Clean up only your own mess.**

When editing existing code:
- Don't "improve" adjacent code, comments, or formatting.
- Don't refactor things that aren't broken.
- Match existing style, even if you'd do it differently.
- If you notice unrelated dead code, mention it - don't delete it.

When your changes create orphans:
- Remove imports/variables/functions that YOUR changes made unused.
- Don't remove pre-existing dead code unless asked.

The test: Every changed line should trace directly to the user's request.

## 4. Goal-Driven Execution

**Define success criteria. Loop until verified.**

Transform tasks into verifiable goals:
- "Add validation" → "Write tests for invalid inputs, then make them pass"
- "Fix the bug" → "Write a test that reproduces it, then make them pass"
- "Refactor X" → "Ensure tests pass before and after"

For multi-step tasks, state a brief plan:
1. [Step] → verify: [check]
2. [Step] → verify: [check]
3. [Step] → verify: [check]

Strong success criteria let you loop independently. Weak criteria ("make it work") require constant clarification.

---

## 5. Hugo Petshop — Project Architecture & Non-Negotiable Rules

### Tech Stack & Design System
- **Stack:** Laravel 11, MySQL, Blade, Tailwind CSS v3, Alpine.js, `barryvdh/laravel-dompdf`, and `.xlsx` Excel export.
- **Visual Reference:** Match the approved Figma mockups stored in `docs/mockups/` 1:1.
- **Color Palette:** Warm cream background `#FAF7F2`, white cards/sidebar `#FFFFFF` with border `#E7E5E4` (`rounded-2xl`), primary dark `#18181B`, and warm amber-yellow accent `#F59E0B`.
- **Language:** Indonesian across all UI labels and copy (English terms only for established titles like *Healthy Report Card*, *Pet Hotel*, *Grooming*).

### Verified Business Logic (From Client Interviews)
- **Operating Hours:** Monday–Saturday `09.00 – 20.00 WIB` (last grooming slot `18.00`); Sunday `09.00 – 17.00 WIB` (last grooming slot `15.00`).
- **Default Pet Hotel Capacity:** `18` cat cages and `8` dog cages (adjustable by Admin in *Jadwal & Kuota*).
- **Pet Hotel Day Calculation:** Check-in today until check-out tomorrow at `12.00 PM` counts as `1 day`. Check-out past `12.00 PM` automatically adds `+1 day`.
- **Official Pricing:**
  - Pet Hotel Dog: Small (`< 4 kg`) = `Rp 40.000/day`, Medium (`4–10 kg`) = `Rp 60.000/day`, Large (`> 10 kg`) = `Rp 80.000/day`.
  - Pet Hotel Cat: All sizes = `Rp 45.000/day`.
  - Grooming: 3 main packages (Paket A, B, C) + *Cukur Bulu Belum Mandi* (`Rp 75.000`).
  - Minimum order for free shipping in Landing Page info/FAQ = `Rp 150.000`.
- **Down Payment (DP) & Payment Rules:**
  - Global DP percentage is configured in Admin *Pengaturan* (default `50%`), with an optional `custom_dp_persen` per service package (overrides global DP if set). If effective DP is `0%`, skip Step 4 payment upload and auto-approve the reservation.
  - Payment hold timer = `1 hour` (auto-cancels and releases slot/cage if unpaid after 1 hour without uploaded proof).
  - Payment methods: Static **QRIS** (image uploaded by Admin) and **Bank Transfer**.
  - Rejecting proof (`Tolak bukti`) reverts status to *Menunggu Pembayaran* so the user can re-upload; cancelling (`Batalkan`) releases the slot.
  - Remaining balance settlement (`Konfirmasi Pelunasan Sisa`) is checked separately by Admin from service completion.
- **Pet Profile & Screening:**
  - `jenis_hewan` only allows `kucing` or `anjing`; `berat_kg` is required.
  - For Pet Hotel, if vaccine status is `Belum vaksin` or `Tidak tahu`, allow booking but attach a visible `"Perlu Pertimbangan Toko"` warning badge on Admin views.
- **Healthy Report Card:**
  - Must export as **PDF** (both Admin preview and User history).
  - **DO NOT** include body temperature fields.
  - Pet Hotel checklist must include morning & evening feeding schedule, out-of-cage playtime/walk, and external hygiene checks.