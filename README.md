# AMXBans 2026 Premium

**Enterprise-grade ban management system for AMX Mod X servers.**

Dark-first glassmorphism UI · Dual mobile/desktop layouts · PHP 8+ · PDO · CSRF protection

> PHP 8+ Update by [wdominik.qp](https://github.com/wdominikqp-afk)

---

## ✨ Features

| Feature | Description |
|---|---|
| 🎨 **Premium Design** | Dark/light themes, 6 accent color presets, glassmorphism, Inter + JetBrains Mono fonts |
| 📱 **Mobile-First** | Bottom navigation bar, accordion ban cards, native `<dialog>` bottom sheets |
| 🖥️ **Desktop** | Collapsible sidebar (60→260px), sortable data grids, multi-column dashboard |
| 📊 **Dashboard** | Async stat cards, admin leaderboard, ban chart (14 days), skeleton loading |
| 🔒 **Security** | CSRF per session, auto-inject tokens, XSS escape, PDO prepared statements, security headers |
| 🤖 **AI Templates** | Pre-built ban reason & appeal response templates (Polish) |
| ⚡ **Installer** | 4-step glassmorphism wizard with live DB test, password strength meter, install.lock |

## 📋 Requirements

| Component | Minimum |
|---|---|
| PHP | **≥ 8.1** |
| MySQL / MariaDB | ≥ 5.7 / ≥ 10.3 |
| PHP Extensions | `pdo_mysql` (required), `gd` (captcha), `bcmath` or `gmp` (SteamID) |
| Web Server | Apache ≥ 2.4 or Nginx |

## 🚀 Installation

1. Upload all files to your web server
2. Navigate to `https://your-domain.com/install/`
3. Follow the 4-step wizard:
   - **Server Check** — verifies PHP version and extensions
   - **Database** — enter credentials, test connection
   - **Head Admin** — create admin account with password strength validation
   - **Done** — delete the `/install/` folder for security
4. Log in at `https://your-domain.com/login.php`

## 🎨 Theming

### Accent Colors
Set the accent color in the database (`_webconfig`) or via the admin panel:

| Preset | Color | Hex |
|---|---|---|
| Violet | 🟣 | `#8B5CF6` |
| Crimson | 🔴 | `#EF4444` |
| Blue (default) | 🔵 | `#3B82F6` |
| Emerald | 🟢 | `#10B981` |
| Amber | 🟡 | `#F59E0B` |
| Rose | 🩷 | `#F43F5E` |

### Dark / Light Mode
Users toggle with the moon/sun button in the sidebar (desktop) or bottom nav (mobile). Persisted in `localStorage`.

## 📁 Project Structure

```
amxbans/
├── api/
│   ├── dashboard/stats.php      # Dashboard JSON API
│   └── ai/suggest.php           # AI text templates API
├── include/
│   ├── config.inc.php           # CSRF + security headers
│   ├── sql.inc.php              # PDO database layer
│   └── access.inc.php           # Authentication
├── install/
│   ├── index.php                # Premium wizard installer
│   └── api/                     # Installer API endpoints
├── templates/
│   ├── default/                 # Legacy template (fallback)
│   └── premium/                 # 2026 Premium template
│       ├── css/
│       │   ├── design-system.css
│       │   ├── layouts.css
│       │   └── components.css
│       ├── js/
│       │   ├── theme.js
│       │   ├── security.js
│       │   └── components.js
│       ├── main_header.tpl
│       ├── main_footer.tpl
│       ├── ban_list.tpl
│       ├── dashboard.tpl
│       ├── login.tpl
│       ├── search.tpl
│       └── view.tpl
├── CHANGELOG.md
├── LICENSE                      # MIT
└── README.md
```

## 🔒 Security

- **CSRF**: Token per session, auto-injected via patched `fetch()` in JS
- **XSS**: Smarty `escape:'htmlall'` + JS `escapeHTML()` for DOM insertions
- **SQL Injection**: PDO with parameter binding everywhere
- **Headers**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`
- **Install protection**: `install.lock` blocks re-installation
- **Passwords**: `password_hash(PASSWORD_DEFAULT)` + `password_needs_rehash()`

## 📜 License

[MIT License](LICENSE) — see file for details.

## 🤝 Credits

- **Original AMXBans** — SeToY & |PJ|ShOrTy ([Larte Team / GM Community](http://gm-community.net))
- **PHP 7 Port** — [GM Community](https://github.com/amxbans)
- **PHP 8+ & 2026 Premium** — [wdominik.qp](https://github.com/wdominikqp-afk)