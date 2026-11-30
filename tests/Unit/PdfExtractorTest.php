<?php

namespace Tests\Unit;

use App\Services\PdfExtractor;
use PHPUnit\Framework\TestCase;

class PdfExtractorTest extends TestCase
{
    public function test_missing_file_fails_gracefully(): void
    {
        $result = (new PdfExtractor)->extract(__DIR__.'/does-not-exist.pdf');

        $this->assertFalse($result['ok']);
        $this->assertSame('', $result['text']);
        $this->assertNotEmpty($result['error']);
    }
}
