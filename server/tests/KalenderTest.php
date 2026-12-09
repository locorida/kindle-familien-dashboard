<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// iCal-Parser: Serien, Ausnahmen, Zeitzonen, mehrtägige Termine.
// Grundlage ist test/test.ics (erfundene Termine, Dezember 2026).
final class KalenderTest extends TestCase
{
    private static array $events;

    public static function setUpBeforeClass(): void
    {
        $text = (string) file_get_contents(dirname(__DIR__) . '/test/test.ics');
        self::$events = ical_lese($text, new DateTimeZone(TEST_ZEITZONE));
    }

    private static function am(string $datum, ?array $events = null): array
    {
        return array_map(fn($t) => $t['zeit'] . ' ' . $t['titel'],
            ical_termine_am($events ?? self::$events, test_tag($datum)));
    }

    public function testEinTagMitSerienVerschiebungenUndGefalteterZeile(): void
    {
        $this->assertSame([
            'ganztags Adventskalender auffüllen',
            'ganztags Geburtstag Tante Ute',
            'ganztags Oma zu Besuch',
            'ganztags Papiertonne rausstellen',
            '07:30 Miete prüfen',
            '09:00 Telko mit dem Büro',
            '11:30 Wochenmarkt (verschoben)',
            '15:00 Abholung Paket bei der Post und danach noch schnell zum Baumarkt wegen der Lichterkette, Batterien für den Rauchmelder und Vogelfutter',
            '16:30 Kinderturnen KISS',
            '19:30 Elternabend Kita',
        ], self::am('2026-12-01'));
    }

    public static function serienFaelle(): array
    {
        return [
            'INTERVAL=2: Papiertonne in der Folgewoche nicht' => ['2026-12-08', 'ganztags Papiertonne rausstellen', false],
            'INTERVAL=2: Papiertonne zwei Wochen später' => ['2026-12-15', 'ganztags Papiertonne rausstellen', true],
            'verschobener Termin wieder an alter Stelle' => ['2026-12-08', '10:00 Wochenmarkt', true],
            'BYDAY=-1FR: letzter Freitag im Dezember' => ['2026-12-25', '18:00 Spieleabend (letzter Freitag)', true],
            'BYDAY=-1FR: vorletzter Freitag nicht' => ['2026-12-18', '18:00 Spieleabend (letzter Freitag)', false],
            'Uhrzeit bleibt über die Zeitumstellung' => ['2026-03-27', '18:00 Spieleabend (letzter Freitag)', true],
            'BYDAY=1TU: erster Dienstag im Januar' => ['2027-01-05', '19:30 Elternabend Kita', true],
            'COUNT: dritter von fünf Terminen' => ['2026-11-03', '09:00 FEHLER: COUNT abgelaufen', true],
            'jährlich auch Jahre später' => ['2030-12-01', 'ganztags Geburtstag Tante Ute', true],
            'mehrtägig: letzter Tag' => ['2026-12-02', 'ganztags Oma zu Besuch', true],
            'mehrtägig: DTEND ist exklusiv' => ['2026-12-03', 'ganztags Oma zu Besuch', false],
        ];
    }

    #[DataProvider('serienFaelle')]
    public function testSerien(string $datum, string $termin, bool $erwartet): void
    {
        $this->assertSame($erwartet, in_array($termin, self::am($datum), true), implode(' | ', self::am($datum)));
    }

    public function testAbgelaufeneUndAbgesagteTermineErscheinenNicht(): void
    {
        $this->assertSame([], preg_grep('/FEHLER/', self::am('2026-12-01')));
        $this->assertSame([], preg_grep('/COUNT/', self::am('2026-11-06')));
        $this->assertNotSame([], preg_grep('/UNTIL/', self::am('2026-11-24')), 'UNTIL-Tag selbst zählt noch');
    }

    public function testMehrtaegigMitUhrzeitBomUndWindowsZeitzone(): void
    {
        $ics = "\xEF\xBB\xBFBEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:x\r\n"
            . "DTSTART;TZID=\"W. Europe Standard Time\":20261130T200000\r\n"
            . "DTEND;TZID=\"W. Europe Standard Time\":20261202T100000\r\n"
            . "SUMMARY:Dienstreise\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
        $ev = ical_lese($ics, new DateTimeZone(TEST_ZEITZONE));
        $this->assertSame(['20:00 Dienstreise'], self::am('2026-11-30', $ev));
        $this->assertSame(['ganztags Dienstreise'], self::am('2026-12-01', $ev));
        $this->assertSame(['bis 10:00 Dienstreise'], self::am('2026-12-02', $ev));
    }

    public function testEmojiBleibtErhaltenAuchWennDieZeileMittendrinGefaltetIst(): void
    {
        // 🎾 = F0 9F 8E BE; die Faltung trennt das Emoji nach dem zweiten Byte.
        $ics = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:e\r\nDTSTART;TZID=Europe/Berlin:20261201T180000\r\n"
            . "SUMMARY:\u{1F3BE} Tennis im Verein\r\n"
            . "LOCATION:Musterstra\u{DF}e \xF0\x9F\r\n \x8E\xBE\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
        $ev = ical_lese($ics, new DateTimeZone(TEST_ZEITZONE));
        $this->assertSame(["18:00 \u{1F3BE} Tennis im Verein"], self::am('2026-12-01', $ev));
    }

    public function testUtcZeitUndAbgesagterEinzeltermin(): void
    {
        $ics = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:s\nDTSTART:20261201T090000Z\nRRULE:FREQ=DAILY\nSUMMARY:Täglich\nEND:VEVENT\n"
            . "BEGIN:VEVENT\nUID:s\nRECURRENCE-ID:20261203T090000Z\nDTSTART:20261203T090000Z\nSTATUS:CANCELLED\n"
            . "SUMMARY:Täglich\nEND:VEVENT\nEND:VCALENDAR\n";
        $ev = ical_lese($ics, new DateTimeZone(TEST_ZEITZONE));
        $this->assertSame(['10:00 Täglich'], self::am('2026-12-02', $ev), '09:00 UTC = 10:00 Winterzeit');
        $this->assertSame([], self::am('2026-12-03', $ev));
    }

    public function testDoppelteTermineAusZweiKalendernNurEinmal(): void
    {
        $config = test_config(['kalender' => [
            dirname(__DIR__) . '/test/test.ics',
            dirname(__DIR__) . '/test/test.ics',
        ]]);
        $k = kalender_laden($config, test_tag('2026-12-01'));
        $this->assertCount(10, $k['termine']);
        $this->assertCount(2, $k['quellen']);
    }

    public function testNichtLesbarerKalenderWirdGemeldet(): void
    {
        $k = kalender_laden(test_config(['kalender' => ['/gibt/es/nicht.ics']]), test_tag('2026-12-01'));
        $this->assertTrue($k['nicht_erreichbar']);
        $this->assertSame([], $k['termine']);
    }

    // Die Beispieldaten sollen an jedem beliebigen Tag etwas zeigen – auch Jahre nach dem Schreiben.
    public function testBeispielkalenderHatAnJedemTagTermine(): void
    {
        $config = test_config(['beispieldaten' => true]);
        $config['kalender'] = [dirname(__DIR__) . '/beispiel/beispiel-kalender.ics'];
        foreach (['2026-06-01', '2027-02-15', '2031-09-01'] as $start) {
            for ($i = 0; $i < 7; $i++) {
                $tag = test_tag($start)->modify("+$i days");
                $k = kalender_laden($config, $tag);
                $this->assertNotEmpty($k['termine'], 'keine Beispieltermine am ' . $tag->format('Y-m-d'));
            }
        }
    }
}
