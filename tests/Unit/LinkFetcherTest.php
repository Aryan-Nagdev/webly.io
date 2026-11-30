<?php

namespace Tests\Unit;

use App\Services\LinkFetcher;
use PHPUnit\Framework\TestCase;

class LinkFetcherTest extends TestCase
{
    public function test_blocks_private_and_local_urls(): void
    {
        $fetcher = new LinkFetcher;

        $this->assertFalse($fetcher->isPublicUrl('http://127.0.0.1/secret'));
        $this->assertFalse($fetcher->isPublicUrl('http://localhost/admin'));
        $this->assertFalse($fetcher->isPublicUrl('http://192.168.1.10/'));
        $this->assertFalse($fetcher->isPublicUrl('file:///etc/passwd'));
        $this->assertTrue($fetcher->isPublicUrl('https://example.com/about'));
    }
}
