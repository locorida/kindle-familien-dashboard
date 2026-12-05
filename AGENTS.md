# Hinweise für KI-Assistenten

Diese Datei richtet sich an KI-Assistenten (Claude, ChatGPT, Copilot …), die einem Menschen helfen, das Kindle-Familien-Dashboard nachzubauen oder anzupassen. Menschen dürfen sie gern mitlesen – sie erklärt den Aufbau kompakt.

## Wen du vor dir hast

Die Nutzer sind meist **keine Programmierer**, sondern technisch Interessierte. Deshalb:

- Erkläre jeden Schritt in einem Satz, **bevor** er ausgeführt wird: was er tut und warum.
- Gib Befehle vollständig und einzeln an, mit dem Ordner, in dem sie laufen.
- Folge der Reihenfolge in `anleitung/01` bis `06`. Prüfe nach jedem Schritt das dort genannte „✅ Geklappt, wenn …“, bevor du weitergehst.
- Bei Fehlern zuerst `anleitung/06-fehlersuche.md`.

## Harte Regeln (nicht verhandelbar)

1. **Keine Portfreigaben.** Schlage nie vor, Port 8080 (Server) oder 22 (Kindle) im Router freizugeben, auch nicht „kurz zum Testen“, auch nicht per UPnP oder IPv6-Freigabe. Fernzugriff nur über VPN ins Heimnetz. Begründung: `anleitung/05-sicherheit.md`.
2. **Geheimnisse nicht anfassen.** iCal-Adresse, Home-Assistant-Token und SSH-Schlüssel (`kindle_rsa`) gehören nur in `server/config.php` bzw. `~/.ssh/`. Bitte den Nutzer nie, sie in den Chat zu kopieren; arbeite mit Platzhaltern. Lies `config.php` nicht vollständig aus, wenn es nicht nötig ist.
3. **Nichts Geheimes ins Repository.** `server/config.php`, `server/erinnerungen.txt` und `server/ha-token.txt` sind in `.gitignore` und müssen es bleiben. Vor jedem `git add`/`git push` mit `git status` prüfen.
4. **`erlaubte_ips` nicht öffnen.** Nie `0.0.0.0/0` eintragen.
5. **Fremde Programme nicht ins Repository.** Jailbreak, USBNetwork, `xh` und `next-wakeup` werden vom Nutzer heruntergeladen, nicht eingecheckt.
6. **Router-Änderungen nur mit Rückfrage.** Am Router ändert der Mensch selbst; du erklärst, wo.

## Aufbau

```
Kalender (iCal, HTTPS) ─┐
Home Assistant (REST) ──┼─> server/ (PHP 8.5 + GD, Docker, Port 8080) ──> GET /dashboard.php ──> PNG 600×800, 16 Graustufen
erinnerungen.txt ───────┘                                                       ▲
                                                                                │ WLAN, nur Heimnetz
                                                  kindle/ (kindle-dash, cron-Plan, RTC-Suspend) ──┘
```

- Der **Server** rechnet alles und liefert ein fertiges PNG. Kein Framework, kein Composer, keine Datenbank.
- Der **Kindle** führt `dash.sh` in einer Schleife aus: Akku protokollieren → nächste Weckzeit berechnen (`next-wakeup`, cron-Syntax) → Bild holen (`xh`) → anzeigen (`eips`) → in den Suspend bis zur nächsten Weckzeit (RTC).
- Wacht der Kindle mehr als 60 s **vor** Plan auf, hat jemand den Ein-/Ausschalter gedrückt → `browse_days`: Tasten lesen (`waitforkey`), blättern (`?plus=N`) oder Aktion auslösen (`?aktion=<taste>`).

## Dateien

