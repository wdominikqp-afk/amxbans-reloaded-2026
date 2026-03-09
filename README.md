<div align="center">
  <img src="https://raw.githubusercontent.com/wdominikqp-afk/amxbans-php7-main/main/images/banner/amxbans.png" alt="AMXBans Logo" />
  <h1>AMXBans 2026 Premium <span style="color:#e74c3c;">RED</span></h1>

  <p>
    <strong>The ultimate, modern ban management system for AMX Mod X servers.</strong>
  </p>
  <p>
    Powered by PHP 8+ • Fully Responsive • Dark Theme • Glassmorphism UI
  </p>

  <p>
    <a href="#features">Features</a> •
    <a href="#requirements">Requirements</a> •
    <a href="#installation">Installation</a> •
    <a href="#credits">Credits</a>
  </p>
</div>

---

## 🚀 Welcome to the Future of Server Management

**AMXBans 2026 Premium RED** is a complete, top-to-bottom rewrite of the classic AMXBans frontend. We've thrown out the legacy Web 2.0 interface and rebuilt it with a modern, high-contrast, dark-first "RED" aesthetic. It's not just a reskin — under the hood, this system has been overhauled to provide flawless PHP 8+ compatibility, hardened security, and an exceptionally smooth user experience.

If you run an AMX Mod X server network, this is the command center you deserve.

---

## ✨ Key Features

### 🎨 Visual Excellence
* **Premium RED Design**: A beautifully crafted dark theme (`#111`) with powerful red (`#e74c3c`) accents, designed to look professional and imposing.
* **Modern UI Patterns**: Glassmorphism effects, custom scrollbars, subtle hover animations, and crisp, modern typography.
* **Responsive Control**: True mobile-first design. Manage bans and server settings effortlessly from your phone or desktop.
* **Wide Data Grids**: Server lists and ban details take full advantage of wider screens to display critical data clearly without feeling cramped.

### 🛡️ Hardened Security
* **CSRF Protection**: Native per-session token generation injected into all forms.
* **XSS Defenses**: Strict output escaping across all Smarty templates and dynamic JavaScript injections.
* **Safe Database Access**: Built entirely on PDO prepared statements. Say goodbye to SQL injection vulnerabilities.
* **Install Lock**: The system automatically locks the wizard post-installation to prevent unauthorized takeovers.

### ⚙️ Engine Upgrades
* **PHP 8.x Ready**: All legacy `mysql_*` functions, undefined variables, deprecated string manipulations, and strict type errors have been completely eradicated.
* **Dynamic Installer**: A sleek, dark-mode 4-step glassmorphism installation wizard that tests connectivity and sets up the `red2026` theme automatically.
* **Zero Clutter**: Older, broken themes have been purged from the repository. The engine is streamlined to run the single, optimized `red2026` interface.

---

## 📋 System Requirements

To run AMXBans 2026 Premium RED, your web host needs the following:

| Component | Minimum Version | Note |
| :--- | :--- | :--- |
| **PHP** | `8.1` or higher | Fully compatible with PHP 8.2 & 8.3 |
| **Database** | MySQL `5.7+` or MariaDB `10.3+` | |
| **PHP Extensions** | `pdo_mysql`, `gd`, `bcmath` or `gmp` | Required for database, captchas, and SteamID math |
| **Web Server** | Apache `2.4+` or Nginx | |

---

## 🛠️ Installation Guide

1. **Upload**: Extract and upload the repository contents to your public web directory (e.g., `public_html/bans`).
2. **Setup**: Navigate your browser to `https://your-domain.com/bans/install/`.
3. **Wizard**: Follow the beautifully redesigned 4-step installation wizard:
   * Verify your server configuration and PHP extensions.
   * Enter your MySQL database credentials (the system will test the connection live).
   * Create your **Head Admin** account (with built-in password validation).
4. **Cleanup**: For security, delete the `/install/` folder from your web server immediately after finishing.
5. **Login**: Go to your AMXBans portal and log in! The `red2026` theme is already applied by default.

---

## 🏆 Credits & Acknowledgements

This modernized version is the culmination of community effort. 

* **PHP 8+ Core Engine Upgrades**: [Kashmir.](https://github.com/wdominikqp-afk)
* **Frontend Design & Aesthetics**: Kashmir
* **Legacy System Foundation**: The original AMXBans Team (SeToY, PJ, GmStaff, Larte Team)

<br/>
<div align="center">
  <i>"Control your servers with absolute power."</i>
</div>
