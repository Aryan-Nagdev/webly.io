<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Throwable;

class PdfExtractor
{
    public function extract(string $absolutePath): array
    {
        if (! file_exists($absolutePath) || ! is_file($absolutePath)) {
            return [
                'ok' => false,
                'text' => '',
                'error' => 'PDF file could not be read from disk.',
            ];
        }

        try {
            $parser = new Parser;
            $pdf = $parser->parseFile($absolutePath);
            $text = trim(preg_replace("/[ \t]+/", ' ', $pdf->getText()) ?? '');
            $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

            if ($text === '') {
                return [
                    'ok' => false,
                    'text' => '',
                    'error' => 'No extractable text was found in this PDF (it may be a scanned image).',
                ];
            }

            return [
                'ok' => true,
                'text' => mb_substr($text, 0, 20000),
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'text' => '',
                'error' => 'Could not parse the PDF: '.$e->getMessage(),
            ];
        }
    }
}
