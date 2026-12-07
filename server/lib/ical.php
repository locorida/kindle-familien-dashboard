<?php
declare(strict_types=1);

/*
 * Kleiner iCal-Parser (RFC 5545), ohne Composer.
 * Kann: gefaltete Zeilen, TZID, UTC-Zeiten (Z), ganztägige und mehrtägige
 * Termine, DURATION, Serien (RRULE: DAILY, WEEKLY, MONTHLY, YEARLY mit
 * INTERVAL, UNTIL, COUNT, BYDAY inkl. 1TU/-1FR, BYMONTHDAY, BYMONTH,
 * BYSETPOS), RDATE, EXDATE, verschobene Einzeltermine (RECURRENCE-ID) und
 * abgesagte Termine (STATUS:CANCELLED).
 */

const ICAL_WOCHENTAGE = ['SU' => 0, 'MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6];

// Liest den Text einer .ics-Datei und liefert die VEVENTs als Arrays.
function ical_lese(string $text, DateTimeZone $tz): array
{
    // Erst Zeilen zusammenfügen, dann den Zeichensatz prüfen: Kalender falten nach Bytes
    // (RFC 5545) und dürfen dabei mitten in einem Umlaut oder Emoji umbrechen.
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = als_utf8(preg_replace("/\n[ \t]/", '', $text));   // gefaltete Zeilen zusammenfügen

    $events = [];
    $ev = null;
    $unterblock = 0;   // z. B. VALARM innerhalb eines VEVENT
    foreach (explode("\n", $text) as $zeile) {
        if ($zeile === '') {
            continue;
        }
        $p = ical_zeile($zeile);
        if ($p === null) {
            continue;
        }
        [$name, $param, $wert] = $p;
        if ($name === 'BEGIN') {
            if (strtoupper($wert) === 'VEVENT') {
                $ev = ['exdate' => [], 'rdate' => []];
                $unterblock = 0;
            } elseif ($ev !== null) {
                $unterblock++;
            }
            continue;
        }
        if ($name === 'END') {
            if ($ev !== null && $unterblock > 0) {
                $unterblock--;
            } elseif ($ev !== null && strtoupper($wert) === 'VEVENT') {
                $fertig = ical_event_aufbereiten($ev, $tz);
                if ($fertig !== null) {
                    $events[] = $fertig;
                }
                $ev = null;
            }
            continue;
        }
        if ($ev === null || $unterblock > 0) {
            continue;
        }
        switch ($name) {
            case 'UID':
            case 'STATUS':
            case 'RRULE':
            case 'DURATION':
                $ev[strtolower($name)] = trim($wert);
                break;
            case 'SUMMARY':
                $ev['summary'] = ical_text($wert);
                break;
            case 'DTSTART':
            case 'DTEND':
            case 'RECURRENCE-ID':
                $ev[strtolower($name)] = [$wert, $param];
                break;
            case 'EXDATE':
            case 'RDATE':
                foreach (explode(',', $wert) as $w) {
                    if (trim($w) !== '') {
                        $ev[strtolower($name)][] = [trim($w), $param];
                    }
                }
                break;
        }
    }
    return $events;
}

// "DTSTART;TZID=Europe/Berlin:20261201T100000" → ['DTSTART', ['TZID' => ...], '2026...']
function ical_zeile(string $zeile): ?array
{
    $teile = [];
    $aktuell = '';
    $inAnfz = false;
    $len = strlen($zeile);
    for ($i = 0; $i < $len; $i++) {
        $c = $zeile[$i];
        if ($c === '"') {
            $inAnfz = !$inAnfz;
        } elseif (!$inAnfz && $c === ';') {
            $teile[] = $aktuell;
            $aktuell = '';
            continue;
        } elseif (!$inAnfz && $c === ':') {
            $teile[] = $aktuell;
            $name = strtoupper(array_shift($teile));
            $param = [];
            foreach ($teile as $t) {
                [$k, $v] = array_pad(explode('=', $t, 2), 2, '');
                $param[strtoupper($k)] = trim($v, '"');
            }
            return [$name, $param, substr($zeile, $i + 1)];
        }
        $aktuell .= $c;
    }
    return null;
}

function ical_text(string $s): string
{
    $s = strtr($s, ['\\n' => ' ', '\\N' => ' ', '\\,' => ',', '\\;' => ';', '\\\\' => '\\']);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

function ical_zeitzone(?string $tzid, DateTimeZone $standard): DateTimeZone
{
    if ($tzid === null || $tzid === '') {
        return $standard;
    }
    $tzid = ltrim($tzid, '/');
    $windows = [
        'W. Europe Standard Time' => 'Europe/Berlin',
        'Central Europe Standard Time' => 'Europe/Budapest',
        'Central European Standard Time' => 'Europe/Warsaw',
        'Romance Standard Time' => 'Europe/Paris',
        'GMT Standard Time' => 'Europe/London',
        'UTC' => 'UTC',
        'Coordinated Universal Time' => 'UTC',
    ];
    try {
        return new DateTimeZone($windows[$tzid] ?? $tzid);
    } catch (Exception) {
        return $standard;
    }
}

// Wandelt einen Datums-/Zeitwert um. Rückgabe: ['dt' => DateTimeImmutable, 'ganztags' => bool]
function ical_zeit(string $wert, array $param, DateTimeZone $standard): ?array
{
    $wert = trim($wert);
    if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $wert, $m)) {
        return ['dt' => new DateTimeImmutable("$m[1]-$m[2]-$m[3] 00:00:00", $standard), 'ganztags' => true];
    }
    if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/', $wert, $m)) {
        $tz = $m[7] === 'Z' ? new DateTimeZone('UTC') : ical_zeitzone($param['TZID'] ?? null, $standard);
        return ['dt' => new DateTimeImmutable("$m[1]-$m[2]-$m[3] $m[4]:$m[5]:$m[6]", $tz), 'ganztags' => false];
    }
    return null;
}

