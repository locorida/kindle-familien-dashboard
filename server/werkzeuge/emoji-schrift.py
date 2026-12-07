"""Bereitet die Emoji-Schrift für GD vor (läuft nur beim Bauen des Docker-Images).

GD (imagettftext) liest nur Zeichen bis U+FFFF. Fast alle Emojis liegen darüber
(U+1F000 bis U+1FAFF) und kämen sonst als Zeichensalat wie „ðŸŽ¾“ heraus. Dieses
Skript legt deshalb jedes dieser Emojis zusätzlich auf einen Platz im privaten
Bereich U+E000 bis U+EAFF – nach der festen Regel  Platz = Emoji − 0x1F000 + 0xE000.
lib/zeichnen.php rechnet beim Zeichnen genauso um.

Aufruf: python emoji-schrift.py QUELLE.ttf ZIEL.ttf
"""
import sys

from fontTools.ttLib import TTFont

ANFANG, ENDE, PRIVAT = 0x1F000, 0x1FAFF, 0xE000

quelle, ziel = sys.argv[1], sys.argv[2]
schrift = TTFont(quelle)
alle = schrift.getBestCmap()

neu = {PRIVAT + c - ANFANG: glyphe for c, glyphe in alle.items() if ANFANG <= c <= ENDE}
belegt = [hex(c) for c in neu if c in alle]
if belegt:
    sys.exit(f"Privater Bereich ist in der Schrift schon belegt: {belegt[:5]}")

for tabelle in schrift["cmap"].tables:
    if tabelle.isUnicode():
        tabelle.cmap.update(neu)

schrift.save(ziel)
uebrig = sorted(hex(c) for c in alle if c > 0xFFFF and not ANFANG <= c <= ENDE)
print(f"{len(neu)} Emojis umgelegt; nicht umlegbar (über U+FFFF): {uebrig or 'keine'}")
