<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Services\WebSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_falls_back_to_duckduckgo_when_gemini_fails(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'unavailable']], 503),
            'api.duckduckgo.com/*' => Http::response([
                'Heading' => 'Harbor Coffee',
                'AbstractText' => 'A cafe in Austin.',
                'AbstractURL' => 'https://example.com',
                'RelatedTopics' => [],
            ]),
        ]);

        $business = new Business([
            'name' => 'Harbor Coffee',
            'city' => 'Austin',
        ]);

        $result = app(WebSearchService::class)->searchBusiness($business, []);

        $this->assertTrue($result['ok']);
        $this->assertSame('duckduckgo', $result['provider']);
        $this->assertSame('A cafe in Austin.', $result['result']['facts'][0]['fact']);
    }
}
