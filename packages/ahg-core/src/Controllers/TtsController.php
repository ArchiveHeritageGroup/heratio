<?php

/**
 * TtsController - Controller for Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgCore\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * TTS (Text-to-Speech) API controller.
 *
 * Ported from AtoM ahgCorePlugin/modules/tts/actions/actions.class.php
 * Provides settings retrieval and PDF text extraction for the TTS widget.
 */
class TtsController extends Controller
{
    /**
     * Get TTS settings for a specific sector.
     * GET /tts/settings?sector=archive
     *
     * Returns JSON with enabled state, rate, field configuration, etc.
     */
    public function settings(Request $request)
    {
        $sector = $request->query('sector', 'archive');

        // Get general settings
        $settings = [];
        try {
            $rows = DB::table('ahg_tts_settings')->where('sector', 'all')->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        } catch (\Exception $e) {
            // Table may not exist yet; return sensible defaults
            $settings = [];
        }

        // Get sector-specific fields
        $fieldsToRead = [];
        try {
            $fieldsRow = DB::table('ahg_tts_settings')
                ->where('setting_key', 'fields_to_read')
                ->where('sector', $sector)
                ->first();
            $fieldsToRead = $fieldsRow ? json_decode($fieldsRow->setting_value, true) : [];
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }

        return response()->json([
            'enabled' => ($settings['enabled'] ?? '1') === '1',
            'rate' => floatval($settings['default_rate'] ?? 1.0),
            'readLabels' => ($settings['read_labels'] ?? '1') === '1',
            'keyboardShortcuts' => ($settings['keyboard_shortcuts'] ?? '1') === '1',
            // default_voice + default_pitch (issue #92) - exposed so the
            // front-end TTS init script can apply them at construction time.
            // Empty string + 1.0 are the SpeechSynthesisUtterance defaults.
            'defaultVoice' => (string) ($settings['default_voice'] ?? ''),
            'defaultPitch' => floatval($settings['default_pitch'] ?? 1.0),
            'fieldsToRead' => $fieldsToRead ?: [],
            'sector' => $sector,
        ]);
    }

    /**
     * Extract text from a PDF digital object for TTS playback.
     * GET /tts/pdfText?id=<digital_object_id>
     *
     * Returns JSON with extracted text, page count, character count.
     */
    public function pdfText(Request $request)
    {
        $objectId = (int) $request->query('id');

        if (! $objectId) {
            return response()->json(['success' => false, 'error' => 'Missing object ID']);
        }

        // Get the digital object
        $digitalObject = DB::table('digital_object')->where('id', $objectId)->first();

        // SECURITY: the text of a file is the file. Answer only a viewer who
        // could open the file itself; a refusal looks like a missing object.
        if (! $digitalObject || ! \AhgCore\Services\DigitalObjectAccess::allows($objectId)) {
            return response()->json(['success' => false, 'error' => 'Digital object not found']);
        }

        // Check if it's a PDF
        $mimeType = $digitalObject->mime_type ?? '';
        if ($mimeType !== 'application/pdf') {
            return response()->json(['success' => false, 'error' => 'Not a PDF file']);
        }

        // Resolve the file path
        $filePath = $this->resolveDigitalObjectPath($digitalObject);

        if (! $filePath || ! file_exists($filePath)) {
            return response()->json(['success' => false, 'error' => 'PDF file not found on disk']);
        }

        // Extract text using pdftotext
        $maxPages = min(100, max(1, (int) $request->query('max_pages', 50)));
        $text = $this->extractPdfText($filePath, $maxPages);

        if ($text === false) {
            return response()->json(['success' => false, 'error' => 'Failed to extract text from PDF']);
        }

        // Clean the text
        $text = $this->cleanText($text);

        // Check if text is meaningful
        if (strlen($text) < 50) {
            return response()->json([
                'success' => false,
                'error' => 'This PDF has no readable text. It may be a scanned image that has not been OCR processed.',
                'chars' => strlen($text),
            ]);
        }

        return response()->json([
            'success' => true,
            'text' => $text,
            'pages' => $this->countPages($filePath),
            'chars' => strlen($text),
            'redacted' => false,
        ]);
    }

    /**
     * Resolve the full file path for a digital object.
     */
    private function resolveDigitalObjectPath(object $do): ?string
    {
        $relative = ($do->path ?? '').($do->name ?? '');

        $candidates = [
            public_path($relative),
            rtrim((string) config('heratio.uploads_path'), '/').'/'.ltrim($relative, '/'),
            rtrim((string) config('heratio.storage_path'), '/').'/'.ltrim($relative, '/'),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Extract text from PDF using pdftotext.
     */
    private function extractPdfText(string $filePath, int $maxPages = 50): string|false
    {
        $pdftotext = trim(shell_exec('which pdftotext 2>/dev/null') ?? '');
        if (empty($pdftotext)) {
            return false;
        }

        $escapedPath = escapeshellarg($filePath);
        $cmd = sprintf('%s -l %d -enc UTF-8 -nopgbrk %s -', $pdftotext, $maxPages, $escapedPath);
        $output = shell_exec($cmd.' 2>/dev/null');

        return $output !== null ? $output : false;
    }

    /**
     * Count pages in PDF.
     */
    private function countPages(string $filePath): ?int
    {
        $pdfinfo = trim(shell_exec('which pdfinfo 2>/dev/null') ?? '');
        if (empty($pdfinfo)) {
            return null;
        }

        $escapedPath = escapeshellarg($filePath);
        $output = shell_exec(sprintf('%s %s 2>/dev/null', $pdfinfo, $escapedPath));

        if ($output && preg_match('/Pages:\s*(\d+)/', $output, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Clean extracted text for TTS.
     */
    private function cleanText(string $text): string
    {
        // Remove excessive whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        // Remove control characters except newlines
        $text = preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        // Replace redacted content with spoken word
        $text = $this->removeRedactions($text);

        return trim($text);
    }

    /**
     * Replace redacted/masked content with spoken word "redacted" for accessibility.
     */
    private function removeRedactions(string $text): string
    {
        $patterns = [
            '/\[\w+\s+REDACTED\]/i',
            '/\[REDACTED\]/i',
            '/\[REMOVED\]/i',
            '/\[PII REMOVED\]/i',
            '/\[PII REDACTED\]/i',
            '/\x{2588}+/u',          // Block characters
            '/\*{3,}/',              // Multiple asterisks
            '/X{3,}/',              // Multiple X's
            '/\[\.{3,}\]/',         // [...]
            '/<redacted>.*?<\/redacted>/is',
        ];

        foreach ($patterns as $pattern) {
            $text = preg_replace($pattern, ' redacted ', $text);
        }

        $text = preg_replace('/(\s*redacted\s*)+/', ' redacted ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }
}
