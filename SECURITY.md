# Sicherheit

## Eine Sicherheitslücke melden

Bitte **kein öffentliches Issue** anlegen. Stattdessen vertraulich über GitHub melden:
Reiter **„Security“** → **„Report a vulnerability“**. Die Meldung sieht nur die Maintainerin bzw. der Maintainer.

Hilfreich sind: was betroffen ist (Server, Kindle-Skripte, Anleitung), wie man es nachstellt und welche Folgen es hätte. Bitte keine echten Kalender-Adressen, Tokens oder Daten aus dem eigenen Heimnetz mitschicken.

## Was als Sicherheitsproblem zählt

- Zugriff auf Bild, Termine oder Home Assistant von außerhalb der erlaubten Netze (`erlaubte_ips`)
- Ein Weg, über den Kalender-Adresse oder Home-Assistant-Token in Ausgaben, Logs oder das Bild gelangen
- Ein Weg, über `?aktion=` andere Home-Assistant-Dienste auszulösen als die in `config.php` eingetragenen
- Anleitungsschritte, die das Heimnetz ungewollt öffnen

## Grundsätze des Projekts

Das Dashboard ist für das Heimnetz gebaut und nie aus dem Internet erreichbar (keine Portfreigaben, Fernzugriff nur per VPN). Details: [`anleitung/05-sicherheit.md`](anleitung/05-sicherheit.md).
