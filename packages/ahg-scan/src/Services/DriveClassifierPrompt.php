<?php

/**
 * DriveClassifierPrompt - builds the classifier's question for one file on a
 * shared drive and reads its answer (heratio#1833, item 3).
 *
 * The question carries the path, name, format, dates and the start of the
 * text, plus the lists the answer must choose from: document types
 * (page_document_type, shared with the page classifier, heratio#1584), the
 * file plan entries and the retention classes from records management, and
 * the access levels. The answer is one JSON object; any value not on its list
 * is dropped, so a model cannot invent a file plan code.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Services;

use Symfony\Component\Process\Process;

class DriveClassifierPrompt
{
    /** Characters of document text sent with each question. */
    public const TEXT_CHARS = 1500;

    private const TEXT_EXTENSIONS = ['txt', 'md', 'csv', 'htm', 'html', 'xml', 'json', 'rtf'];

    /**
     * @param array{types: array<string,string>, fileplan: array<int,string>, classes: array<int,string>, access: array<string,string>} $lists
     */
    public static function build(object $item, string $text, array $lists): string
    {
        $q = [
            'You propose how one file from an organisation\'s shared drive should be filed in its records system.',
            'Answer with one JSON object and nothing else, with these keys:',
            '"record_type": one code from DOCUMENT TYPES;',
        ];
        if ($lists['fileplan']) {
            $q[] = '"fileplan": one code from FILE PLAN, or null if none fits;';
        }
        if ($lists['classes']) {
            $q[] = '"retention": one code from RETENTION CLASSES, or null if none fits;';
        }
        $q[] = '"access": one code from ACCESS;';
        $q[] = '"confidence": a number from 0 to 1 for how sure you are;';
        $q[] = '"reason": one short sentence naming what in the path, name or text decided it.';
        $q[] = '';
        $q[] = 'DOCUMENT TYPES:'.self::list($lists['types']);
        if ($lists['fileplan']) {
            $q[] = 'FILE PLAN:'.self::list($lists['fileplan']);
        }
        if ($lists['classes']) {
            $q[] = 'RETENTION CLASSES:'.self::list($lists['classes']);
        }
        $q[] = 'ACCESS:'.self::list($lists['access']);
        $q[] = '';
        $q[] = 'FILE';
        $q[] = 'Path: '.$item->path;
        $format = trim(($item->format_name ?: '').' '.($item->mime ? '('.$item->mime.')' : ''));
        $q[] = 'Format: '.($format !== '' ? $format : 'unknown');
        $q[] = 'Modified: '.($item->mtime ?: 'unknown');
        $q[] = 'Size: '.(int) $item->size.' bytes';
        $q[] = 'Start of text: '.($text !== '' ? $text : '(no text could be read)');

        return implode("\n", $q);
    }

    /** One line per code: "code - label". */
    private static function list(array $codes): string
    {
        return "\n".implode("\n", array_map(fn ($c, $l) => "{$c} - {$l}", array_keys($codes), $codes));
    }

    /**
     * Read the answer. Returns null when no JSON object can be found; values
     * not on their list come back as null.
     *
     * @return array{record_type:?string, fileplan:?string, retention:?string, access:?string, confidence:?float, reason:string}|null
     */
    public static function parse(?string $answer, array $lists): ?array
    {
        $answer = trim((string) preg_replace('/<think>.*?(<\/think>|$)/s', '', (string) $answer));
        if (! preg_match('/\{.*\}/s', $answer, $m)) {
            return null;
        }
        $data = json_decode($m[0], true);
        if (! is_array($data)) {
            return null;
        }
        $pick = function (string $key, array $allowed) use ($data): ?string {
            $v = isset($data[$key]) && is_scalar($data[$key]) ? trim((string) $data[$key]) : '';

            return $v !== '' && array_key_exists($v, $allowed) ? $v : null;
        };
        $confidence = isset($data['confidence']) && is_numeric($data['confidence']) ? max(0.0, min(1.0, (float) $data['confidence'])) : null;

        return [
            'record_type' => $pick('record_type', $lists['types']),
            'fileplan' => $pick('fileplan', $lists['fileplan']),
            'retention' => $pick('retention', $lists['classes']),
            'access' => $pick('access', $lists['access']),
            'confidence' => $confidence,
            'reason' => mb_substr(trim((string) ($data['reason'] ?? '')), 0, 200),
        ];
    }

    /** The first characters of a text or PDF file; '' for anything else. */
    public static function text(string $file, string $extension): string
    {
        $extension = strtolower($extension);
        $text = '';
        if ($extension === 'pdf') {
            $p = new Process(['pdftotext', '-l', '2', '-q', '-enc', 'UTF-8', $file, '-']);
            $p->setTimeout(20);
            $p->run();
            $text = $p->isSuccessful() ? $p->getOutput() : '';
        } elseif (in_array($extension, self::TEXT_EXTENSIONS, true) && is_readable($file)) {
            $text = (string) file_get_contents($file, false, null, 0, self::TEXT_CHARS * 4);
            if (in_array($extension, ['htm', 'html', 'xml'], true)) {
                $text = strip_tags($text);
            }
        }
        $text = trim((string) preg_replace('/\s+/u', ' ', mb_convert_encoding($text, 'UTF-8', 'UTF-8')));

        return mb_substr($text, 0, self::TEXT_CHARS);
    }
}
