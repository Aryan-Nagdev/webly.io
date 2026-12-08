<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WebsiteGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_site_uses_https_asset_urls_behind_proxy(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Proxy Cinema',
            'city' => 'Mumbai',
            'status' => 'generated',
            'theme' => ['category' => 'services', 'primary' => '#0f172a'],
        ]);

        $photo = UploadedFile::fake()->create('venue.jpg', 80, 'image/jpeg');
        $this->actingAs($user)->post(route('editor.photos', $business), ['photo' => $photo])->assertRedirect();
        $photoId = $business->photos()->first()->id;

        $business->sections()->create([
            'key' => 'home',
            'title' => 'Home',
            'is_enabled' => true,
            'sort_order' => 0,
            'content_json' => [
                'headline' => 'Proxy Cinema',
                'image_ids' => [$photoId],
            ],
        ]);

        $this->actingAs($user)->post(route('businesses.publish', $business))->assertRedirect();
        $business->refresh();

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo-proxy.trycloudflare.com',
            'Host' => 'demo-proxy.trycloudflare.com',
        ])->get('/sites/' . $business->public_slug);

        $response->assertOk()
            ->assertSee('https://demo-proxy.trycloudflare.com/css/site.css', false)
            ->assertSee('https://demo-proxy.trycloudflare.com/storage/published/' . $business->public_slug, false);
    }

    public function test_generator_consolidates_redundant_and_empty_sections(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'needs_user_input' => false,
                        'questions' => [],
                        'business_summary' => 'Modern cinema venue in Mumbai.',
                        'business_category' => 'services',
                        'verified_facts' => ['name' => 'CinePlex', 'city' => 'Mumbai'],
                        'omitted_unverified' => [],
                        'theme' => ['category' => 'services', 'primary' => '#0f172a'],
                        'sections' => [
                            ['key' => 'home', 'enabled' => true, 'title' => 'Home', 'headline' => 'CinePlex', 'body' => '<p>IMAX Cinema</p>'],
                            ['key' => 'about', 'enabled' => true, 'title' => 'About', 'headline' => 'About CinePlex', 'body' => '<p>Open since 2024.</p>'],
                            ['key' => 'services', 'enabled' => true, 'title' => 'Experiences', 'headline' => 'Auditoriums', 'items' => [['title' => '4K Laser', 'description' => 'Large screen']]],
                            ['key' => 'products', 'enabled' => true, 'title' => 'Seating', 'headline' => 'Seats', 'items' => [['title' => 'Royal Recliner', 'price' => '₹650']]],
                            ['key' => 'why_choose_us', 'enabled' => true, 'title' => 'Why Us', 'headline' => 'Highlights', 'items' => [['title' => 'Dolby Sound', 'description' => 'Immersive audio']]],
                            ['key' => 'gallery', 'enabled' => true, 'title' => 'Gallery', 'headline' => 'Gallery', 'image_ids' => [], 'body' => '', 'items' => []],
                            ['key' => 'faqs', 'enabled' => true, 'title' => 'FAQs', 'headline' => 'FAQs', 'items' => []],
                            ['key' => 'location', 'enabled' => true, 'title' => 'Visit Us', 'address' => 'Wadala, Mumbai', 'hours' => '9 AM - 11 PM'],
                            ['key' => 'contact', 'enabled' => true, 'title' => 'Contact', 'headline' => 'Contact Us', 'phone' => '+91 22 4000 1000'],
                        ],
                    ])]]],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'CinePlex',
            'city' => 'Mumbai',
            'status' => 'collected',
            'collected_information' => ['provided' => ['name' => 'CinePlex']],
        ]);

        app(WebsiteGenerator::class)->generate($business, true);
        $business->refresh();

        $keys = $business->sections()->where('is_enabled', true)->pluck('key')->all();
        $this->assertNotContains('gallery', $keys);
        $this->assertNotContains('faqs', $keys);
        $this->assertNotContains('location', $keys);

        $contact = $business->sections()->where('key', 'contact')->first();
        $this->assertSame('Wadala, Mumbai', $contact->content('address'));
        $this->assertSame('9 AM - 11 PM', $contact->content('hours'));
    }

    public function test_drag_and_drop_section_reorder_and_add_preserves_theme(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Studio Nova',
            'status' => 'generated',
            'theme' => ['primary' => '#b91c1c', 'secondary' => '#1c1917', 'accent' => '#d97706'],
        ]);

        $home = $business->sections()->create(['key' => 'home', 'title' => 'Home', 'is_enabled' => true, 'sort_order' => 0, 'content_json' => ['headline' => 'Nova']]);
        $about = $business->sections()->create(['key' => 'about', 'title' => 'About', 'is_enabled' => true, 'sort_order' => 1, 'content_json' => ['headline' => 'About Nova']]);
        $contact = $business->sections()->create(['key' => 'contact', 'title' => 'Contact', 'is_enabled' => true, 'sort_order' => 2, 'content_json' => ['headline' => 'Contact Nova']]);

        // Reorder via JSON endpoint (simulates drag-and-drop drop event)
        $this->actingAs($user)
            ->putJson(route('editor.sections.reorder', $business), [
                'order' => [$home->id, $contact->id, $about->id],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $orderedKeys = $business->sections()->pluck('key')->all();
        $this->assertSame(['home', 'contact', 'about'], $orderedKeys);

        // Adding a new section preserves theme
        $this->actingAs($user)
            ->post(route('editor.sections.store', $business), [
                'key' => 'testimonials',
                'title' => 'Client Reviews',
            ])
            ->assertRedirect();

        $business->refresh();
        $this->assertSame('#b91c1c', $business->theme['primary']);
        $this->assertDatabaseHas('website_sections', [
            'business_id' => $business->id,
            'key' => 'testimonials',
            'is_enabled' => true,
        ]);
    }

    public function test_dashboard_and_website_deletion_removes_everything_including_public_url(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $business = $owner->businesses()->create([
            'name' => 'Temp Bistro',
            'city' => 'Pune',
            'status' => 'generated',
            'theme' => ['category' => 'restaurant', 'primary' => '#b91c1c'],
        ]);

        $photo = UploadedFile::fake()->create('dish.jpg', 80, 'image/jpeg');
        $this->actingAs($owner)->post(route('editor.photos', $business), ['photo' => $photo])->assertRedirect();
        $fileRecord = $business->photos()->first();

        $business->sections()->create([
            'key' => 'home',
            'title' => 'Home',
            'is_enabled' => true,
            'sort_order' => 0,
            'content_json' => ['headline' => 'Temp Bistro', 'image_ids' => [$fileRecord->id]],
        ]);

        $this->actingAs($owner)->post(route('businesses.publish', $business))->assertRedirect();
        $business->refresh();
        $slug = $business->public_slug;
        $publicFilePath = $business->photos()->first()->public_path;

        // Dashboard renders hero, templates, live examples, and delete trigger
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Build Your Website in Minutes')
            ->assertSee('Example Websites to Explore')
            ->assertSee('Website Styles &amp; Industry Templates', false)
            ->assertSee('openDeleteWebsiteModal', false);

        // Public URL is initially accessible
        $this->get('/sites/' . $slug)->assertOk()->assertSee('Temp Bistro');
        Storage::disk('public')->assertExists($publicFilePath);

        // Unauthorized user cannot delete website
        $this->actingAs($otherUser)
            ->delete(route('businesses.destroy', $business))
            ->assertForbidden();
        $this->assertDatabaseHas('businesses', ['id' => $business->id]);

        // Owner deletes website cleanly
        $this->actingAs($owner)
            ->delete(route('businesses.destroy', $business))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('businesses', ['id' => $business->id]);
        $this->assertDatabaseMissing('website_sections', ['business_id' => $business->id]);
        $this->assertDatabaseMissing('published_sites', ['slug' => $slug]);
        $this->assertDatabaseMissing('business_files', ['business_id' => $business->id]);
        Storage::disk('local')->assertMissing($fileRecord->path);
        Storage::disk('public')->assertMissing($publicFilePath);

        // Public URLs now return 404
        $this->get('/sites/' . $slug)->assertNotFound();
        $this->get('/s/' . $slug)->assertNotFound();
    }

    public function test_selected_template_is_strictly_applied_and_generation_does_not_block(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'needs_user_input' => true,
                        'questions' => [['field' => 'phone', 'question' => 'Phone?']],
                        'business_summary' => 'Developer training platform.',
                        'business_category' => 'general',
                        'verified_facts' => ['name' => 'Harry Academy', 'city' => 'Mumbai'],
                        'theme' => [
                            'category' => 'general',
                            'layout' => 'modern-split',
                            'primary' => '#000000',
                            'font_heading' => 'Inter',
                        ],
                        'sections' => [
                            ['key' => 'home', 'enabled' => true, 'title' => 'Home', 'headline' => 'Harry Academy', 'body' => '<p>Learn coding.</p>'],
                            ['key' => 'contact', 'enabled' => true, 'title' => 'Contact', 'headline' => 'Contact Us'],
                        ],
                    ])]]],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Harry Academy',
            'city' => 'Mumbai',
            'selected_template' => 'saas-dark',
            'status' => 'collected',
            'collected_information' => ['provided' => ['name' => 'Harry Academy']],
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('editor.show', $business));

        $business->refresh();
        $this->assertSame('generated', $business->status);
        $this->assertSame('saas-dark', $business->theme['layout']);
        $this->assertSame('#6366f1', $business->theme['primary']);
        $this->assertSame('Space Grotesk', $business->theme['font_heading']);
        $this->assertGreaterThanOrEqual(2, $business->sections()->count());
    }

    public function test_login_handles_stale_business_intended_url_and_missing_business_redirects_to_dashboard(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com', 'password' => bcrypt('password123')]);

        // Visiting missing business while logged out sets intended URL -> login should not 404
        $this->get('/businesses/999')->assertRedirect('/login');
        $this->post('/login', [
            'email' => '  OWNER@example.com ',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        // Visiting missing business while logged in redirects cleanly to dashboard
        $this->actingAs($user)
            ->get('/businesses/999')
            ->assertRedirect(route('dashboard'));
    }

    public function test_uploaded_document_content_is_included_in_generation_prompt_and_dashboard_uses_netlify_url(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $capturedPrompt = '';
        Http::fake(function ($request) use (&$capturedPrompt) {
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                $capturedPrompt = $request->body();

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'needs_user_input' => false,
                            'questions' => [],
                            'business_summary' => 'Orbital launch startup.',
                            'business_category' => 'services',
                            'verified_facts' => ['name' => 'Skyroot Aero'],
                            'sections' => [
                                ['key' => 'home', 'enabled' => true, 'title' => 'Home', 'headline' => 'Skyroot Aero', 'body' => '<p>Vikram-1 launch services.</p>'],
                                ['key' => 'contact', 'enabled' => true, 'title' => 'Contact', 'headline' => 'Contact'],
                            ],
                        ])]]],
                    ]],
                ]);
            }

            return Http::response(['results' => []], 200);
        });

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Skyroot Aero',
            'status' => 'published',
            'public_slug' => 'skyroot-aero',
            'published_url' => 'https://skyroot-aero-1234.netlify.app',
            'published_at' => now(),
            'collected_information' => ['provided' => ['name' => 'Skyroot Aero']],
        ]);

        Storage::disk('local')->put('businesses/'.$business->id.'/price_list/specs.txt', 'Vikram-1 Orbital Rocket Payload 480kg');
        $business->files()->create([
            'category' => 'price_list',
            'original_name' => 'specs.txt',
            'disk' => 'local',
            'path' => 'businesses/'.$business->id.'/price_list/specs.txt',
            'mime' => 'text/plain',
            'size' => 38,
            'extraction_status' => 'pending',
        ]);

        app(WebsiteGenerator::class)->generate($business);

        $this->assertStringContainsString('Vikram-1 Orbital Rocket Payload 480kg', $capturedPrompt);
        $this->assertSame(0, $business->photos()->count());
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('https://skyroot-aero-1234.netlify.app', false);

        // Ensure rendering a site with zero confirmed photos renders no fake <img> tags
        $this->actingAs($user)
            ->get(route('editor.preview', $business))
            ->assertOk()
            ->assertDontSee('<img src=', false);
    }

    public function test_stock_image_verification_accepts_matching_images_and_rejects_mismatched_ones(): void
    {
        Storage::fake('local');

        $makePng = function (int $w, int $h, int $r, int $g, int $b): string {
            $chunk = function (string $type, string $data): string {
                return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
            };
            $ihdr = pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0);
            $raw = '';
            $row = "\x00" . str_repeat(chr($r) . chr($g) . chr($b), $w);
            for ($y = 0; $y < $h; $y++) {
                $raw .= $row;
            }
            $idat = gzcompress($raw, 1);
            $padding = $chunk('tEXt', "Comment\x00" . str_repeat('X', 3200));

            return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $ihdr) . $padding . $chunk('IDAT', $idat) . $chunk('IEND', '');
        };

        $validJpegBytes = $makePng(420, 280, 20, 40, 90);
        $validJpegBytes2 = $makePng(440, 280, 180, 60, 20);

        $visionCalls = 0;

        Http::fake(function ($request) use ($validJpegBytes, $validJpegBytes2, &$visionCalls) {
            $url = $request->url();

            if (str_contains($url, 'api.openverse.org')) {
                return Http::response([
                    'results' => [
                        ['url' => 'https://cdn.example.com/corrupt-html.jpg', 'title' => 'Broken HTML page', 'width' => 1200],
                        ['url' => 'https://cdn.example.com/random-teacher.jpg', 'title' => 'Lecture hall', 'width' => 1200],
                        ['url' => 'https://cdn.example.com/rocket-launch.jpg', 'title' => 'Orbital rocket launch', 'width' => 1200],
                        ['url' => 'https://cdn.example.com/rocket-launch-dup.jpg', 'title' => 'Duplicate launch', 'width' => 1200],
                    ],
                ], 200);
            }

            if (str_contains($url, 'commons.wikimedia.org') || str_contains($url, 'en.wikipedia.org')) {
                return Http::response(['query' => ['pages' => []]], 200);
            }

            if (str_contains($url, 'corrupt-html.jpg')) {
                return Http::response('<html><body>Access Denied</body></html>', 200, ['Content-Type' => 'image/jpeg']);
            }

            if (str_contains($url, 'random-teacher.jpg')) {
                return Http::response($validJpegBytes, 200, ['Content-Type' => 'image/png']);
            }

            if (str_contains($url, 'rocket-launch.jpg') || str_contains($url, 'rocket-launch-dup.jpg')) {
                return Http::response($validJpegBytes2, 200, ['Content-Type' => 'image/png']);
            }

            if (str_contains($url, 'generativelanguage.googleapis.com')) {
                $body = $request->body();
                if (str_contains($body, 'stock photo search queries')) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [['text' => json_encode(['queries' => ['SpaceX rocket launch']])]]],
                        ]],
                    ]);
                }

                // Batch verification response (0 = teacher -> reject, 1 = rocket -> accept)
                if (str_contains($body, 'verdicts')) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [['text' => json_encode([
                                'verdicts' => [
                                    ['index' => 0, 'verified_match' => false, 'reason' => 'Unrelated classroom teacher portrait'],
                                    ['index' => 1, 'verified_match' => true, 'reason' => 'Matches aerospace company', 'description' => 'Orbital rocket launch pad', 'recommended_section' => 'hero'],
                                ],
                            ])]]],
                        ]],
                    ]);
                }

                $visionCalls++;
                $verdict = $visionCalls === 1
                    ? ['verified_match' => false, 'reason' => 'Unrelated classroom teacher portrait']
                    : ['verified_match' => true, 'reason' => 'Matches aerospace company', 'description' => 'Orbital rocket launch pad', 'recommended_section' => 'hero'];

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode($verdict)]]],
                    ]],
                ]);
            }

            return Http::response('', 404);
        });

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'SpaceX',
            'notes' => 'Orbital rockets and spacecraft.',
            'selected_template' => 'education-academy',
            'status' => 'collected',
        ]);

        $added = app(\App\Services\StockImageService::class)->autoPopulateVerifiedForBusiness($business, 4, true);

        // Corrupt HTML rejected, duplicate bytes deduplicated, teacher rejected, only 1 valid verified rocket saved
        $this->assertSame(1, $added);
        $this->assertSame(1, $business->photos()->count());
        $saved = $business->photos()->first();
        $this->assertStringContainsString('Orbital rocket launch pad', $saved->extracted_text);
        $this->assertStringNotContainsString('teacher', strtolower($saved->extracted_text));

        // Public mode never leaks auth-protected /files/{id} URL when public_path is missing; uses verified source_url instead
        $this->actingAs($user);
        $publicUrl = business_image_url($saved, 'public');
        $this->assertSame('https://cdn.example.com/rocket-launch.jpg', $publicUrl);
        $this->assertStringNotContainsString('/files/', (string) $publicUrl);
    }
}