| Datei | Aufgabe |
|---|---|
| `server/config.beispiel.php` | Vorlage aller Einstellungen, jede kommentiert. Der Nutzer kopiert sie nach `config.php`. |
| `server/lib/bootstrap.php` | Standardwerte (`lade_config`), IP-Prüfung (`ip_erlaubt`), Beispielkalender-Rückfall. |
| `server/lib/ical.php` | Eigener iCal-Parser (Serien, Ausnahmen, Zeitzonen). Test: `server/test/ical-test.php`. |
| `server/lib/wetter.php` | Wetter und DWD-Warnungen über die Home-Assistant-REST-API; `beispielwetter()` für die Beispieldaten. |
| `server/lib/aktionen.php` | Tasten-Aktionen → Home-Assistant-Dienst. |
| `server/lib/erinnerungen.php`, `anziehen.php` | Erinnerungen aus der Textdatei, Anzieh-Regeln. |
| `server/lib/zeichnen.php` | Das Layout (GD). Konstanten `BREITE`/`HOEHE` = Displaygröße. |
| `server/lib/png.php` | Schreibt echtes 8-Bit-Graustufen-PNG (der Kindle versteht Paletten-PNGs nicht zuverlässig). |
| `server/lib/http.php` | Abruf mit Datei-Cache; bei Netzausfall alte Daten mit Hinweis. Gibt Adressen nie in Meldungen aus. |
| `server/public/dashboard.php` | Einstieg. Parameter: `?debug`, `?json`, `?html`, `?datum=JJJJ-MM-TT`, `?tag=heute\|morgen`, `?plus=N`, `?tasten=1`, `?aktion=<taste>`. |
| `server/beispiel/beispiel-kalender.ics` | Wiederkehrende erfundene Termine (gelten an jedem Tag ab 2026). |
| `kindle/dash.sh` | Erweiterte Fassung von kindle-dash: Nachtruhe, Blättern, Tasten. Tastencodes siehe unten. |
| `kindle/local/env.sh` | Einstellungen auf dem Kindle: `SERVER_IP`, Takt, Nachtruhe. |
| `kindle/restart.sh` | Beendet alle `dash.sh`-Schleifen über `/proc` und startet genau eine. |
| `kindle/dashboard-autostart` | Init-Skript für `/etc/init.d/`, startet 90 s nach dem Booten. |

## Platzhalter in der Anleitung

| Platzhalter | Bedeutung | Beispiel |
|---|---|---|
| `SERVER-IP` | Feste Adresse des Docker-Rechners | `192.168.178.50` |
| `KINDLE-IP` | Feste Adresse des Kindle | `192.168.178.60` |
| iCal-Adresse | Geheime Kalender-URL | `https://calendar.google.com/calendar/ical/…/basic.ics` |
| HA-Token | Langlebiges Home-Assistant-Token | `eyJhbGciOi…` |

## Kindle-4-Besonderheiten

- SSH: nur RSA-Schlüssel; Client braucht `-o HostKeyAlgorithms=+ssh-rsa -o PubkeyAcceptedAlgorithms=+ssh-rsa`. Erreichbar nur im Wachzustand.
- Root-Dateisystem schreibgeschützt: `/usr/sbin/mntroot rw` … `/usr/sbin/mntroot ro`.
- Dateien auf dem Kindle brauchen LF-Zeilenenden.
- `stop.sh` nutzt `pkill -f dash.sh` und beendet damit jede Sitzung, deren Befehlszeile „dash.sh“ enthält – auch eine SSH-Sitzung. Zum Neustarten `restart.sh` verwenden und es nicht mit anderen Befehlen in einer SSH-Befehlszeile kombinieren, die „dash.sh“ enthalten.
- Tastencodes (`waitforkey`, Kindle 4): Zurück 158, Menü 139, Tastatur 29, Home 102, hoch 103, runter 108, links 105, rechts 106, Mitte 194, links oben 193, links unten 104, rechts oben 109, rechts unten 191.
- Uhrzeiten im Kindle-Protokoll stehen in UTC.

## Änderungen prüfen

