<?php
declare(strict_types=1);

// Tasten-Aktionen vom Kindle: dashboard.php?aktion=<taste> (z. B. links_oben) ruft
// den Home-Assistant-Dienst der Aktion auf, die in config.php unter 'aktionen'
// diese 'taste' trägt. Der Name der Aktion selbst wird ebenfalls angenommen.
// Rückgabe: Text für die Bestätigung auf dem Display ('' = keine Aktion).
function aktion_ausfuehren(array $config, string $name): string
{
    if ($name === '') {
        return '';
    }
    $aktionen = (array) ($config['aktionen'] ?? []);
    $a = $aktionen[$name] ?? null;
    if ($a === null) {
        foreach ($aktionen as $kandidat) {
            if (is_array($kandidat) && ($kandidat['taste'] ?? '') === $name) {
                $a = $kandidat;
                break;
            }
        }
    }
    if ($a === null) {
        return 'Diese Taste ist nicht belegt';
    }
    if (!is_array($a) || !preg_match('#^[a-z_]+/[a-z_]+$#', (string) ($a['dienst'] ?? ''))) {
        return 'Falsch eingerichtet: ' . $name;
    }
    $token = ha_token($config);
    if ($token === '' || trim((string) $config['ha_url']) === '') {
        return 'Home Assistant ist noch nicht eingerichtet';
    }
    $ch = curl_init(rtrim($config['ha_url'], '/') . '/api/services/' . $a['dienst']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode((object) ($a['daten'] ?? [])),
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    return $code === 200 ? (string) $a['text'] : 'Hat nicht geklappt: ' . $a['text'] . ' (HA ' . ($code ?: 'nicht erreichbar') . ')';
}