// "P1D", "PT1H30M", "-P1W" → Sekunden
function ical_dauer(string $s): int
{
    if (!preg_match('/^([+-])?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', trim($s), $m)) {
        return 0;
    }
    $sek = ((int) ($m[2] ?? 0)) * 604800 + ((int) ($m[3] ?? 0)) * 86400
        + ((int) ($m[4] ?? 0)) * 3600 + ((int) ($m[5] ?? 0)) * 60 + ((int) ($m[6] ?? 0));
    return ($m[1] ?? '') === '-' ? -$sek : $sek;
}

function ical_event_aufbereiten(array $ev, DateTimeZone $tz): ?array
{
    if (empty($ev['dtstart'])) {
        return null;
    }
    $start = ical_zeit($ev['dtstart'][0], $ev['dtstart'][1], $tz);
    if ($start === null) {
        return null;
    }
    $ganztags = $start['ganztags'] || strtoupper($ev['dtstart'][1]['VALUE'] ?? '') === 'DATE';
    $ende = !empty($ev['dtend']) ? ical_zeit($ev['dtend'][0], $ev['dtend'][1], $tz) : null;

    if ($ganztags) {
        // Dauer in ganzen Tagen (mindestens 1).
        if ($ende !== null) {
            $tage = (int) round(($ende['dt']->setTime(0, 0)->getTimestamp() - $start['dt']->getTimestamp()) / 86400);
        } elseif (!empty($ev['duration'])) {
            $tage = (int) ceil(ical_dauer($ev['duration']) / 86400);
        } else {
            $tage = 1;
        }
        $dauer = max(1, $tage);
    } else {
        if ($ende !== null) {
            $dauer = $ende['dt']->getTimestamp() - $start['dt']->getTimestamp();
        } elseif (!empty($ev['duration'])) {
            $dauer = ical_dauer($ev['duration']);
        } else {
            $dauer = 0;
        }
        $dauer = max(0, $dauer);
    }

    $schluessel = function (array $wp) use ($tz): ?string {
        $z = ical_zeit($wp[0], $wp[1], $tz);
        if ($z === null) {
            return null;
        }
        return $z['ganztags'] ? 'D' . $z['dt']->format('Ymd') : 'T' . $z['dt']->getTimestamp();
    };

    return [
        'uid' => $ev['uid'] ?? '',
        'titel' => ($ev['summary'] ?? '') !== '' ? $ev['summary'] : '(ohne Titel)',
        'abgesagt' => strtoupper($ev['status'] ?? '') === 'CANCELLED',
        'start' => $start['dt'],
        'ganztags' => $ganztags,
        'dauer' => $dauer,          // ganztags: Tage, sonst Sekunden
        'rrule' => !empty($ev['rrule']) ? ical_rrule($ev['rrule']) : null,
        'rdate' => array_values(array_filter(array_map(fn($w) => ical_zeit($w[0], $w[1], $start['dt']->getTimezone()), $ev['rdate']))),
        'exdate' => array_flip(array_filter(array_map($schluessel, $ev['exdate']))),
        'recurrence_id' => !empty($ev['recurrence-id']) ? $schluessel($ev['recurrence-id']) : null,
    ];
}

