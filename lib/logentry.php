<?php

namespace X\Module;

final class LogEntry
{
    private const TONES = [
        'emergency' => 'error', 'alert' => 'error', 'critical' => 'error', 'error' => 'error',
        'fatal' => 'error', 'warning' => 'warning', 'warn' => 'warning', 'notice' => 'info',
        'info' => 'info', 'debug' => 'debug', 'trace' => 'debug', 'success' => 'success',
    ];

    /** Разбирает JSON Lines и текстовые записи с префиксом уровня. */
    public static function parse (string $Line): array
    {
        $Time = '';
        $Level = '';
        $Message = $Line;
        $Details = '';
        $record = str_starts_with(ltrim($Line), '{') ? json_decode($Line, false, 64, JSON_BIGINT_AS_STRING) : null;
        if ($record instanceof \stdClass) {
            foreach (['ts', 'timestamp', 'datetime'] as $Key) {
                if (isset($record->$Key) && is_string($record->$Key)) {
                    $Time = $record->$Key;
                    unset($record->$Key);
                    break;
                }
            }
            if (isset($record->level) && is_string($record->level)) {
                $Level = $record->level;
                unset($record->level);
            }
            $Message = '';
            foreach (['message', 'event', 'msg'] as $Key) {
                if (isset($record->$Key) && is_string($record->$Key) && $record->$Key !== '') {
                    $Message = $record->$Key;
                    unset($record->$Key);
                    break;
                }
            }
            if ((array)$record !== []) {
                $Details = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($Details === false) {
                    $Details = $Line;
                }
            }
            if ($Message === '' && $Details === '' && $Level === '' && $Time === '') {
                $Message = $Line;
            }
        } else {
            $Prefix = '/^(?:\[?((?:\d{4}-\d{2}-\d{2}|\d{2}\.\d{2}\.\d{4})[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?)\]?\s*)?/';
            preg_match($Prefix, $Line, $lstTime);
            $Time = $lstTime[1] ?? '';
            $Message = substr($Line, strlen($lstTime[0]));
            $Pattern = '/^\[?('.implode('|', array_keys(self::TONES)).')(?=\]|:|\s|$)\]?[:\s]*/i';
            if (preg_match($Pattern, $Message, $lstLevel)) {
                $Level = $lstLevel[1];
                $Message = substr($Message, strlen($lstLevel[0]));
            }
        }

        // Сохраняем точность времени и явно показываем часовой пояс исходной записи.
        $Time = preg_replace('/^(\d{4})-(\d{2})-(\d{2})T([\d:.]+)Z$/', '$3.$2.$1 $4 UTC', $Time);
        return [
            'TIME' => $Time, 'LEVEL' => strtoupper($Level), 'TONE' => self::TONES[strtolower($Level)] ?? 'neutral',
            'MESSAGE' => $Message, 'DETAILS' => $Details,
        ];
    }
}
