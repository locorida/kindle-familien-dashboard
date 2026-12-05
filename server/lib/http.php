<?php
declare(strict_types=1);

// Holt eine Adresse (oder liest eine lokale Datei) mit Zwischenspeicher.
// Rückgabe: ['inhalt' => string|null, 'stand' => Unix-Zeit|null,
//            'status' => 'frisch'|'cache'|'veraltet'|'fehler', 'fehler' => string]
// 'veraltet' = Abruf fehlgeschlagen, es werden die alten Daten gezeigt.
// Die Adresse selbst taucht absichtlich nirgends in Meldungen auf (geheime iCal-Adresse).
// $curl: zusätzliche curl-Optionen (z. B. Kopfzeilen, POST-Inhalt). Der POST-Inhalt
// zählt zum Cache-Schlüssel, Kopfzeilen (Token) nicht.
function hole_mit_cache(string $quelle, string $cacheOrdner, int $minuten, ?callable $pruefe = null, array $curl = []): array
{
    $istDatei = !preg_match('#^https?://#i', $quelle);
    if ($istDatei) {
        $inhalt = @file_get_contents($quelle);
        return $inhalt === false
            ? ['inhalt' => null, 'stand' => null, 'status' => 'fehler', 'fehler' => 'Datei nicht lesbar']
            : ['inhalt' => $inhalt, 'stand' => time(), 'status' => 'frisch', 'fehler' => ''];
    }

    if (!is_dir($cacheOrdner)) {
        @mkdir($cacheOrdner, 0775, true);
    }
    $cacheDatei = $cacheOrdner . '/' . hash('sha256', $quelle . (string) ($curl[CURLOPT_POSTFIELDS] ?? '')) . '.cache';
    $stand = is_file($cacheDatei) ? filemtime($cacheDatei) : null;

    if ($stand !== null && time() - $stand < $minuten * 60) {
        return ['inhalt' => file_get_contents($cacheDatei), 'stand' => $stand, 'status' => 'cache', 'fehler' => ''];
    }

    $fehler = '';
    $ch = curl_init($quelle);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'kindle-dashboard/1.0',
        CURLOPT_ENCODING => '',
    ] + $curl);
    $inhalt = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($inhalt === false) {
        $fehler = 'Netzwerkfehler (curl ' . curl_errno($ch) . ')';
    } elseif ($code !== 200) {
        $fehler = 'HTTP ' . $code;
    } elseif ($pruefe !== null && !$pruefe($inhalt)) {
        $fehler = 'unerwartete Antwort';
    }

    if ($fehler === '') {
        @file_put_contents($cacheDatei . '.tmp', $inhalt);
        @rename($cacheDatei . '.tmp', $cacheDatei);
        return ['inhalt' => $inhalt, 'stand' => time(), 'status' => 'frisch', 'fehler' => ''];
    }
    if ($stand !== null) {
        return ['inhalt' => file_get_contents($cacheDatei), 'stand' => $stand, 'status' => 'veraltet', 'fehler' => $fehler];
    }
    return ['inhalt' => null, 'stand' => null, 'status' => 'fehler', 'fehler' => $fehler];
}
