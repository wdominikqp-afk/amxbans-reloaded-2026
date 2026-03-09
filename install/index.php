<?php
/**
 * AMXBans 2026 Premium — Installer
 * Step-by-Step Wizard with Glassmorphism UI
 * 
 * Security: install.lock blocks re-installation.
 * Data: kept in JS RAM only, never localStorage.
 */
declare(strict_types=1);

// Block if already installed
if (file_exists(__DIR__ . '/install.lock')) {
    http_response_code(403);
    die('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Zablokowano</title>
    <style>body{background:#0F172A;color:#F1F5F9;font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;text-align:center;}
    .box{background:rgba(30,41,59,0.75);backdrop-filter:blur(20px);border:1px solid rgba(148,163,184,0.15);border-radius:24px;padding:60px;max-width:500px;}
    h1{color:#EF4444;margin-bottom:16px;} a{color:#3B82F6;}</style></head>
    <body><div class="box"><h1>⛔ Instalator Zablokowany</h1>
    <p>AMXBans 2026 Premium jest już zainstalowany.<br>Usuń plik <code>install.lock</code> aby ponownie uruchomić instalator.</p>
    <br><a href="../index.php">← Wróć do panelu</a></div></body></html>');
}

// Detect server requirements
$phpVersion = phpversion();
$phpOk = version_compare($phpVersion, '8.1.0', '>=');
$pdoOk = extension_loaded('pdo_mysql');
$gdOk = extension_loaded('gd');
$bcmathOk = extension_loaded('bcmath') || extension_loaded('gmp');
$writableConfig = is_writable(__DIR__ . '/../include/');
$writableInstall = is_writable(__DIR__);

$allRequirementsMet = $phpOk && $pdoOk && $writableConfig;
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Instalator — AMXBans 2026 Premium</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --bg-base: #0F172A;
            --bg-surface: #1E293B;
            --accent: #3B82F6;
            --accent-hover: #2563EB;
            --accent-glow: rgba(59, 130, 246, 0.35);
            --glass-bg: rgba(30, 41, 59, 0.75);
            --glass-border: rgba(148, 163, 184, 0.15);
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --danger: #EF4444;
            --danger-bg: rgba(239, 68, 68, 0.1);
            --success: #10B981;
            --success-bg: rgba(16, 185, 129, 0.1);
            --warning: #F59E0B;
            --radius: 16px;
            --radius-sm: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-base);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated gradient background */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.08) 0%, transparent 60%);
            animation: bgPulse 8s ease-in-out infinite alternate;
            pointer-events: none;
            z-index: 0;
        }

        body::after {
            content: '';
            position: fixed;
            bottom: -30%;
            left: -30%;
            width: 80%;
            height: 80%;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.06) 0%, transparent 60%);
            animation: bgPulse 12s ease-in-out infinite alternate-reverse;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes bgPulse {
            0% {
                transform: translate(0, 0) scale(1);
            }

            100% {
                transform: translate(30px, -20px) scale(1.1);
            }
        }

        /* Glass card */
        .installer {
            background: var(--glass-bg);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            width: 100%;
            max-width: 640px;
            padding: 40px;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(148, 163, 184, 0.05);
            position: relative;
            z-index: 1;
        }

        @media (max-width: 600px) {
            .installer {
                padding: 24px 20px;
                border-radius: 20px;
            }
        }

        /* Logo */
        .logo {
            text-align: center;
            margin-bottom: 32px;
        }

        .logo h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.5px;
        }

        .logo h1 span {
            color: var(--accent);
        }

        .logo p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        /* Stepper */
        .stepper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 36px;
            position: relative;
        }

        .stepper-line {
            position: absolute;
            top: 50%;
            left: 24px;
            right: 24px;
            height: 2px;
            background: var(--glass-border);
            transform: translateY(-50%);
            z-index: 0;
        }

        .stepper-progress {
            position: absolute;
            top: 50%;
            left: 24px;
            height: 2px;
            background: var(--accent);
            transform: translateY(-50%);
            z-index: 1;
            transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            width: 0%;
        }

        .step-dot {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--bg-base);
            border: 2px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-muted);
            z-index: 2;
            position: relative;
            transition: var(--transition);
        }

        .step-dot.active {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(59, 130, 246, 0.1);
            box-shadow: 0 0 20px var(--accent-glow);
        }

        .step-dot.completed {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        .step-dot.completed svg {
            display: block;
        }

        .step-dot svg {
            display: none;
            width: 16px;
            height: 16px;
        }

        /* Steps */
        .step {
            display: none;
            animation: fadeSlide 0.4s ease forwards;
        }

        .step.active {
            display: block;
        }

        @keyframes fadeSlide {
            from {
                opacity: 0;
                transform: translateY(12px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .step h2 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 6px;
            letter-spacing: -0.3px;
        }

        .step .subtitle {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 28px;
            line-height: 1.5;
        }

        /* Requirement rows */
        .req-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 16px;
            background: rgba(15, 23, 42, 0.5);
            border-radius: var(--radius-sm);
            margin-bottom: 8px;
            font-size: 14px;
            border: 1px solid transparent;
            transition: var(--transition);
        }

        .req-row .label {
            color: var(--text-secondary);
        }

        .req-ok {
            color: var(--success);
            font-weight: 600;
        }

        .req-fail {
            color: var(--danger);
            font-weight: 600;
        }

        .req-row.has-error {
            border-color: rgba(239, 68, 68, 0.3);
        }

        /* Form */
        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 6px;
        }

        .form-row {
            display: flex;
            gap: 12px;
        }

        @media (max-width: 480px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }

        .input-wrap {
            position: relative;
            flex: 1;
        }

        .form-control {
            width: 100%;
            padding: 13px 16px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 15px;
            transition: var(--transition);
            -webkit-appearance: none;
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }

        .form-control.mono {
            font-family: 'JetBrains Mono', monospace;
            font-size: 14px;
        }

        .form-control.is-invalid {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px var(--danger-bg);
        }

        .form-control.is-valid {
            border-color: var(--success);
        }

        .input-error {
            font-size: 12px;
            color: var(--danger);
            margin-top: 4px;
            display: none;
        }

        .input-error.visible {
            display: block;
        }

        /* Password eye toggle */
        .eye-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 4px;
            transition: var(--transition);
        }

        .eye-toggle:hover {
            color: var(--text-primary);
        }

        /* Password strength bar */
        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: var(--glass-border);
            margin-top: 8px;
            overflow: hidden;
        }

        .strength-bar-fill {
            height: 100%;
            border-radius: 2px;
            transition: width 0.3s ease, background 0.3s ease;
            width: 0%;
        }

        .strength-text {
            font-size: 11px;
            text-align: right;
            margin-top: 4px;
        }

        /* Buttons */
        .btn-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 28px;
        }

        .btn {
            padding: 14px 28px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 15px;
            font-family: inherit;
            cursor: pointer;
            border: none;
            transition: var(--transition);
            flex: 1;
            text-align: center;
        }

        .btn:active {
            transform: scale(0.97);
        }

        .btn-primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 4px 14px var(--accent-glow);
        }

        .btn-primary:hover:not(:disabled) {
            background: var(--accent-hover);
        }

        .btn-primary:disabled {
            background: var(--glass-border);
            color: var(--text-muted);
            cursor: not-allowed;
            box-shadow: none;
        }

        .btn-ghost {
            background: transparent;
            border: 1px solid var(--glass-border);
            color: var(--text-primary);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        .btn-test {
            width: 100%;
            padding: 13px;
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            color: var(--accent);
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 4px;
        }

        .btn-test:hover {
            background: rgba(59, 130, 246, 0.15);
        }

        .btn-test:disabled {
            opacity: 0.5;
            cursor: wait;
        }

        /* Status box */
        .status {
            padding: 14px 16px;
            border-radius: var(--radius-sm);
            margin-top: 14px;
            font-size: 13px;
            line-height: 1.5;
            display: none;
        }

        .status.ok {
            display: block;
            background: var(--success-bg);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--success);
        }

        .status.err {
            display: block;
            background: var(--danger-bg);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--danger);
        }

        /* Spinner */
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid var(--accent);
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            vertical-align: middle;
            margin-right: 8px;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Success step */
        .success-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: var(--success-bg);
            border: 2px solid rgba(16, 185, 129, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: scaleIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Shake animation for invalid inputs */
        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            20% {
                transform: translateX(-6px);
            }

            40% {
                transform: translateX(6px);
            }

            60% {
                transform: translateX(-4px);
            }

            80% {
                transform: translateX(4px);
            }
        }

        .shake {
            animation: shake 0.4s ease;
        }
    </style>