function ical_rrule(string $s): array
{
    $r = ['FREQ' => '', 'INTERVAL' => 1, 'COUNT' => null, 'UNTIL' => null,
        'BYDAY' => [], 'BYMONTHDAY' => [], 'BYMONTH' => [], 'BYSETPOS' => [], 'WKST' => 'MO'];
    foreach (explode(';', $s) as $teil) {
        [$k, $v] = array_pad(explode('=', $teil, 2), 2, '');
        $k = strtoupper(trim($k));
        $v = strtoupper(trim($v));
        switch ($k) {
            case 'FREQ':
            case 'WKST':
            case 'UNTIL':
                $r[$k] = $v;
                break;
            case 'INTERVAL':
                $r[$k] = max(1, (int) $v);
                break;
            case 'COUNT':
                $r[$k] = (int) $v;
                break;
            case 'BYDAY':
                foreach (explode(',', $v) as $t) {
                    if (preg_match('/^([+-]?\d{1,2})?(MO|TU|WE|TH|FR|SA|SU)$/', trim($t), $m)) {
                        $r['BYDAY'][] = [(int) ($m[1] ?? 0), ICAL_WOCHENTAGE[$m[2]]];
                    }
                }
                break;
            case 'BYMONTHDAY':
            case 'BYMONTH':
            case 'BYSETPOS':
                $r[$k] = array_map('intval', array_filter(explode(',', $v), 'strlen'));
                break;
        }
    }
    return $r;
}

// Tage (1..31) eines Monats, die zu BYDAY/BYMONTHDAY passen.
function ical_monatstage(int $jahr, int $monat, array $byday, array $bymonthday, int $standardTag): array
{
    $letzter = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $jahr, $monat), new DateTimeZone('UTC')))->format('t');
    $menge = null;
    if ($bymonthday) {
        $menge = [];
        foreach ($bymonthday as $d) {
            $tag = $d < 0 ? $letzter + 1 + $d : $d;
            if ($tag >= 1 && $tag <= $letzter) {
                $menge[] = $tag;
            }
        }
    }
    if ($byday) {
        $ersterWt = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $jahr, $monat), new DateTimeZone('UTC')))->format('w');
        $treffer = [];
        foreach ($byday as [$n, $wt]) {
            $alle = [];
            for ($t = 1 + (($wt - $ersterWt + 7) % 7); $t <= $letzter; $t += 7) {
                $alle[] = $t;
            }
            if ($n === 0) {
                $treffer = array_merge($treffer, $alle);
            } elseif ($n > 0 && isset($alle[$n - 1])) {
                $treffer[] = $alle[$n - 1];
            } elseif ($n < 0 && isset($alle[count($alle) + $n])) {
                $treffer[] = $alle[count($alle) + $n];
            }
        }
        $menge = $menge === null ? $treffer : array_intersect($menge, $treffer);
    }
    if ($menge === null) {
        $menge = $standardTag <= $letzter ? [$standardTag] : [];
    }
    $menge = array_values(array_unique($menge));
    sort($menge);
    return $menge;
}

