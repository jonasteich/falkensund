<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Calendar;

/**
 * RFC 5545 calendar file for a single event.
 */
final readonly class IcsBuilder
{
    /**
     * @param array<string, mixed> $event
     */
    public function build(array $event, string $siteIdentifier, string $location = '', string $url = ''): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Stadtwerke Falkensund//Veranstaltungen//DE',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-' . (int)$event['uid'] . '@' . $siteIdentifier,
            'DTSTAMP:' . $this->utc((int)$event['tstamp']),
            'DTSTART:' . $this->utc((int)$event['starts_at']),
            'DTEND:' . $this->utc((int)$event['ends_at']),
            'SUMMARY:' . $this->escape((string)$event['title']),
            'DESCRIPTION:' . $this->escape((string)$event['teaser']),
            'STATUS:' . ($event['state'] === 'cancelled' ? 'CANCELLED' : 'CONFIRMED'),
        ];
        if ($location !== '') {
            $lines[] = 'LOCATION:' . $this->escape($location);
        }
        if ($url !== '') {
            $lines[] = 'URL:' . $url;
        }
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';
        return implode("\r\n", array_map($this->fold(...), $lines)) . "\r\n";
    }

    private function utc(int $timestamp): string
    {
        return gmdate('Ymd\THis\Z', $timestamp);
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\\;', '\\,', '\\n', '\\n'], $text);
    }

    /**
     * Lines are limited to 75 octets, multi-byte characters must not be torn apart.
     */
    private function fold(string $line): string
    {
        $folded = '';
        while (strlen($line) > 73) {
            $chunk = mb_strcut($line, 0, 73, 'UTF-8');
            $folded .= $chunk . "\r\n ";
            $line = substr($line, strlen($chunk));
        }
        return $folded . $line;
    }
}
