<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_requires_at_least_one_input(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('businesses.store'), [])
            ->assertSessionHasErrors('name');
    }

    public function test_full_workflow_collect_generate_edit_publish(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                $body = $request->body();
                if (str_contains($body, 'Regenerate ONLY')) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [['text' => json_encode([
                                'section' => [
                                    'key' => 'home',
                                    'enabled' => true,
                                    'title' => 'Home',
                                    'headline' => 'Regenerated home',
                                    'body' => '<p>New home copy</p>',
                                ],
                            ])]]],
                        ]],
                    ]);
                }

                $payload = json_encode([
                    'needs_user_input' => false,
                    'questions' => [],
                    'business_summary' => 'A cafe in Austin that serves coffee.',
                    'verified_facts' => ['name' => 'Harbor Coffee', 'city' => 'Austin'],
                    'omitted_unverified' => ['phone'],
                    'theme' => [
                        'primary' => '#0f766e',
                        'secondary' => '#111827',
                        'accent' => '#f59e0b',
                        'background' => '#f8fafc',
                        'text' => '#111827',
                    ],
                    'sections' => [
                        [
                            'key' => 'home',
                            'enabled' => true,
                            'title' => 'Home',
                            'headline' => 'Harbor Coffee',
                            'subheadline' => 'Austin',
                            'body' => '<p>Coffee roasted in Austin.</p>',
                            'items' => [],
                            'image_ids' => [],
                            'cta_text' => 'Visit',
                        ],
                        [
                            'key' => 'about',
                            'enabled' => true,
                            'title' => 'About',
                            'headline' => 'About',
                            'body' => '<p>A neighborhood cafe.</p>',
                            'items' => [],
                            'image_ids' => [],
                        ],
                        [
                            'key' => 'contact',
                            'enabled' => true,
                            'title' => 'Contact',
                            'headline' => 'Contact',
                            'body' => '',
                            'items' => [],
                            'image_ids' => [],
                            'address' => 'Austin',
                        ],
                    ],
                    'found' => true,
                    'facts' => [['fact' => 'Cafe in Austin', 'source_url' => 'https://example.com', 'confidence' => 'medium']],
                ]);

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => $payload]]],
                    ]],
                ]);
            }

            return Http::response('<html><title>Harbor Coffee</title><body>Coffee shop in Austin</body></html>', 200);
        });

        $user = User::factory()->create();

        $photo = UploadedFile::fake()->create('storefront.jpg', 120, 'image/jpeg');

        $this->actingAs($user)
            ->post(route('businesses.store'), [
                'name' => 'Harbor Coffee',
                'city' => 'Austin',
                'website_url' => 'https://example.com',
                'photos' => [$photo],
            ])
            ->assertRedirect();

        $business = $user->businesses()->first();
        $this->assertNotNull($business);
        $this->assertSame(1, $business->files()->count());

        $this->actingAs($user)
            ->post(route('businesses.collect', $business))
            ->assertRedirect(route('businesses.show', $business));

        $business->refresh();
        $this->assertNotEmpty($business->collected_information);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business), ['use_verified_only' => 1])
            ->assertRedirect(route('editor.show', $business));

        $business->refresh();
        $this->assertGreaterThanOrEqual(3, $business->sections()->count());

        $home = $business->sections()->where('key', 'home')->first();
        $this->actingAs($user)
            ->put(route('editor.sections.update', [$business, $home]), [
                'headline' => 'Edited headline',
                'body' => 'Edited body',
                'is_enabled' => 1,
            ])
            ->assertRedirect();

        $home->refresh();
        $this->assertSame('Edited headline', $home->content('headline'));

        $aboutBefore = $business->sections()->where('key', 'about')->first()->content('body');

        $this->actingAs($user)
            ->post(route('editor.sections.regenerate', [$business, $home]))
            ->assertRedirect();

        $home->refresh();
        $this->assertSame('Regenerated home', $home->content('headline'));
        $this->assertSame($aboutBefore, $business->sections()->where('key', 'about')->first()->content('body'));

        $this->actingAs($user)
            ->post(route('businesses.publish', $business))
            ->assertRedirect();

        $business->refresh();
        $this->assertSame('published', $business->status);
        $this->assertNotEmpty($business->public_slug);

        $this->get(route('public.site', $business->public_slug))
            ->assertOk()
            ->assertSee('Regenerated home');

        // Test the new /sites/{slug} route as well
        $this->get('/sites/'.$business->public_slug)
            ->assertOk()
            ->assertSee('Regenerated home');
    }

    public function test_user_can_add_and_remove_sections(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Royal Spice',
            'city' => 'Pune',
            'status' => 'generated',
        ]);

        $home = $business->sections()->create([
            'key' => 'home',
            'title' => 'Home',
            'is_enabled' => true,
            'sort_order' => 0,
            'content_json' => ['headline' => 'Welcome to Royal Spice'],
        ]);

        // Add section
        $this->actingAs($user)
            ->post(route('editor.sections.store', $business), [
                'key' => 'why_choose_us',
                'title' => 'Why Choose Us',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('website_sections', [
            'business_id' => $business->id,
            'key' => 'why_choose_us',
            'title' => 'Why Choose Us',
        ]);

        $newSection = $business->sections()->where('key', 'why_choose_us')->first();

        // Delete section
        $this->actingAs($user)
            ->delete(route('editor.sections.destroy', [$business, $newSection]))
            ->assertRedirect();

        $this->assertDatabaseMissing('website_sections', [
            'id' => $newSection->id,
        ]);
    }

    public function test_published_site_isolates_draft_edits(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Apex Healthcare Clinic',
            'city' => 'Chicago',
            'status' => 'generated',
        ]);

        $home = $business->sections()->create([
            'key' => 'home',
            'title' => 'Home',
            'is_enabled' => true,
            'sort_order' => 0,
            'content_json' => ['headline' => 'Certified Medical Care'],
        ]);

        // Publish
        $this->actingAs($user)
            ->post(route('businesses.publish', $business))
            ->assertRedirect();

        $business->refresh();
        $slug = $business->public_slug;

        // Verify public site shows published content
        $this->get('/sites/'.$slug)
            ->assertOk()
            ->assertSee('Certified Medical Care');

        // Now edit home section in draft without republishing
        $this->actingAs($user)
            ->put(route('editor.sections.update', [$business, $home]), [
                'headline' => 'Unpublished Draft Revision',
                'is_enabled' => 1,
            ])
            ->assertRedirect();

        $home->refresh();
        $this->assertSame('Unpublished Draft Revision', $home->content('headline'));

        // Public site must STILL display the published version, isolating the draft!
        $this->get('/sites/'.$slug)
            ->assertOk()
            ->assertSee('Certified Medical Care')
            ->assertDontSee('Unpublished Draft Revision');

        // Now republish
        $this->actingAs($user)
            ->post(route('businesses.publish', $business))
            ->assertRedirect();

        // Now public site reflects the updated publication
        $this->get('/sites/'.$slug)
            ->assertOk()
            ->assertSee('Unpublished Draft Revision');
    }

    public function test_restaurant_generation_with_menu_prices_and_gallery(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                $payload = json_encode([
                    'needs_user_input' => false,
                    'questions' => [],
                    'business_summary' => 'Royal Spice is an authentic Indian restaurant in Pune serving tandoori dishes.',
                    'business_category' => 'restaurant',
                    'verified_facts' => [
                        'name' => 'Royal Spice Restaurant',
                        'city' => 'Pune',
                        'products' => [
                            ['name' => 'Paneer Tikka', 'price' => '₹250'],
                            ['name' => 'Butter Chicken', 'price' => '₹350'],
                        ],
                    ],
                    'omitted_unverified' => [],
                    'theme' => [
                        'category' => 'restaurant',
                        'primary' => '#b91c1c',
                        'secondary' => '#1c1917',
                        'accent' => '#d97706',
                        'background' => '#fafaf9',
                        'text' => '#1c1917',
                        'font_heading' => 'Playfair Display',
                        'font_body' => 'Manrope',
                        'layout' => 'restaurant-warm',
                    ],
                    'sections' => [
                        [
                            'key' => 'home',
                            'enabled' => true,
                            'title' => 'Home',
                            'headline' => 'Authentic Flavors of India',
                            'subheadline' => 'Pune',
                            'body' => '<p>Welcome to Royal Spice Restaurant in Pune.</p>',
                            'cta_text' => 'View Menu',
                        ],
                        [
                            'key' => 'products',
                            'enabled' => true,
                            'title' => 'Restaurant Menu',
                            'headline' => 'Our Specialties',
                            'subheadline' => 'Crafted with authentic spices',
                            'body' => '<p>Freshly prepared daily.</p>',
                            'items' => [
                                ['title' => 'Paneer Tikka', 'description' => 'Cottage cheese marinated in spices', 'price' => '₹250'],
                                ['title' => 'Butter Chicken', 'description' => 'Tender chicken in rich buttery tomato gravy', 'price' => '₹350'],
                            ],
                        ],
                        [
                            'key' => 'location',
                            'enabled' => true,
                            'title' => 'Find Us',
                            'headline' => 'Visit Royal Spice',
                            'address' => 'FC Road, Pune',
                            'hours' => '11:00 AM - 11:00 PM',
                        ],
                        [
                            'key' => 'contact',
                            'enabled' => true,
                            'title' => 'Contact',
                            'headline' => 'Reserve a Table',
                            'phone' => '+91 20 1234 5678',
                            'email' => 'info@royalspice.example',
                        ],
                    ],
                ]);

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => $payload]]],
                    ]],
                ]);
            }

            return Http::response('', 200);
        });

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Royal Spice Restaurant',
            'city' => 'Pune',
            'status' => 'collected',
            'collected_information' => [
                'provided' => ['name' => 'Royal Spice Restaurant', 'city' => 'Pune'],
                'documents' => [],
                'photos' => [],
            ],
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('editor.show', $business));

        $business->refresh();
        $this->assertSame('generated', $business->status);
        $this->assertSame('#b91c1c', $business->theme['primary']);
        $this->assertSame('Playfair Display', $business->theme['font_heading']);

        $menu = $business->sections()->where('key', 'products')->first();
        $this->assertNotNull($menu);
        $this->assertTrue($menu->is_enabled);
        $this->assertCount(2, $menu->content('items'));
        $this->assertSame('Paneer Tikka', $menu->content('items.0.title'));
        $this->assertSame('₹250', $menu->content('items.0.price'));
        $this->assertSame('Butter Chicken', $menu->content('items.1.title'));
        $this->assertSame('₹350', $menu->content('items.1.price'));

        // Publish and test public render
        $this->actingAs($user)
            ->post(route('businesses.publish', $business))
            ->assertRedirect();

        $business->refresh();
        $this->get('/sites/'.$business->public_slug)
            ->assertOk()
            ->assertSee('Royal Spice Restaurant')
            ->assertSee('Paneer Tikka')
            ->assertSee('₹250')
            ->assertSee('Butter Chicken')
            ->assertSee('₹350')
            ->assertSee('FC Road, Pune');
    }

    public function test_pre_generation_file_uploads_are_stored_and_analyzed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $pdf = UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf');
        $photo = UploadedFile::fake()->create('dining_room.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($user)->post(route('businesses.store'), [
            'name' => 'The Grand Bistro',
            'city' => 'Mumbai',
            'pdfs' => [$pdf],
            'photos' => [$photo],
        ]);

        $response->assertRedirect();

        $business = $user->businesses()->where('name', 'The Grand Bistro')->first();
        $this->assertNotNull($business);
        $this->assertCount(2, $business->files);
        $this->assertTrue($business->files()->where('original_name', 'menu.pdf')->exists());
        $this->assertTrue($business->files()->where('original_name', 'dining_room.jpg')->exists());

        // Show page displays the uploaded files and knowledge review
        $showResponse = $this->actingAs($user)->get(route('businesses.show', $business));
        $showResponse->assertOk()
            ->assertSee('The Grand Bistro')
            ->assertSee('menu.pdf')
            ->assertSee('dining_room.jpg')
            ->assertSee('Generate Custom Website');
    }

    public function test_clean_public_slug_generation_without_random_hash(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Taj Hotel',
            'city' => 'Mumbai',
            'status' => 'draft',
        ]);

        $business->sections()->create([
            'key' => 'home',
            'title' => 'Home',
            'is_enabled' => true,
            'sort_order' => 1,
            'content_json' => ['headline' => 'Welcome to Taj Hotel'],
        ]);

        $this->actingAs($user)->post(route('businesses.publish', $business));

        $business->refresh();
        // Slug should be clean "taj-hotel" without a forced random hash suffix
        $this->assertSame('taj-hotel', $business->public_slug);
        $this->assertStringEndsWith('/sites/taj-hotel', $business->published_url);
    }

    public function test_hotel_website_generation_with_rooms_and_amenities(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'needs_user_input' => false,
                        'questions' => [],
                        'business_summary' => 'Taj Hotel is an iconic luxury 5-star hotel in Mumbai.',
                        'business_category' => 'hotel',
                        'verified_facts' => [
                            'name' => 'Taj Hotel',
                            'city' => 'Mumbai',
                            'address' => 'Colaba, Mumbai',
                            'phone' => '+91 22 6665 3366',
                        ],
                        'omitted_unverified' => [],
                        'theme' => [
                            'category' => 'hotel',
                            'primary' => '#0f172a',
                            'secondary' => '#b45309',
                            'accent' => '#d97706',
                            'background' => '#fafaf9',
                            'text' => '#0f172a',
                            'font_heading' => 'Cinzel',
                            'font_body' => 'Manrope',
                            'layout' => 'hotel-luxury',
                        ],
                        'sections' => [
                            [
                                'key' => 'home',
                                'enabled' => true,
                                'title' => 'Home',
                                'headline' => 'Taj Hotel Mumbai',
                                'subheadline' => 'Legendary Luxury Beside the Gateway of India',
                                'body' => '<p>Experience timeless hospitality since 1903.</p>',
                                'items' => [],
                                'image_ids' => [],
                                'cta_text' => 'Reserve a Room',
                            ],
                            [
                                'key' => 'rooms',
                                'enabled' => true,
                                'title' => 'Rooms & Suites',
                                'headline' => 'Rooms & Luxury Suites',
                                'subheadline' => 'Thoughtfully curated heritage accommodations',
                                'body' => '',
                                'items' => [
                                    [
                                        'title' => 'Grand Luxury Palace Room',
                                        'description' => 'City view, King bed, Italian marble bathroom, personalized butler service.',
                                        'price' => '₹18,500 / night',
                                    ],
                                    [
                                        'title' => 'Tata Presidential Suite',
                                        'description' => 'Panoramic Arabian Sea view, master bedroom, private dining salon.',
                                        'price' => '₹85,000 / night',
                                    ],
                                ],
                                'image_ids' => [],
                            ],
                            [
                                'key' => 'facilities',
                                'enabled' => true,
                                'title' => 'Amenities & Facilities',
                                'headline' => 'World-Class Amenities',
                                'subheadline' => '',
                                'body' => '',
                                'items' => [
                                    ['title' => 'Jiva Wellness Spa', 'description' => 'Ayurvedic treatments & therapies.'],
                                    ['title' => 'Outdoor Swimming Pool', 'description' => 'Temperature-controlled lap pool.'],
                                    ['title' => 'Fine Dining Restaurants', 'description' => '9 award-winning culinary venues.'],
                                ],
                                'image_ids' => [],
                            ],
                            [
                                'key' => 'contact',
                                'enabled' => true,
                                'title' => 'Contact',
                                'headline' => 'Concierge & Reservations',
                                'subheadline' => '',
                                'body' => '',
                                'phone' => '+91 22 6665 3366',
                                'address' => 'Colaba, Mumbai, Maharashtra 400001',
                                'email' => 'reservations@tajhotel.example.com',
                            ],
                        ],
                    ])]]],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $business = $user->businesses()->create([
            'name' => 'Taj Hotel',
            'city' => 'Mumbai',
            'status' => 'draft',
        ]);

        $generator = app(\App\Services\WebsiteGenerator::class);
        $generator->generate($business, true);

        $business->refresh();
        $this->assertSame('hotel', $business->theme['category']);
        $this->assertSame('hotel-luxury', $business->theme['layout']);

        $rooms = $business->sections()->where('key', 'rooms')->first();
        $this->assertNotNull($rooms);
        $this->assertTrue($rooms->is_enabled);
        $this->assertSame('Grand Luxury Palace Room', $rooms->content('items.0.title'));
        $this->assertSame('₹18,500 / night', $rooms->content('items.0.price'));

        // Publish and render public site
        $publisher = app(\App\Services\PublishService::class);
        $published = $publisher->publish($business);

        $this->get('/sites/'.$published->slug)
            ->assertOk()
            ->assertSee('Taj Hotel Mumbai')
            ->assertSee('Grand Luxury Palace Room')
            ->assertSee('₹18,500 / night')
            ->assertSee('Jiva Wellness Spa')
            ->assertSee('+91 22 6665 3366');
    }
}
