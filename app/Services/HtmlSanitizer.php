<?php

namespace App\Services;

class HtmlSanitizer
{
    public function clean(?string $html): string
    {
        $html = (string) $html;
        $allowed = '<p><br><ul><ol><li><strong><em><b><i><a><h2><h3><h4><span>';
        $html = strip_tags($html, $allowed);
        $html = preg_replace('/on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;

        return $html;
    }
}