function ical_setpos(array $liste, array $setpos): array
{
    if (!$setpos) {
        return $liste;
    }
    $n = count($liste);
    $aus = [];
    foreach ($setpos as $p) {
        $i = $p > 0 ? $p - 1 : $n + $p;
        if ($i >= 0 && $i < $n) {
            $aus[] = $liste[$i];
        }
    }
    sort($aus);
    return array_values(array_unique($aus));
}

// Liefert die Startzeiten (DateTimeImmutable) einer Serie bis $bisTs.
// $abTs dient nur zum Vorspulen langer Serien ohne COUNT.
function ical_serie(array $ev, int $abTs, int $bisTs): array
{
    $r = $ev['rrule'];
    $start = $ev['start'];
    $tz = $start->getTimezone();
    $utc = new DateTimeZone('UTC');
    $uhrzeit = $start->format('H:i:s');
    $basis = new DateTimeImmutable($start->format('Y-m-d'), $utc);
    $iv = $r['INTERVAL'];

    $until = null;
    $untilDatum = null;
    if ($r['UNTIL']) {
        if (preg_match('/^\d{8}$/', $r['UNTIL'])) {
            $untilDatum = $r['UNTIL'];
        } else {
            $u = ical_zeit($r['UNTIL'], [], $tz);
            $until = $u ? $u['dt']->getTimestamp() : null;
        }
    }

    // Vorspulen (nur ohne COUNT, denn COUNT muss von vorn zählen).
    $p0 = 0;
    if ($r['COUNT'] === null) {
        $spanne = $ev['ganztags'] ? $ev['dauer'] * 86400 : $ev['dauer'];
        $ziel = (new DateTimeImmutable('@' . ($abTs - $spanne - 2 * 86400)))->setTimezone($utc)->setTime(0, 0);
        if ($ziel > $basis) {
            $tage = (int) $basis->diff($ziel)->format('%a');
            $monate = ((int) $ziel->format('Y') - (int) $basis->format('Y')) * 12 + (int) $ziel->format('n') - (int) $basis->format('n');
            $p0 = match ($r['FREQ']) {
                'DAILY' => intdiv($tage, $iv),
                'WEEKLY' => intdiv(intdiv($tage, 7), $iv),
                'MONTHLY' => intdiv($monate, $iv),
                'YEARLY' => intdiv(intdiv($monate, 12), $iv),
                default => 0,
            };
            $p0 = max(0, $p0 - 1);
        }
    }

    $wkst = ICAL_WOCHENTAGE[$r['WKST']] ?? 1;
    $bydayWt = array_map(fn($b) => $b[1], $r['BYDAY']);
    $grenze = (new DateTimeImmutable('@' . $bisTs))->modify('+400 days');

    $treffer = [$start];   // DTSTART zählt immer als erster Termin
    $anzahl = 1;
    for ($p = $p0; $p < $p0 + 20000; $p++) {
        $daten = [];
        switch ($r['FREQ']) {
            case 'DAILY':
                $d = $basis->modify('+' . ($p * $iv) . ' days');
                if ((!$bydayWt || in_array((int) $d->format('w'), $bydayWt, true))
                    && (!$r['BYMONTHDAY'] || in_array((int) $d->format('j'), ical_monatstage((int) $d->format('Y'), (int) $d->format('n'), [], $r['BYMONTHDAY'], 0), true))) {
                    $daten[] = $d;
                }
                $periodenStart = $d;
                break;
            case 'WEEKLY':
                $wochenStart = $basis->modify('-' . (((int) $basis->format('w') - $wkst + 7) % 7) . ' days')
                    ->modify('+' . ($p * $iv * 7) . ' days');
                foreach (($bydayWt ?: [(int) $basis->format('w')]) as $wt) {
                    $daten[] = $wochenStart->modify('+' . (($wt - $wkst + 7) % 7) . ' days');
                }
                $periodenStart = $wochenStart;
                break;
            case 'MONTHLY':
                $m = $basis->modify('first day of this month')->modify('+' . ($p * $iv) . ' months');
                $tage = ical_monatstage((int) $m->format('Y'), (int) $m->format('n'), $r['BYDAY'], $r['BYMONTHDAY'], (int) $basis->format('j'));
                foreach (ical_setpos($tage, $r['BYSETPOS']) as $t) {
                    $daten[] = $m->setDate((int) $m->format('Y'), (int) $m->format('n'), $t);
                }
                $periodenStart = $m;
                break;
            case 'YEARLY':
                $jahr = (int) $basis->format('Y') + $p * $iv;
                $alle = [];
                foreach (($r['BYMONTH'] ?: [(int) $basis->format('n')]) as $mon) {
                    foreach (ical_monatstage($jahr, $mon, $r['BYDAY'], $r['BYMONTHDAY'], (int) $basis->format('j')) as $t) {
                        $alle[] = sprintf('%04d-%02d-%02d', $jahr, $mon, $t);
                    }
                }
                sort($alle);
                foreach (ical_setpos($alle, $r['BYSETPOS']) as $s) {
                    $daten[] = new DateTimeImmutable($s, $utc);
                }
                $periodenStart = new DateTimeImmutable("$jahr-01-01", $utc);
                break;
            default:
                return $treffer;   // unbekannte Frequenz: nur DTSTART
        }
        if ($periodenStart > $grenze) {
            break;
        }
        if ($r['BYMONTH'] && $r['FREQ'] !== 'YEARLY') {
            $daten = array_filter($daten, fn($d) => in_array((int) $d->format('n'), $r['BYMONTH'], true));
        }
        usort($daten, fn($a, $b) => $a <=> $b);

        foreach ($daten as $d) {
            $occ = new DateTimeImmutable($d->format('Y-m-d') . ' ' . $uhrzeit, $tz);
            if ($occ <= $start) {
                continue;
            }
            if (($until !== null && $occ->getTimestamp() > $until)
                || ($untilDatum !== null && $occ->format('Ymd') > $untilDatum)) {
                return $treffer;
            }
            $anzahl++;
            if ($r['COUNT'] !== null && $anzahl > $r['COUNT']) {
                return $treffer;
            }
            if ($occ->getTimestamp() >= $bisTs) {
                return $treffer;
            }
            $treffer[] = $occ;
        }
    }
    return $treffer;
}

