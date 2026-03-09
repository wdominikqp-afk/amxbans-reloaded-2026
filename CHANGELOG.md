# Changelog — AMXBans 2026 Premium

## [2.0.0] — 2026-03-09 · Premium Redesign

Complete frontend rebuild into an enterprise-grade, dual-layout system.

### ✨ New — Premium Template (`templates/premium/`)

#### Design System
- Dark-first theme with light mode toggle (`design-system.css`)
- 6 accent color presets: violet, crimson, blue, emerald, amber, rose
- CSS custom properties for every token (colors, spacing, radius, shadows, typography)
- Google Fonts: Inter (UI) + JetBrains Mono (SteamIDs, IPs)
- Custom scrollbar, selection, and link styles

#### Layout & Navigation
- **Mobile (< 768px):** Fixed bottom navigation bar with 5 icons (Bany, Serwery, Admini, Szukaj, Motyw)
- **Desktop (≥ 768px):** Collapsible sidebar (60px → 260px on hover) with SVG icons
- Sticky topbar with glassmorphism backdrop blur
- Info strip bar for system messages
- Responsive CSS Grid dashboard layout

#### Components
- Ban list: mobile accordion cards + desktop sortable data grid
- Native `<dialog>` bottom sheets (a11y focus trap, backdrop) — no custom swipe hacks
- Skeleton loading with shimmer animation
- Toast notification system
- Live form validator (SteamID regex, IP format, email, min-length) with shake animation
- Badge system (danger, success, warning, info, accent, muted)
- Stat cards with trend indicators
- Search bar component
- AI wand button for text templates
- Pagination component
- Empty state component

#### Templates
- `main_header.tpl` — CSRF meta tag, sidebar, bottom nav, topbar, theme toggle, language switcher
- `main_footer.tpl` — credits, toast container, script loading
- `ban_list.tpl` — dual mobile/desktop layout with XSS escaping
- `dashboard.tpl` — async stats with skeleton → cards, leaderboard, bar chart
- `login.tpl` — glassmorphism card, password eye toggle, captcha support
- `search.tpl` — search form with dual results view
- `view.tpl` — server grid with stat cards

#### JavaScript
- `theme.js` — dark/light toggle + multicolor accent (localStorage persistence, OS preference detection)
- `security.js` — global `fetch()` wrapper with auto CSRF token injection, XSS escape utility
- `components.js` — data grid sorting (numeric, date, string), skeleton loader, toast system, form validator, `<dialog>` sheet controller

### 🔒 Security

- CSRF token generation per session (`bin2hex(random_bytes(32))`) in `config.inc.php`
- Auto-injection of `X-CSRF-Token` header on all mutating requests via patched `fetch()`
- Security headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `X-XSS-Protection`
- Smarty `escape:'htmlall'` on all user-generated output in templates
- Dedicated API endpoint files — no God Object pattern
  - `api/dashboard/stats.php` — JSON stats (CSRF-protected)
  - `api/ai/suggest.php` — AI text templates (admin-only, CSRF-protected)

### 🚀 Installer

- `install/index.php` — 4-step glassmorphism wizard (PHP + HTML SPA)
  - Step 1: Server requirements (PHP version, PDO, GD, bcmath, write permissions)
  - Step 2: Database connection with async test (spinner, safe error messages)
  - Step 3: Head Admin creation (live password strength meter, SteamID regex, eye toggle)
  - Step 4: Completion with security warning
- `install/api/test_connection.php` — PDO connection test with human-friendly error mapping
- `install/api/run_install.php` — Full installation with DB transaction, config file generation, `install.lock` creation
- Data kept in JS RAM only — never `localStorage`/`sessionStorage`
- `install.lock` blocks re-installation (HTTP 403)

---

## [1.1.0] — 2026-03-09 · PHP 8+ Migration

Full upgrade from PHP 7 to PHP 8.1+ with security hardening.

### 🔧 Core Changes

- **Database layer (`sql.inc.php`):** Converted last `mysqli` function (`sql_get_search_amxadmins`) to PDO with prepared statements. Fixed `escape_array` pass-by-reference. Fixed `htmlsafe_recursive` on strings. Fixed `sql_get_ban_details` return type.
- **Authentication (`login.php`):** Replaced deprecated `FILTER_SANITIZE_STRING`. Added `password_needs_rehash()`. Added `SameSite=Lax` cookie attribute.
- **Access control (`access.inc.php`):** Fixed critical bug where cookie login queried wrong table. Fixed `rowCount()` arguments. Secured with prepared statements.
- **Logout (`logout.php`):** Preserved language preference before `session_unset()`. Used `getPDO()` singleton.
- **Search (`search.php`):** Fixed object→array access after `FETCH_ASSOC`. Changed `query()` to `prepare()`. Fixed `sizeof` → `count`.
- **View (`view.php`):** Fixed undefined `$pdo` and `$error` variables. Modernized ternary operators.
- **MOTD (`motd.php`):** Fixed loose→strict comparisons. Added `session_start()` check.
- **Setup (`setup.php`):** Removed deprecated PHP ini checks. Fixed `clearCompiledTemplate()`. Replaced `mysqli_get_client_info()`.
- **Captcha (`captcha.php`):** Fixed `mt_rand()` string arguments. Fixed `imagePNG()` output.
- **Admin (`admin_so_in.php`):** Removed deprecated ini checks. Fixed function argument types.
- **Steam (`steam.inc.php`):** Replaced `@` error suppression with `isset()` and `??`.

### 📝 Footer

- Updated footer: "PHP 8+ Update by wdominik.qp (https://github.com/wdominikqp-afk)"