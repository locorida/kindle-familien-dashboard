# Mitmachen

Schön, dass du helfen willst! Ob Tippfehler in der Anleitung, ein neues Kindle-Modell oder eine weitere Wetterquelle – Beiträge sind willkommen, auch von Nicht-Programmierern.

## Ohne Code

- **Etwas unklar oder kaputt?** Ein Issue anlegen und beschreiben, an welchem Schritt es hakt. Bitte keine echten Kalender-Adressen, Tokens, IP-Adressen aus dem Heimnetz oder Fotos mit privaten Terminen anhängen.
- **Anleitung verbessern:** Auf GitHub die Datei öffnen, auf den Stift klicken, ändern, „Propose changes“. GitHub legt den Pull Request für dich an.

## Mit Code

1. Repository forken, einen Zweig anlegen (`git switch -c mein-thema`).
2. Ändern. Wer mit einer KI arbeitet: ihr zuerst [`AGENTS.md`](AGENTS.md) geben – dort stehen Aufbau und Regeln.
3. Lokal prüfen (nur Docker nötig, Befehle in `AGENTS.md` unter „Änderungen prüfen“). Neue Funktionen bekommen einen Test in `server/tests/`.
4. Pull Request gegen `main` öffnen und kurz beschreiben, **was** sich ändert und **warum**.

## Was beim Pull Request passiert

- GitHub prüft automatisch: PHPUnit-Tests, ShellCheck für die Kindle-Skripte und gitleaks (keine Geheimnisse). Bei deinem ersten Beitrag startet die Prüfung erst, nachdem die Maintainerin/der Maintainer sie freigegeben hat – das schützt die Prüfumgebung.
- Gemergt wird nur, wenn alle Prüfungen grün sind und alle Kommentare geklärt sind. Gemergt wird als ein zusammengefasster Commit.
- Das Docker-Image entsteht erst nach dem Merge auf `main`.

## Regeln, die nicht verhandelbar sind

- Keine Anleitung zu Portfreigaben; Fernzugriff nur per VPN.
- Keine Geheimnisse oder persönlichen Daten im Repository, auch nicht in Beispielen.
- Keine fremden Programme (Jailbreak, USBNetwork, Binärdateien von kindle-dash) einchecken – nur verlinken.
- Die Anleitung bleibt für Nicht-Programmierer verständlich: jeder Schritt mit „warum“ und „✅ Geklappt, wenn …“.

## Sprache

Anleitung und Kommentare sind auf Deutsch. Bezeichner im Code folgen dem bestehenden Stil.

Mit deinem Beitrag stimmst du zu, dass er unter der MIT-Lizenz des Projekts veröffentlicht wird.