</head>

<body>

    <div class="installer">
        <!-- Logo -->
        <div class="logo">
            <h1>AMX<span>Bans</span> 2026 Premium</h1>
            <p>Kreator instalacji • PHP 8+ Update by wdominik.qp</p>
        </div>

        <!-- Stepper -->
        <div class="stepper">
            <div class="stepper-line"></div>
            <div class="stepper-progress" id="stepperProgress"></div>
            <div class="step-dot active" id="dot-1">
                <span class="num">1</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
            <div class="step-dot" id="dot-2">
                <span class="num">2</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
            <div class="step-dot" id="dot-3">
                <span class="num">3</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
            <div class="step-dot" id="dot-4">
                <span class="num">4</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
        </div>

        <!-- ═══ STEP 1: Server Requirements ═══ -->
        <div class="step active" id="step-1">
            <h2>Wymagania Serwera</h2>
            <p class="subtitle">Weryfikacja kompatybilności z PHP 8+</p>

            <div class="req-row <?= $phpOk ? '' : 'has-error' ?>">
                <span class="label">Wersja PHP (min. 8.1)</span>
                <span class="<?= $phpOk ? 'req-ok' : 'req-fail' ?>">
                    <?= $phpOk ? "✓ {$phpVersion}" : "✗ {$phpVersion}" ?>
                </span>
            </div>
            <div class="req-row <?= $pdoOk ? '' : 'has-error' ?>">
                <span class="label">Rozszerzenie PDO MySQL</span>
                <span class="<?= $pdoOk ? 'req-ok' : 'req-fail' ?>"><?= $pdoOk ? '✓ Aktywne' : '✗ Brak' ?></span>
            </div>
            <div class="req-row">
                <span class="label">Rozszerzenie GD (Captcha)</span>
                <span
                    class="<?= $gdOk ? 'req-ok' : 'req-fail' ?>"><?= $gdOk ? '✓ Aktywne' : '✗ Brak (opcjonalne)' ?></span>
            </div>
            <div class="req-row">
                <span class="label">BCMath / GMP (SteamID)</span>
                <span
                    class="<?= $bcmathOk ? 'req-ok' : 'req-fail' ?>"><?= $bcmathOk ? '✓ Aktywne' : '✗ Brak (opcjonalne)' ?></span>
            </div>
            <div class="req-row <?= $writableConfig ? '' : 'has-error' ?>">
                <span class="label">Prawa zapisu (include/)</span>
                <span
                    class="<?= $writableConfig ? 'req-ok' : 'req-fail' ?>"><?= $writableConfig ? '✓ Zapisywalne' : '✗ Brak uprawnień' ?></span>
            </div>

            <div class="btn-row">
                <button class="btn btn-primary" <?= $allRequirementsMet ? '' : 'disabled' ?> onclick="goTo(2)">
                    <?= $allRequirementsMet ? 'Dalej →' : 'Wymagania niespełnione' ?>
                </button>
            </div>
        </div>

        <!-- ═══ STEP 2: Database ═══ -->
        <div class="step" id="step-2">
            <h2>Baza Danych</h2>
            <p class="subtitle">Wprowadź dane dostępowe do serwera MySQL.</p>

            <div class="form-group">
                <label>Host serwera</label>
                <input type="text" class="form-control mono" id="db_host" value="localhost" autocomplete="off">
            </div>

            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label>Nazwa bazy danych</label>
                    <input type="text" class="form-control mono" id="db_name" placeholder="amxbans" autocomplete="off">
                </div>
                <div class="form-group" style="flex:1">
                    <label>Prefix tabel</label>
                    <input type="text" class="form-control mono" id="db_prefix" value="amx" autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Użytkownik</label>
                    <input type="text" class="form-control mono" id="db_user" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Hasło</label>
                    <input type="password" class="form-control mono" id="db_pass" autocomplete="new-password">
                </div>
            </div>

            <button class="btn-test" id="testBtn" onclick="testConnection()">
                🔌 Testuj połączenie
            </button>
            <div class="status" id="dbStatus"></div>

            <div class="btn-row">
                <button class="btn btn-ghost" onclick="goTo(1)">← Wstecz</button>
                <button class="btn btn-primary" id="btnNext2" disabled onclick="goTo(3)">Dalej →</button>
            </div>
        </div>

        <!-- ═══ STEP 3: Head Admin ═══ -->
        <div class="step" id="step-3">
            <h2>Konto Head Admina</h2>
            <p class="subtitle">Utwórz główne konto zarządzające systemem.</p>

            <div class="form-group">
                <label>Login (min. 3 znaki)</label>
                <input type="text" class="form-control" id="admin_login" placeholder="np. admin" autocomplete="off"
                    oninput="validateStep3()">
                <div class="input-error" id="err-login">Login musi mieć minimum 3 znaki.</div>
            </div>

            <div class="form-group">
                <label>Hasło (min. 8 znaków)</label>
                <div class="input-wrap">
                    <input type="password" class="form-control" id="admin_pass" autocomplete="new-password"
                        oninput="validateStep3()">
                    <button type="button" class="eye-toggle" onclick="toggleEye(this, 'admin_pass')"
                        aria-label="Pokaż hasło">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </button>
                </div>
                <div class="strength-bar">
                    <div class="strength-bar-fill" id="strengthFill"></div>
                </div>
                <div class="strength-text" id="strengthText" style="color:var(--text-muted)"></div>
                <div class="input-error" id="err-pass">Hasło musi mieć minimum 8 znaków.</div>
            </div>

            <div class="form-group">
                <label>SteamID (wymagane)</label>
                <input type="text" class="form-control mono" id="admin_steam" placeholder="STEAM_0:1:12345678"
                    autocomplete="off" oninput="validateStep3()">
                <div class="input-error" id="err-steam">Format: STEAM_X:Y:ZZZZZZZZ</div>
            </div>

            <div class="form-group">
                <label>E-mail (opcjonalnie)</label>
                <input type="email" class="form-control" id="admin_email" placeholder="admin@example.com"
                    autocomplete="off" oninput="validateStep3()">
                <div class="input-error" id="err-email">Nieprawidłowy format e-mail.</div>
            </div>

            <div class="btn-row">
                <button class="btn btn-ghost" onclick="goTo(2)">← Wstecz</button>
                <button class="btn btn-primary" id="btnInstall" disabled onclick="runInstall()">🚀 Zainstaluj
                    System</button>
            </div>
        </div>

        <!-- ═══ STEP 4: Done ═══ -->
        <div class="step" id="step-4">
            <div style="text-align:center; padding: 16px 0;">
                <div class="success-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="var(--success)"
                        stroke-width="2.5">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                    </svg>
                </div>
                <h2>Instalacja Zakończona!</h2>
                <p class="subtitle" style="margin-bottom:8px">
                    AMXBans 2026 Premium został pomyślnie zainstalowany.
                </p>
                <p style="color:var(--danger); font-weight:600; font-size:13px; margin-bottom:28px">
                    ⚠ Ze względów bezpieczeństwa — usuń folder <code>/install/</code> z serwera.
                </p>
                <button class="btn btn-primary" style="width:100%" onclick="location.href='../index.php'">
                    Przejdź do panelu →
                </button>
            </div>
        </div>
    </div>

    <script>
        'use strict';

        // ─── State: kept in RAM only, never localStorage ───
        const state = { dbOk: false };

        // ─── Navigation ───
        function goTo(step) {
            document.querySelectorAll('.step').forEach(el => el.classList.remove('active'));
            document.getElementById('step-' + step).classList.add('active');

            const progress = [0, 0, 33, 66, 100];
            document.getElementById('stepperProgress').style.width = progress[step] + '%';

            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('dot-' + i);
                dot.className = 'step-dot';
                if (i < step) dot.classList.add('completed');
                else if (i === step) dot.classList.add('active');
            }
        }

        // ─── DB Test ───
        async function testConnection() {
            const btn = document.getElementById('testBtn');
            const status = document.getElementById('dbStatus');
            const btnNext = document.getElementById('btnNext2');

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span>Sprawdzanie...';
            status.className = 'status';
            status.style.display = 'none';

            const payload = {
                db_host: document.getElementById('db_host').value.trim(),
                db_name: document.getElementById('db_name').value.trim(),
                db_user: document.getElementById('db_user').value.trim(),
                db_pass: document.getElementById('db_pass').value,
            };

            try {
                const res = await fetch('api/test_connection.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (data.success) {
                    status.className = 'status ok';
                    status.textContent = '✓ ' + data.message;
                    if (data.details) {
                        status.textContent += ` (MySQL ${data.details.server_version})`;
                    }
                    btnNext.disabled = false;
                    state.dbOk = true;
                } else {
                    status.className = 'status err';
                    status.textContent = '✗ ' + data.message;
                    btnNext.disabled = true;
                    state.dbOk = false;
                }
            } catch (e) {
                status.className = 'status err';
                status.textContent = '✗ Błąd sieci — sprawdź adres serwera.';
                btnNext.disabled = true;
                state.dbOk = false;
            }

            btn.disabled = false;
            btn.innerHTML = '🔌 Testuj połączenie';
        }

        // ─── Step 3 Live Validation ───
        function validateStep3() {
            const login = document.getElementById('admin_login');
            const pass = document.getElementById('admin_pass');
            const steam = document.getElementById('admin_steam');
            const email = document.getElementById('admin_email');
            const btn = document.getElementById('btnInstall');

            let valid = true;

            // Login
            if (login.value.length > 0 && login.value.length < 3) {
                login.classList.add('is-invalid');
                document.getElementById('err-login').classList.add('visible');
                valid = false;
            } else {
                login.classList.remove('is-invalid');
                document.getElementById('err-login').classList.remove('visible');
                if (login.value.length >= 3) login.classList.add('is-valid');
                else { valid = false; login.classList.remove('is-valid'); }
            }

            // Password + strength
            const passVal = pass.value;
            updateStrength(passVal);
            if (passVal.length > 0 && passVal.length < 8) {
                pass.classList.add('is-invalid');
                document.getElementById('err-pass').classList.add('visible');
                valid = false;
            } else {
                pass.classList.remove('is-invalid');
                document.getElementById('err-pass').classList.remove('visible');
                if (passVal.length >= 8) pass.classList.add('is-valid');
                else { valid = false; pass.classList.remove('is-valid'); }
            }

            // SteamID
            const steamRe = /^STEAM_[0-5]:[01]:\d{1,10}$/;
            if (steam.value.length > 0 && !steamRe.test(steam.value)) {
                steam.classList.add('is-invalid');
                document.getElementById('err-steam').classList.add('visible');
                valid = false;
            } else {
                steam.classList.remove('is-invalid');
                document.getElementById('err-steam').classList.remove('visible');
                if (steamRe.test(steam.value)) steam.classList.add('is-valid');
                else { valid = false; steam.classList.remove('is-valid'); }
            }

            // Email (optional)
            if (email.value.length > 0) {
                const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRe.test(email.value)) {
                    email.classList.add('is-invalid');
                    document.getElementById('err-email').classList.add('visible');
                    valid = false;
                } else {
                    email.classList.remove('is-invalid');
                    document.getElementById('err-email').classList.remove('visible');
                    email.classList.add('is-valid');
                }
            } else {
                email.classList.remove('is-invalid', 'is-valid');
                document.getElementById('err-email').classList.remove('visible');
            }

            btn.disabled = !valid;
        }

        function updateStrength(pass) {
            const fill = document.getElementById('strengthFill');
            const text = document.getElementById('strengthText');
            let score = 0;
            if (pass.length >= 8) score++;
            if (pass.length >= 12) score++;
            if (/[A-Z]/.test(pass)) score++;
            if (/[0-9]/.test(pass)) score++;
            if (/[^A-Za-z0-9]/.test(pass)) score++;

            const levels = [
                { w: '0%', c: 'var(--glass-border)', t: '', tc: 'var(--text-muted)' },
                { w: '20%', c: 'var(--danger)', t: 'Bardzo słabe', tc: 'var(--danger)' },
                { w: '40%', c: '#F97316', t: 'Słabe', tc: '#F97316' },
                { w: '60%', c: 'var(--warning)', t: 'Średnie', tc: 'var(--warning)' },
                { w: '80%', c: '#84CC16', t: 'Silne', tc: '#84CC16' },
                { w: '100%', c: 'var(--success)', t: 'Bardzo silne', tc: 'var(--success)' },
            ];
            const l = levels[score];
            fill.style.width = l.w;
            fill.style.background = l.c;
            text.textContent = l.t;
            text.style.color = l.tc;
        }

        // ─── Password Eye ───
        function toggleEye(btn, inputId) {
            const input = document.getElementById(inputId);
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.style.color = isPassword ? 'var(--accent)' : 'var(--text-muted)';
        }

        // ─── Install ───
        async function runInstall() {
            const btn = document.getElementById('btnInstall');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span>Instalowanie...';

            const payload = {
                db_host: document.getElementById('db_host').value.trim(),
                db_name: document.getElementById('db_name').value.trim(),
                db_user: document.getElementById('db_user').value.trim(),
                db_pass: document.getElementById('db_pass').value,
                db_prefix: document.getElementById('db_prefix').value.trim(),
                admin_login: document.getElementById('admin_login').value.trim(),
                admin_pass: document.getElementById('admin_pass').value,
                admin_steam: document.getElementById('admin_steam').value.trim(),
                admin_email: document.getElementById('admin_email').value.trim(),
            };

            try {
                const res = await fetch('api/run_install.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (data.success) {
                    goTo(4);
                } else {
                    btn.innerHTML = '🚀 Zainstaluj System';
                    btn.disabled = false;
                    btn.classList.add('shake');
                    setTimeout(() => btn.classList.remove('shake'), 400);
                    alert('Błąd instalacji: ' + data.message);
                }
            } catch (e) {
                btn.innerHTML = '🚀 Zainstaluj System';
                btn.disabled = false;
                alert('Błąd sieci — sprawdź połączenie z serwerem.');
            }
        }
    </script>
</body>

</html>