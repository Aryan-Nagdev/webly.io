<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_rejects_empty_business_payload(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/businesses', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_api_full_workflow_collect_generate_edit_publish(): void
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

            return Http::response('<html><title>Harbor Coffee</title><script type="application/ld+json">{"@type":"LocalBusiness","name":"Harbor Coffee"}</script><body>Coffee shop in Austin</body></html>', 200);
        });

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $photo = UploadedFile::fake()->create('storefront.jpg', 120, 'image/jpeg');

        $create = $this->postJson('/api/businesses', [
            'name' => 'Harbor Coffee',
            'city' => 'Austin',
            'website_url' => 'https://example.com',
            'google_business_url' => 'https://example.com/maps',
            'photos' => [$photo],
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.name', 'Harbor Coffee');

        $businessId = $create->json('data.id');

        $this->postJson('/api/businesses/'.$businessId.'/collect')
            ->assertOk()
            ->assertJsonPath('data.status', 'collected');

        $this->postJson('/api/businesses/'.$businessId.'/generate', ['use_verified_only' => true])
            ->assertOk();

        $website = $this->getJson('/api/businesses/'.$businessId.'/website')->assertOk();
        $home = collect($website->json('data.sections'))->firstWhere('key', 'home');
        $about = collect($website->json('data.sections'))->firstWhere('key', 'about');
        $this->assertNotNull($home);
        $aboutBody = $about['content']['body'] ?? null;

        $this->putJson('/api/businesses/'.$businessId.'/sections/'.$home['id'], [
            'headline' => 'Edited headline',
            'body' => 'Edited body',
            'is_enabled' => true,
        ])->assertOk()->assertJsonPath('data.content.headline', 'Edited headline');

        $this->postJson('/api/businesses/'.$businessId.'/sections/'.$home['id'].'/regenerate')
            ->assertOk()
            ->assertJsonPath('data.content.headline', 'Regenerated home');

        $after = $this->getJson('/api/businesses/'.$businessId.'/website')->assertOk();
        $aboutAfter = collect($after->json('data.sections'))->firstWhere('key', 'about');
        $this->assertSame($aboutBody, $aboutAfter['content']['body'] ?? null);

        $publish = $this->postJson('/api/businesses/'.$businessId.'/publish')->assertOk();
        $slug = $publish->json('data.public_slug');
        $this->assertNotEmpty($slug);

        $this->getJson('/api/public/sites/'.$slug)
            ->assertOk()
            ->assertJsonPath('data.slug', $slug);
    }

    public function test_api_login_issues_token(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'owner@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email']]);
    }

    public function test_api_can_add_and_remove_section(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $business = $user->businesses()->create([
            'name' => 'Metro Clinic',
            'city' => 'New York',
            'status' => 'generated',
        ]);

        $createRes = $this->postJson('/api/businesses/'.$business->id.'/sections', [
            'key' => 'services',
            'title' => 'Clinical Services',
        ])->assertCreated();

        $sectionId = $createRes->json('data.id');
        $this->assertNotNull($sectionId);

        $this->deleteJson('/api/businesses/'.$business->id.'/sections/'.$sectionId)
            ->assertOk();

        $this->assertDatabaseMissing('website_sections', ['id' => $sectionId]);
    }
}