Automatisch: GitHub Actions (`.github/workflows/ci.yml`) führt bei jedem Push PHPUnit, ShellCheck und gitleaks aus und veröffentlicht auf `main` das Image `ghcr.io/locorida/kindle-familien-dashboard` (amd64, arm64, armv7). Die gezeichneten Testbilder hängen als Artefakt „dashboard-bilder“ am Lauf.

Lokal (Docker genügt, PHP muss nicht installiert sein):

```
cd server
docker compose build
docker run --rm -v "$PWD:/app" -w /app composer:2 install --ignore-platform-req=ext-gd
docker run --rm -v "$PWD:/src" -w /src ghcr.io/locorida/kindle-familien-dashboard:latest vendor/bin/phpunit
docker run --rm -v "$PWD/..:/mnt" -w /mnt koalaman/shellcheck:v0.11.0 -x -s sh kindle/dash.sh kindle/restart.sh kindle/dashboard-autostart kindle/local/env.sh kindle/local/fetch-dashboard.sh
```

Die Tests liegen in `server/tests/` (Kalender, Regeln, Home Assistant ohne Netz, Bildformat). Neue Funktionen bekommen dort einen Test; die Bilder landen in `server/build/`.

Dann `http://SERVER-IP:8080/dashboard.php?debug` (Daten) und `…/dashboard.php` (Bild) ansehen. Bei Layout-Änderungen mehrere Tage prüfen (`?datum=`), auch einen mit vielen Terminen, Regen, Schnee und `?tasten=1`.

## Wetter aus einer anderen Quelle

Das Wetter kommt ausschließlich aus Home Assistant (`ha_vorhersage()` ruft `weather.get_forecasts` für `daily` und `hourly` auf, `ha_holen()` liest den aktuellen Zustand). Welcher Wetterdienst dahinter steckt, legt die Home-Assistant-Integration fest.

- **Ohne Code:** anderen Anbieter als Integration in Home Assistant einrichten und dessen Entität in `'ha_wetter'` eintragen.
- **Mit Code (ohne Home Assistant):** eine zweite Quelle in `server/lib/wetter.php` ergänzen, umschaltbar über einen neuen Schlüssel in `config.beispiel.php` (z. B. `'wetter_quelle' => 'home-assistant' | 'open-meteo' | …`). Kandidaten: Open-Meteo, Bright Sky (DWD-Daten) – beide ohne Schlüssel –, oder schlüsselpflichtige Dienste mit Gratis-Kontingent (OpenWeatherMap, WeatherAPI.com, Tomorrow.io, Pirate Weather). Ein Schlüssel gehört in `config.php`, nie in den Code. Abrufe über `hole_mit_cache()` führen, damit der Zwischenspeicher und die Offline-Anzeige weiter greifen.

Vertrag: `wetter_laden($config, $tag)` gibt ein Array zurück mit `da` (bool), `status`, `fehler`, `stand`, `ausserhalb`, und bei `da = true` zusätzlich `code`, `beschreibung`, `symbol` (einer von `sonne`, `teilweise`, `wolke`, `regen`, `schnee`, `gewitter`, `nebel`), `hoch`, `tief` (ganze °C), `regen` (mm tagsüber), `schnee` (bool), `jetzt` (aktuelle °C nur für heute, sonst `null`), `hinweis` („Regen ab 15 Uhr“ oder leer) und `stunden` (Stunde → `regen`, `code`, `schnee`). Die Wetterzustände der neuen Quelle auf `WETTER_ZUSTAENDE` abbilden. Unwetterwarnungen (`dwd_warnungen()`) sind davon getrennt.

## Ideen für Erweiterungen

- **Wetter ohne Home Assistant** – siehe Abschnitt oben.
- Andere Kindle-Modelle (Bildgröße und Tastencodes als Einstellung).
- Akku-Warnung: `kindle/local/low-battery.sh` (aus kindle-dash) könnte eine Home-Assistant-Benachrichtigung auslösen.
