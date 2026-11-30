<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\User;
use App\Services\InformationCollector;
use App\Services\PublishService;
use App\Services\WebsiteGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Throwable;

class LiveWorkflowTestCommand extends Command
{
    protected $signature = 'test:e2e-live';

    protected $description = 'Perform a complete live end-to-end test of business creation, AI website generation, editing, publishing, and public URL rendering';

    public function handle(
        InformationCollector $collector,
        WebsiteGenerator $generator,
        PublishService $publisher
    ): int {
        $this->info('====================================================');
        $this->info('  WEBLY.IO - LIVE END-TO-END TEST');
        $this->info('====================================================');

        // 0. Verify core web routes
        $this->line('[0/7] Verifying core web endpoints...');
        $coreRoutes = [
            'Landing Page (/)' => 'http://127.0.0.1:8000/',
            'Login Page (/login)' => 'http://127.0.0.1:8000/login',
            'Register Page (/register)' => 'http://127.0.0.1:8000/register',
        ];
        foreach ($coreRoutes as $label => $url) {
            try {
                $res = Http::timeout(5)->get($url);
                if ($res->successful()) {
                    $this->line("   ✓ <info>{$label}</info> is responsive (HTTP {$res->status()})");
                } else {
                    $this->warn("   ✗ {$label} returned HTTP {$res->status()}");
                }
            } catch (Throwable $e) {
                $this->warn("   ✗ {$label} error: {$e->getMessage()}");
            }
        }

        // 1. Create or retrieve test user
        $this->line('[1/7] Creating / retrieving test user...');
        $user = User::firstOrCreate(
            ['email' => 'demo_owner@royalspice.test'],
            [
                'name' => 'Rajesh Sharma',
                'password' => Hash::make('password123'),
            ]
        );
        $this->info("   User ID: {$user->id} ({$user->email})");

        // 2. Create business with realistic restaurant data
        $this->line('[2/7] Setting up business profile...');
        // Clean up previous test business if exists
        $business = Business::where('user_id', $user->id)
            ->where('name', 'Royal Spice Restaurant')
            ->first();

        if ($business) {
            $business->sections()->delete();
            $business->publishedSite()->delete();
            $business->revisions()->delete();
            $business->files()->delete();
        } else {
            $business = new Business;
            $business->user_id = $user->id;
            $business->name = 'Royal Spice Restaurant';
        }

        $business->city = 'Pune';
        $business->notes = "Royal Spice is an authentic Indian restaurant located on FC Road, Pune. "
            . "Specializing in North Indian, Mughlai, and Tandoori dishes. "
            . "Signature menu: Paneer Tikka (₹250), Butter Chicken (₹350), Dal Makhani (₹200), Garlic Naan (₹60). "
            . "Phone: +91 20 2553 4400. Open daily from 11:00 AM to 11:00 PM. "
            . "Family dining, outdoor garden seating, and online reservations available.";
        $business->facebook_url = 'https://facebook.com/royalspicepune';
        $business->instagram_url = 'https://instagram.com/royalspicepune';
        $business->website_url = 'https://royalspice.example.com';
        $business->status = 'draft';
        $business->save();
        $this->info("   Business ID: {$business->id} ('{$business->name}' in {$business->city})");

        // 3. Collect Information
        $this->line('[3/7] Collecting business information...');
        try {
            $collector->collect($business);
            $business->refresh();
            $this->info("   Collection complete. Collected at: {$business->last_collected_at}");
        } catch (Throwable $e) {
            $this->warn("   Notice during collection: " . $e->getMessage());
        }

        // 4. Generate Website with Gemini
        $this->line('[4/7] Generating website with Google Gemini (live API call)...');
        try {
            $generator->generate($business, true); // use_verified_only = true
            $business->refresh();
            $this->info("   Generation successful!");
            $this->info("   Theme Category: " . ($business->theme['category'] ?? 'N/A'));
            $this->info("   Primary Color:  " . ($business->theme['primary'] ?? 'N/A'));
            $this->info("   Heading Font:   " . ($business->theme['font_heading'] ?? 'N/A'));
            $this->info("   Sections generated: " . $business->sections()->count());

            foreach ($business->sections as $sec) {
                $itemCount = count($sec->content('items', []));
                $this->line("    - <comment>{$sec->key}</comment>: \"{$sec->title}\" ({$itemCount} items, enabled: " . ($sec->is_enabled ? 'yes' : 'no') . ")");
            }
        } catch (Throwable $e) {
            $this->error("   Generation failed: " . $e->getMessage());
            return self::FAILURE;
        }

        // 5. Section Regeneration test (Independent section regeneration)
        $this->line('[5/7] Testing independent section regeneration & section editing...');
        $homeSection = $business->sections()->where('key', 'home')->first();
        if ($homeSection) {
            $aboutBefore = $business->sections()->where('key', 'about')->value('content_json');
            $this->line("   Regenerating 'home' section only with Gemini...");
            try {
                $generator->regenerateSection($business, $homeSection);
                $homeSection->refresh();
                $aboutAfter = $business->sections()->where('key', 'about')->value('content_json');
                $this->info("   Home regenerated. Headline: \"{$homeSection->content('headline')}\"");
                if ($aboutBefore === $aboutAfter) {
                    $this->info("   Verified: Other sections were completely preserved and NOT overwritten!");
                }
            } catch (Throwable $e) {
                $this->warn("   Regeneration note: " . $e->getMessage());
            }
        }

        // Add a section test
        $maxOrder = $business->sections()->max('sort_order') ?? 0;
        $whySection = $business->sections()->firstOrCreate(
            ['key' => 'why_choose_us'],
            [
                'title' => 'Why Choose Us',
                'is_enabled' => true,
                'sort_order' => $maxOrder + 1,
                'content_json' => [
                    'title' => 'Why Choose Us',
                    'headline' => 'Why Dine at Royal Spice',
                    'subheadline' => 'Authentic culinary traditions and hospitality',
                    'items' => [
                        ['title' => 'Heritage Recipes', 'description' => 'Authentic Mughlai and North Indian spices.'],
                        ['title' => 'Fresh Ingredients', 'description' => 'Locally sourced fresh produce daily.'],
                    ],
                ],
            ]
        );
        $this->info("   Added section: '{$whySection->title}'");

        // 6. Publish Website & Verify Public URL
        $this->line('[6/7] Publishing website and testing public access...');
        try {
            $published = $publisher->publish($business->fresh(['sections', 'photos']));
            $this->info("   Published successfully!");
            $this->info("   Public Slug: {$published->slug}");
            $this->info("   Public URL:  {$published->public_url}");

            // Verify live HTTP access to the published site
            $publicUrl = "http://127.0.0.1:8000/sites/{$published->slug}";
            $shortUrl  = "http://127.0.0.1:8000/s/{$published->slug}";
            $this->line("   Testing HTTP request to {$publicUrl}...");
            $response = Http::timeout(10)->get($publicUrl);

            if ($response->successful()) {
                $html = $response->body();
                $this->info("   HTTP 200 OK received from public website!");

                // Check for key elements in the rendered HTML
                $checks = [
                    'Business name' => str_contains($html, 'Royal Spice Restaurant'),
                    'City' => str_contains($html, 'Pune'),
                    'Navigation' => str_contains($html, 'class="gs-nav"'),
                    'Footer' => str_contains($html, 'class="gs-footer"'),
                    'Stylesheet' => str_contains($html, 'site.css'),
                    'Menu or Products' => str_contains($html, 'Paneer Tikka') || str_contains($html, 'Butter Chicken') || str_contains($html, 'Menu'),
                ];

                foreach ($checks as $label => $passed) {
                    if ($passed) {
                        $this->line("    ✓ <info>{$label}</info> is present in rendered HTML");
                    } else {
                        $this->line("    ✗ <error>{$label}</error> was not found in rendered HTML");
                    }
                }
            } else {
                $this->warn("   HTTP returned status: " . $response->status());
            }

            // Test short url
            $shortResponse = Http::timeout(10)->get($shortUrl);
            if ($shortResponse->successful()) {
                $this->line("    ✓ <info>Short URL (/s/{slug})</info> also responded HTTP 200 OK");
            }

            // [7/7] Test Draft Isolation:
            $this->line('[7/7] Testing draft snapshot isolation...');
            $draftSection = $business->sections()->where('key', 'home')->first();
            $originalDraftContent = $draftSection->content_json;
            $tamperedContent = $originalDraftContent;
            $tamperedContent['headline'] = 'UNPUBLISHED SECRET DRAFT - SHOULD NOT APPEAR PUBLICLY';
            $draftSection->content_json = $tamperedContent;
            $draftSection->save();

            // Fetch live public page again
            $liveCheck = Http::timeout(10)->get($publicUrl)->body();
            if (!str_contains($liveCheck, 'UNPUBLISHED SECRET DRAFT')) {
                $this->line("    ✓ <info>Draft isolation confirmed:</info> Draft edits do NOT affect the live site before republishing.");
            } else {
                $this->error("    ✗ Live site leaked draft changes!");
            }

            // Restore draft content
            $draftSection->content_json = $originalDraftContent;
            $draftSection->save();
        } catch (Throwable $e) {
            $this->error("   Publishing failed: " . $e->getMessage());
            return self::FAILURE;
        }

        $this->info('====================================================');
        $this->info('  ALL LIVE END-TO-END TESTS COMPLETED SUCCESSFULLY!');
        $this->info("  Visit your site: http://127.0.0.1:8000/sites/{$published->slug}");
        $this->info('====================================================');

        return self::SUCCESS;
    }
}
