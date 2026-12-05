# Kindle-Familien-Dashboard

[![Prüfen und veröffentlichen](https://github.com/locorida/kindle-familien-dashboard/actions/workflows/ci.yml/badge.svg)](https://github.com/locorida/kindle-familien-dashboard/actions/workflows/ci.yml)

Ein alter Kindle hängt an der Wand und zeigt jeden Morgen, was der Tag bringt: Termine aus dem Familienkalender, Wetter mit Regenhinweis, was die Kinder anziehen sollen, Erinnerungen wie „Sportbeutel mitnehmen“ und amtliche Unwetterwarnungen. Er aktualisiert sich jede Stunde von selbst, nachts schläft er. Eine Akkuladung hält rund einen Monat.

| Ein normaler Tag | Bei Schnee | Tasten-Übersicht | Nachts |
|---|---|---|---|
| ![Dashboard an einem Regentag](bilder/beispiel-regen.png) | ![Dashboard an einem Schneetag](bilder/beispiel-schnee.png) | ![Dashboard mit Tastenbelegung](bilder/beispiel-tasten.png) | ![Gute-Nacht-Bild](bilder/beispiel-nacht.png) |

*Alle Bilder zeigen die mitgelieferten Beispieldaten (erfundene Termine, erfundenes Wetter).*

---

## So funktioniert es (in einem Satz)

Ein kleiner Rechner im Heimnetz malt jede Stunde ein fertiges Schwarz-Weiß-Bild; der Kindle wacht kurz auf, holt das Bild über das WLAN, zeigt es an und schläft sofort wieder ein.

```
 Google-Kalender ─┐
 Home Assistant ──┼──>  Server im Heimnetz  ──(WLAN, nur im Heimnetz)──>  Kindle an der Wand
 Erinnerungen ────┘     (malt ein PNG-Bild)                                (zeigt das Bild)
```

Weil der Kindle selbst nichts rechnet, braucht er kaum Strom. E-Ink-Displays verbrauchen nur beim Umschalten Energie – das Bild bleibt auch ohne Strom stehen.

## Was du brauchst

| Was | Hinweis |
|---|---|
| **Kindle 4** (2011, „Kindle“ ohne Touch, mit 5-Wege-Taste, Firmware 4.1.x) | Gebraucht für 10–25 € zu bekommen. Getestet ist nur dieses Modell. Andere Modelle gehen grundsätzlich auch, brauchen aber einen anderen Jailbreak. |
| **Ein Rechner, der dauernd läuft** | Raspberry Pi (ab Modell 3), ein NAS mit Docker (z. B. Synology), ein Mini-PC oder ein Server, auf dem Home Assistant schon in Docker läuft. Er muss **Docker** können (Home Assistant OS kann das nicht). |
| **WLAN** | Kindle und Server im selben Heimnetz. |
| **Ein Windows-, Mac- oder Linux-Rechner** für die Einrichtung | Zum Kopieren der Dateien auf den Kindle und für SSH. |
| **Micro-USB-Kabel** (Datenkabel) | Für den Jailbreak, zum Kopieren der Dateien und zum Laden. Achtung: Viele Kabel aus Ladegeräten können nur laden, keine Daten übertragen – dann erscheint der Kindle nicht als Laufwerk am Rechner. |
| *Optional:* **Home Assistant** | Für echtes Wetter, Unwetterwarnungen und das Schalten von Licht und Rollos per Kindle-Taste. Das Wetter kommt über Home Assistant; welcher Wetterdienst dahinter steckt, wählst du dort. Ohne Home Assistant gibt es Termine und Erinnerungen, das Wetter bleibt leer oder zeigt Beispielwetter – andere Quellen siehe [Schritt 4](anleitung/04-anpassen.md#woher-das-wetter-kommt--und-welche-alternativen-es-gibt). |
| *Optional:* Befestigung | Klettstreifen, Bilderrahmen oder Magnetbefestigung – siehe [Befestigung](#befestigung). |

**Zeitaufwand:** etwa 2–3 Stunden beim ersten Mal. Programmieren musst du nicht. Du kopierst Dateien, trägst ein paar Werte in Textdateien ein und tippst einige Befehle ab, die hier vollständig stehen.

## Der Weg in fünf Schritten

1. **[Kindle vorbereiten](anleitung/01-kindle-vorbereiten.md)** – Jailbreak und Fernzugang (SSH) einrichten. *ca. 45 Min.*
2. **[Server einrichten](anleitung/02-server-einrichten.md)** – den Bild-Generator starten und im Browser prüfen. Läuft sofort mit Beispieldaten. *ca. 30 Min.*
3. **[Kindle verbinden](anleitung/03-kindle-verbinden.md)** – das Abholprogramm auf den Kindle kopieren und den Autostart einrichten. *ca. 45 Min.*
4. **[Eigene Daten eintragen](anleitung/04-anpassen.md)** – eigener Kalender, Wetter, Erinnerungen, Anzieh-Regeln, Tasten. *ca. 20 Min.*
5. **[Sicherheit prüfen](anleitung/05-sicherheit.md)** – kurz, aber wichtig: das Dashboard ist nur im Heimnetz erreichbar und soll es bleiben.

Wenn etwas hakt: **[Fehlersuche und häufige Fragen](anleitung/06-fehlersuche.md)**.

## Mit einer KI nachbauen

Die Anleitung ist so geschrieben, dass du sie selbst lesen **und** einem KI-Assistenten (z. B. Claude, ChatGPT) geben kannst. Für den Assistenten liegt eine eigene Datei bei: **[AGENTS.md](AGENTS.md)** – dort stehen Aufbau, Dateien, Platzhalter und die Regeln, die er einhalten muss (vor allem: keine Geheimnisse ins Internet, keine Portfreigaben).

Ein guter Start-Satz für deinen Assistenten:

```
Hilf mir, das Kindle-Familien-Dashboard aus diesem Repository nachzubauen.
Lies zuerst AGENTS.md und dann die Anleitung in anleitung/. Erkläre mir jeden Schritt,
bevor ich ihn ausführe, und frag nach, bevor du etwas an meinem Router änderst.
```

Lass dir unterwegs ruhig erklären, *warum* ein Schritt nötig ist – dann kannst du später selbst Hand anlegen.

## Was steckt wo?

| Ordner / Datei | Inhalt |
|---|---|
| `anleitung/` | Die Schritt-für-Schritt-Anleitung. |
| `server/` | Der Bild-Generator (PHP im Docker-Container). Eigene Einstellungen in `server/config.php`, Erinnerungen in `server/erinnerungen.txt`. |
| `server/beispiel/` | Beispielkalender – damit sofort etwas zu sehen ist. |
| `kindle/` | Die Dateien für den Kindle (Ergänzungen zu *kindle-dash*). Einstellungen in `kindle/local/env.sh`. |
| `bilder/` | Die Bilder dieser Seite. |
| `AGENTS.md` | Hinweise für KI-Assistenten. |

## Befestigung

| Art | Vorteil | Achte auf |
|---|---|---|
| **Klettstreifen** (selbstklebend, auf Rückseite und Wand) | Günstig, unsichtbar, Kindle lässt sich zum Laden abnehmen | Klebstoff kann Tapete oder Rückseite beschädigen; ablösbare Streifen nehmen. |
| **Bilderrahmen** (Passepartout-Ausschnitt ca. 9 × 12 cm für das Display) | Sieht aus wie ein Bild, verdeckt Rand und Tasten | Ein-/Ausschalter und USB-Buchse sitzen unten – Aussparung oder abnehmbare Rückwand einplanen, sonst kein Blättern und kein Laden. |
| **Magnetbefestigung** (Magnetplättchen auf der Rückseite, Gegenstück an Wand, Kühlschrank oder Metalltafel) | Mit einem Griff ab- und wieder angesetzt | Magnete nur auf die Rückseite. Neuere Kindle-Modelle haben einen Sensor für Schutzhüllen, den ein Magnet schlafen schicken kann – dort die Position ausprobieren. Der Kindle 4 hat keinen solchen Sensor. |

Die Tasten am Rand und der Ein-/Ausschalter sollten erreichbar bleiben, wenn du blättern oder schalten möchtest.

## Qualität und Wartung

Bei jeder Änderung prüft GitHub automatisch:

- **Tests** (PHPUnit): Kalender-Serien und Ausnahmen, Erinnerungen, Anzieh-Regeln, IP-Freigabe, Tastenzuordnung, Beispielwetter – und ob das gezeichnete Bild genau das Format hat, das der Kindle anzeigen kann (600 × 800, 16 Graustufen). Die Testbilder hängen zum Ansehen am Lauf.
- **ShellCheck** für die Skripte auf dem Kindle.
- **gitleaks**: dass kein Zugangsschlüssel und keine Kalender-Adresse ins Repository geraten ist.
- Danach wird das **fertige Docker-Image** für PC, NAS und Raspberry Pi gebaut (`ghcr.io/locorida/kindle-familien-dashboard`).
- **Dependabot** meldet neue Versionen von PHP und den verwendeten Werkzeugen.

## Akkulaufzeit (gemessen)

Mit einem Bild pro Stunde von 6 bis 21 Uhr und Nachtruhe: **etwa 3 % Akku pro Tag**, also rund **4–5 Wochen** pro Ladung (Kindle 4 mit Originalakku, gemessen über fünf Tage). Halbstündliche Bilder kosten ungefähr doppelt so viel. Den Akkustand schreibt der Kindle in sein Protokoll (siehe [Fehlersuche](anleitung/06-fehlersuche.md#akkustand-ablesen)).

## Wie es dazu kam

Die Idee eines E-Ink-Familien-Dashboards stammt von **[Konstantin Singer](https://www.linkedin.com/in/konstantinsinger/)**. Ich habe sie aufgegriffen und abgewandelt: als Upcycling eines alten Kindle 4, mit Home Assistant als Datenquelle und Tasten, die Licht und Rollos schalten. Wie das Projekt entstanden ist, steht in meinem **[LinkedIn-Beitrag](https://www.linkedin.com/posts/matthias-max_homeassistant-smarthome-eink-share-7534538014253961217--Rpl/)**.

## Danke

- **Konstantin Singer** für die Idee, die hinter diesem Projekt steht.
- **[kindle-dash](https://github.com/pascalw/kindle-dash)** von Pascal Widdershoven – das Abholprogramm auf dem Kindle (MIT-Lizenz).
- Die Kindle-Community im **[MobileRead-Forum](https://www.mobileread.com/forums/showthread.php?t=88004)** für Jailbreak und USBNetwork.

## Haftung

Der Jailbreak verändert die Software des Kindle. Das geschieht auf eigenes Risiko; in seltenen Fällen kann ein Gerät unbrauchbar werden. Amazon unterstützt den Kindle 4 ohnehin nicht mehr mit Updates.

Lizenz: MIT (siehe `LICENSE`), die Kindle-Dateien unter `kindle/` stehen unter der MIT-Lizenz von kindle-dash.
