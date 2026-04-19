# Project Civis — Comprehensive Technical Specification

## 1. Project Overview & Identity
**Civis** is a professional-grade, mobile-first intelligence platform for political data management. It handles sensitive citizen data and geospatial building information.

* **Stack:** Laravel 13 (PHP 8.3+), Inertia.js v3 (Vue 3), PostgreSQL 16+, Tailwind CSS 4.
* **UI Components:** Headless UI, Lucide Icons.
* **Aesthetics:** "Operative Dark." 
    * **Primary Background:** `#121212` (True Dark Grey).
    * **Surface/Cards:** `#181818`.
    * **Borders:** `#2D2D2D`.
    * **Restriction:** Strictly NO blue-grey or slate hues in dark mode. No generic AI purple/blue gradients.
* **Device Strategy:** Mobile-First (designed for phones and tablets). Large touch targets (min 44px), bottom-sheet patterns, and reactive layouts.

---

## 2. Database Schema & Migration Requirements

### A. Core Extensions
Migrations must explicitly enable:
1. `CREATE EXTENSION IF NOT EXISTS pg_trgm;`
2. `CREATE EXTENSION IF NOT EXISTS unaccent;`

### B. Table: `addresses`
| Field | Type | Attributes |
| :--- | :--- | :--- |
| `id` | UUID | Primary Key |
| `name` | String | Building name (English) |
| `name_dv` | String | Building name (Dhivehi) |
| `postalcode` | Integer | |
| `district` | String | e.g., "M", "H" |
| `district_dv`| String | |
| `lat` | Decimal | (10, 8) |
| `lng` | Decimal | (11, 8) |
| `road` | String | Road name (English) |
| `road_dv` | String | Road name (Dhivehi) |

**Indexing:** GIN index on `name`, `name_dv`, and `road` using `gin_trgm_ops`.

### C. Table: `voters`
| Field | Type | Attributes |
| :--- | :--- | :--- |
| `voter_id` | String | Primary Key (Index: B-Tree + GIN) |
| `name` | String | Full Name (Index: GIN) |
| `photo` | Text | Path or URL |
| `gender` | Enum | ['M', 'F'] |
| `mobile` | String | (Index: GIN) |
| `party` | String | |
| `age` | Integer | |
| `atoll` | String | |
| `island` | String | |
| `house` | String | |
| `consit` | String | |
| `box_name` | String | |

### D. Table: `authorized_users` (The Whitelist)
* `email` (String, Unique, Index)
* `role` (Enum: ['admin', 'staff', 'viewer'])

---

## 3. Backend Logic & Services (Laravel 13)

### A. Authentication & Whitelist Gatekeeper
* **OAuth:** Use Laravel Socialite with Google.
* **Middleware (`EnsureUserIsWhitelisted`):** After Google auth, check the user's email against the `authorized_users` table. 
    * **If found:** Log them in and assign the corresponding role.
    * **If not found:** Immediately destroy the session and redirect to an "Unauthorized" view with a 403 status.

### B. The Address Seeder (`AddressSeeder.php`)
* Read `addresses.json`.
* Chunk the data to handle large JSON files efficiently.
* Ensure Dhivehi strings are stored using `UTF-8` encoding.
* Wrap the process in a database transaction.

### C. Smart Voter Importer (`VoterImporterService.php`)
* **Supported Formats:** `.csv`, `.xlsx`, `.xls`.
* **Logic Branching:**
    1.  Check for existing `voter_id`.
    2.  **Scenario A (New):** ID not found -> Create record.
    3.  **Scenario B (Skip):** ID found + all data fields (Name, Mobile, Party, House) match exactly -> Do nothing.
    4.  **Scenario C (Conflict):** ID found + one or more fields differ -> Save to a `staged_conflicts` table/cache for manual resolution.
* **Conflict UI:** Provide a Vue 3 component that displays "Current DB Value" vs "Imported Value" side-by-side. The user must manually select which data to persist for each field.

### D. Unified Search Service
* **Performance:** Must execute in <50ms.
* **Query:** Use `UNION ALL` or a search-specific View.
* **SQL Pattern:** `WHERE name % ? OR voter_id % ? OR mobile % ?` (using the `%` similarity operator).
* **Ordering:** Order by `similarity(name, ?)` descending.

---

## 4. Frontend Architecture (Vue 3 + Strict TypeScript)

### A. Global State (Pinia: `usePrivacyStore`)
* `isLocked: boolean` (default: true).
* Persist state in `localStorage`.
* **Permission:** A `viewer` role cannot set `isLocked` to false.

### B. The Masking Utility (`masker.ts`)
Strict TypeScript implementation using Regex:
* `maskName(val: string): string` -> First char + `******`.
* `maskID(val: string): string` -> First 3 chars + `****`.
* `maskPhone(val: string): string` -> First 3 chars + `****`.

### C. UI Component Rules
* **PrivacyLayer:** A reusable wrapper component. If `store.isLocked` is true, it replaces the text with the `masker` output and applies `blur-2xl` to images.
* **Search Component:** A Headless UI `Combobox` (Command Palette).
    * Mobile: Full-screen overlay.
    * Desktop: `Cmd+K` modal.
* **Mapping:** `LeafletMap.vue`.
    * Disable default zoom controls on mobile to prevent accidental scrolls.
    * Selection of a search result triggers `map.flyTo([lat, lng], 18, { animate: true, duration: 1.5 })`.
    * Tooltip labels in Dhivehi must have `direction: rtl` styling.

---

## 5. Automated Testing Suite

### A. Backend (Pest)
1. `it('rejects_non_whitelisted_google_emails')`
2. `it('flags_data_conflicts_during_xlsx_import')`
3. `it('returns_search_results_in_under_50ms')`
4. `it('seeds_addresses_json_without_losing_utf8_dhivehi_characters')`

### B. Frontend (Vitest)
1. `test('masking_utility_produces_correct_output_lengths')`
2. `test('privacy_shield_persists_after_page_reload')`
3. `test('viewer_role_cannot_toggle_privacy_shield')`

---

## 6. Implementation Constraints (Strict)
* **NO** `any` types in TypeScript.
* **NO** protected properties in Models; use **Laravel 13 PHP Attributes**.
* **NO** inline SVG icons; use **Lucide Vue Next**.
* **NO** traditional CSS files; use **Tailwind 4** utility classes exclusively.
* **NO** `console.log`; use high-fidelity logging or debug bars.

---

### 7. Design System & UX Guidelines
**CRITICAL: Referencing Skills**
> Before writing any UI code or layout logic, you **MUST** reference the installed skills: `frontend-design` and `interface-design`. All generated components must adhere to the high-fidelity principles defined therein.

* **Mobile-First Approach:** The primary use case is "on the move." All UI elements must have a minimum tap target of 44px. Use mobile-native patterns like **Bottom Sheets** for conflict resolution and search results.
* **Aesthetic Constraints:**
    * **True Dark Mode:** Use **True Dark Grey** (Background: `#121212`, Surface/Cards: `#181818`, Borders: `#2D2D2D`). 
    * **Forbidden:** Strictly NO blue-grey, slate, or navy-grey tones for dark mode.
    * **Gradients:** Absolutely no generic "AI-style" purple/blue/neon gradients.
    * **Typography:** High-contrast, sharp, and professional.

***

**Instruction to AI Assistant:** Do not deviate from these architectural decisions. Use the provided True Dark Grey palette. Focus on the Importer's conflict resolution UI and the performance of the Trigram search indexes.