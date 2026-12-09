<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Zeichnet echte Bilder und prüft das PNG-Format, das der Kindle braucht.
// Die Bilder landen in build/ – in der CI als Download am Testlauf.
final class BildTest extends TestCase
{
    private static function daten(array $ueberschreiben = []): array
    {
        $config = test_config([
            'beispieldaten' => true,
            'kalender' => [dirname(__DIR__) . '/test/test.ics'],
            'aktionen' => [
                'a' => ['taste' => 'links_oben', 'kurz' => 'Rollo hoch'],
                'b' => ['taste' => 'rechts_unten', 'kurz' => 'Rollo runter'],
                'c' => ['taste' => 'zurueck', 'kurz' => 'Lampen aus'],
                'd' => ['taste' => 'home', 'kurz' => 'Gute Nacht'],
            ],
        ]);
        $jetzt = test_tag('2026-12-01 07:15');
        $tag = test_tag('2026-12-01');
        $wetter = wetter_laden($config, $tag->modify('+1 day'));
        return array_replace([
            'config' => $config,
            'jetzt' => $jetzt,
            'tag' => $tag,
            'modus' => 'heute',
            'wetter' => $wetter,
            'kalender' => kalender_laden($config, $tag),
            'anziehen' => ['Mütze', 'Schal', 'Handschuhe', 'Winterstiefel'],
            'erinnerungen' => ['Sportbeutel mitnehmen'],
            'warnungen' => [],
            'meldung' => '',
            'offline_seit' => null,
            'tasten' => false,
        ], $ueberschreiben);
    }

    public static function faelle(): array
    {
        return [
            'normal' => [[]],
            'tasten' => [['tasten' => true]],
            'voll' => [[
                'erinnerungen' => [str_repeat('Eine sehr lange Erinnerung, die umbrechen muss ', 4)],
                'warnungen' => ['Warnung vor Frost', 'Warnung vor Glätte'],
                'meldung' => 'Alle Lampen aus',
                'offline_seit' => 1764566100,
            ]],
            'leer' => [[
                'kalender' => ['termine' => [], 'quellen' => [], 'kein_kalender' => true, 'nicht_erreichbar' => false],
                'wetter' => ['da' => false, 'ausserhalb' => false],
                'erinnerungen' => [],
            ]],
            'morgen' => [['modus' => 'morgen']],
            'blaettern' => [['modus' => 'datum', 'tag' => test_tag('2026-12-08')]],
            'emoji' => [['kalender' => ['termine' => [
                ['titel' => "\u{2709} Briefe an Tante & Onkel", 'ganztags' => false, 'zeit' => '17:00', 'sort' => 1],
                ['titel' => "\u{1F3BE} Tennis im Verein", 'ganztags' => false, 'zeit' => '18:00', 'sort' => 2],
                ['titel' => "\u{1F382}\u{1F389} Geburtstag \u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467} \u{1F44D}\u{1F3FD} \u{2764}\u{FE0F} \u{1FAE8}",
                    'ganztags' => true, 'zeit' => 'ganztags', 'sort' => 0],
            ], 'quellen' => [], 'kein_kalender' => false, 'nicht_erreichbar' => false]]],
        ];
    }

    #[DataProvider('faelle')]
    public function testBildIstEinKindleTauglichesPng(array $aenderungen): void
    {
        $png = png_graustufen(dashboard_zeichnen(self::daten($aenderungen)));

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
        $ihdr = unpack('Nbreite/Nhoehe/Cbittiefe/Cfarbtyp', substr($png, 16, 10));
        $this->assertSame(['breite' => 600, 'hoehe' => 800, 'bittiefe' => 8, 'farbtyp' => 0], $ihdr,
            '8-Bit-Graustufen ohne Palette – nur das zeigt der Kindle zuverlässig an');

        $bild = imagecreatefromstring($png);
        $this->assertInstanceOf(GdImage::class, $bild, 'GD kann das eigene PNG wieder lesen');
        $this->assertGreaterThan(5000, strlen($png), 'Bild ist nicht leer');

        $ordner = dirname(__DIR__) . '/build';
        @mkdir($ordner, 0775, true);
        file_put_contents($ordner . '/bild-' . $this->dataName() . '.png', $png);
    }

    public function testEmojisKommenAusDerEmojiSchrift(): void
    {
        $this->assertNotNull(emoji_schrift(), 'Emoji-Schrift fehlt im Image (siehe Dockerfile)');
        $tennis = text_stuecke("\u{1F3BE} Tennis", 'normal');
        $this->assertSame([[emoji_schrift(), "\u{E3BE}"], [schrift('normal'), ' Tennis']], $tennis,
            '🎾 (U+1F3BE) liegt in der Emoji-Schrift auf U+E3BE, weil GD nur bis U+FFFF liest');
        $this->assertSame(emoji_schrift(), text_stuecke("\u{1FAE8}", 'normal')[0][0], 'auch neue Emojis (Unicode 15)');
        $this->assertSame(schrift('fett'), text_stuecke("\u{2709} Post", 'fett')[0][0], 'DejaVu kennt ✉ selbst');
    }

    public function testEmojiIstEinZeichenBreitUndNichtVierBytes(): void
    {
        $eins = textbreite("\u{1F3BE}", 20, 'normal');
        $this->assertGreaterThan(10, $eins);
        $this->assertLessThan(40, $eins, 'Zeichensalat „ðŸŽ¾“ wäre viel breiter');
        $this->assertSame(textbreite("\u{1F44D}", 20, 'normal'), textbreite("\u{1F44D}\u{1F3FD}\u{FE0F}", 20, 'normal'),
            'Hautfarbe und Varianten-Wähler werden weggelassen');
        $this->assertSame(textbreite("\u{1F468}\u{1F469}\u{1F467}", 20, 'normal'),
            textbreite("\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}", 20, 'normal'), 'Verbinder (ZWJ) fällt weg');
        $this->assertGreaterThan(textbreite("\u{1F3BE}", 20, 'normal') + textbreite('Tennis', 20, 'normal'),
            textbreite("\u{1F3BE}Tennis", 20, 'normal'), 'Text rückt nicht in das Emoji hinein');
        $this->assertGreaterThan(textbreite('A © B', 20, 'normal'), textbreite('A &#169; B', 20, 'normal'),
            '„&#169;“ im Termintitel bleibt Text und wird nicht zu ©');
    }

    public function testFehlerbild(): void
    {
        $png = png_graustufen(fehlerbild('12:00'));
        $this->assertSame([600, 800], array_values(array_slice(unpack('N2', substr($png, 16, 8)), 0, 2)));
    }

    public function testNurSechzehnGraustufen(): void
    {
        $bild = imagecreatefromstring(png_graustufen(dashboard_zeichnen(self::daten())));
        $stufen = [];
        for ($y = 0; $y < 800; $y += 7) {
            for ($x = 0; $x < 600; $x += 7) {
                $farbe = imagecolorat($bild, $x, $y);
                $stufen[imageistruecolor($bild) ? $farbe & 0xFF : imagecolorsforindex($bild, $farbe)['blue']] = true;
            }
        }
        foreach (array_keys($stufen) as $g) {
            $this->assertSame(0, $g % 17, "Grauwert $g ist keine der 16 E-Ink-Stufen");
        }
    }
}
