<?php
/**
 * AMXBans 2026 Premium — AI Text Suggest API
 * Returns predefined professional ban reason or appeal response templates.
 * Admin-only, CSRF-protected.
 */
declare(strict_types=1);

require_once('include/config.inc.php');
require_once('include/access.inc.php');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Must be logged in as admin
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== 'true') {
    http_response_code(401);
    echo json_encode(['error' => 'Wymagane logowanie.']);
    exit;
}

// CSRF check
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Nieprawidłowy token CSRF.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$type = trim((string) ($input['type'] ?? 'ban_reason'));

// Predefined professional templates
$templates = [
    'ban_reason' => [
        [
            'title' => 'Aimbot / Aim Assist',
            'text' => 'Wykryto użycie oprogramowania wspomagającego celowanie (aimbot/aim assist). Dowody zebrane przez anty-cheatowe systemy potwierdzają naruszenie regulaminu.',
        ],
        [
            'title' => 'Wallhack / ESP',
            'text' => 'Gracz wykorzystywał wallhack/ESP, co zostało potwierdzone analizą demo i zachowań w grze. Widoczna wiedza o pozycji przeciwników za przeszkodami.',
        ],
        [
            'title' => 'Speedhack',
            'text' => 'Wykryto manipulację prędkością ruchu (speedhack). Logi serwera potwierdzają niestandardowe wartości prędkości gracza.',
        ],
        [
            'title' => 'Toksyczne zachowanie',
            'text' => 'Wielokrotne naruszenie zasad kultury komunikacji (obraźliwy język, nękanie). Ostrzeżenia zostały zignorowane.',
        ],
        [
            'title' => 'Team Killing / Griefing',
            'text' => 'Celowe zabijanie członków własnej drużyny (team killing) oraz destrukcyjne zachowanie (griefing) uniemożliwiające normalną rozgrywkę.',
        ],
        [
            'title' => 'Flood / Spam',
            'text' => 'Masowe wysyłanie powtarzających się wiadomości (flood/spam) na czacie, zakłócające komunikację na serwerze.',
        ],
        [
            'title' => 'Reklama',
            'text' => 'Reklama serwerów, stron internetowych lub innych usług bez zgody administracji. Naruszenie regulaminu dotyczące promocji zewnętrznej.',
        ],
        [
            'title' => 'Bunny Hop Script',
            'text' => 'Użycie skryptów automatyzujących bunny hop. Systemy anty-cheatowe wykryły niestandardowe wzorce skoków.',
        ],
    ],
    'appeal_response' => [
        [
            'title' => 'Odrzucenie — dowody jednoznaczne',
            'text' => 'Po ponownej analizie materiału dowodowego (demo, logi) stwierdzamy, że ban został nałożony zgodnie z regulaminem. Odwołanie zostaje odrzucone. Decyzja jest ostateczna.',
        ],
        [
            'title' => 'Odrzucenie — brak nowych dowodów',
            'text' => 'Odwołanie nie zawiera nowych informacji ani dowodów, które mogłyby wpłynąć na zmianę decyzji. Ban pozostaje aktywny.',
        ],
        [
            'title' => 'Akceptacja — skrócenie bana',
            'text' => 'Po rozpatrzeniu odwołania i uwzględnieniu okoliczności, podjęto decyzję o skróceniu czasu bana. Prosimy o zapoznanie się ze zaktualizowanym regulaminem serwera.',
        ],
        [
            'title' => 'Akceptacja — zdjęcie bana',
            'text' => 'Odwołanie zostało rozpatrzone pozytywnie. Ban został zdjęty. Prosimy o przestrzeganie regulaminu — kolejne naruszenie skutkować będzie banem permanentnym.',
        ],
        [
            'title' => 'Oczekiwanie — potrzebne więcej info',
            'text' => 'Twoje odwołanie zostało przyjęte do rozpatrzenia. Potrzebujemy dodatkowych informacji: proszę podać swój SteamID, datę zdarzenia oraz dokładny opis sytuacji.',
        ],
    ],
];

$result = $templates[$type] ?? $templates['ban_reason'];

echo json_encode([
    'success' => true,
    'type' => $type,
    'templates' => $result,
]);