// Alle Termine, die den Tag $tag (00:00 Ortszeit) berühren, sortiert:
// ganztägige zuerst, dann nach Uhrzeit.
function ical_termine_am(array $events, DateTimeImmutable $tag): array
{
    $tz = $tag->getTimezone();
    $tagStart = $tag->setTime(0, 0);
    $tagEnde = $tagStart->modify('+1 day');
    $ts0 = $tagStart->getTimestamp();
    $ts1 = $tagEnde->getTimestamp();
    $ymd = $tagStart->format('Ymd');

    // verschobene/abgesagte Einzeltermine je Serie
    $ausnahmen = [];
    foreach ($events as $ev) {
        if ($ev['recurrence_id'] !== null) {
            $ausnahmen[$ev['uid']][$ev['recurrence_id']] = $ev;
        }
    }

    $ergebnis = [];
    $pruefe = function (array $ev, DateTimeImmutable $occ) use (&$ergebnis, $tz, $ts0, $ts1, $ymd, $tagStart, $tagEnde) {
        if ($ev['ganztags']) {
            $von = $occ->format('Ymd');
            $bis = $occ->modify('+' . $ev['dauer'] . ' days')->format('Ymd');
            if ($von <= $ymd && $ymd < $bis) {
                $ergebnis[] = ['titel' => $ev['titel'], 'ganztags' => true, 'zeit' => 'ganztags', 'sort' => 0];
            }
            return;
        }
        $s = $occ->getTimestamp();
        $e = $s + $ev['dauer'];
        $trifft = $e > $s ? ($s < $ts1 && $e > $ts0) : ($s >= $ts0 && $s < $ts1);
        if (!$trifft) {
            return;
        }
        if ($s <= $ts0 && $e >= $ts1) {
            $ergebnis[] = ['titel' => $ev['titel'], 'ganztags' => true, 'zeit' => 'ganztags', 'sort' => 0];
        } elseif ($s < $ts0) {
            $ende = (new DateTimeImmutable('@' . $e))->setTimezone($tz);
            $ergebnis[] = ['titel' => $ev['titel'], 'ganztags' => false, 'zeit' => 'bis ' . $ende->format('H:i'), 'sort' => $ts0];
        } else {
            $beginn = (new DateTimeImmutable('@' . $s))->setTimezone($tz);
            $ergebnis[] = ['titel' => $ev['titel'], 'ganztags' => false, 'zeit' => $beginn->format('H:i'), 'sort' => $s];
        }
    };

    foreach ($events as $ev) {
        if ($ev['recurrence_id'] !== null) {
            if (!$ev['abgesagt']) {
                $pruefe($ev, $ev['start']);
            }
            continue;
        }
        if ($ev['abgesagt']) {
            continue;
        }
        $starts = $ev['rrule'] ? ical_serie($ev, $ts0, $ts1) : [$ev['start']];
        foreach ($ev['rdate'] as $rd) {
            $starts[] = $rd['dt'];
        }
        foreach ($starts as $occ) {
            $kT = 'T' . $occ->getTimestamp();
            $kD = 'D' . $occ->format('Ymd');
            if (isset($ev['exdate'][$kT]) || isset($ev['exdate'][$kD])) {
                continue;
            }
            if (isset($ausnahmen[$ev['uid']][$kT]) || isset($ausnahmen[$ev['uid']][$kD])) {
                continue;   // wird über die Ausnahme selbst angezeigt
            }
            $pruefe($ev, $occ);
        }
    }

    return ical_sortieren($ergebnis);
}

// Doppelte (gleicher Titel, gleiche Zeit, z. B. aus zwei Kalendern) entfernen und sortieren.
function ical_sortieren(array $termine): array
{
    $eindeutig = [];
    foreach ($termine as $t) {
        $eindeutig[$t['zeit'] . '|' . $t['titel']] = $t;
    }
    $termine = array_values($eindeutig);
    usort($termine, fn($a, $b) => [$a['sort'], mb_strtolower($a['titel'])] <=> [$b['sort'], mb_strtolower($b['titel'])]);
    return $termine;
}

// Lädt alle Kalender aus der Konfiguration (mit Cache) und liefert die Termine des Tages.
function kalender_laden(array $config, DateTimeImmutable $tag): array
{
    $termine = [];
    $quellen = [];
    $tz = new DateTimeZone($config['zeitzone']);
    foreach ($config['kalender'] as $i => $url) {
        $antwort = hole_mit_cache($url, $config['cache_ordner'], (int) $config['cache_minuten'],
            fn($inhalt) => str_contains($inhalt, 'BEGIN:VCALENDAR'));
        $info = ['nr' => $i + 1, 'status' => $antwort['status'], 'fehler' => $antwort['fehler'],
            'stand' => $antwort['stand'], 'events' => 0];
        if ($antwort['inhalt'] !== null) {
            $events = ical_lese($antwort['inhalt'], $tz);
            $info['events'] = count($events);
            $termine = array_merge($termine, ical_termine_am($events, $tag));
        }
        $quellen[] = $info;
    }
    $alleFehlerhaft = $quellen && !array_filter($quellen, fn($q) => $q['status'] !== 'fehler');
    return [
        'termine' => ical_sortieren($termine),
        'quellen' => $quellen,
        'kein_kalender' => !$quellen,
        'nicht_erreichbar' => $alleFehlerhaft,
    ];
}
