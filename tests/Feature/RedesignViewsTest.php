<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RedesignViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_render_redesigned_markup(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('AI Builds My Website')
            ->assertSee('Luxury Hotels &amp; Resorts', false)
            ->assertSee('Restaurants &amp; Cafes', false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Welcome back to your builder');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Create your account');
    }

    public function test_authenticated_builder_screens_and_editor_controls_work(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Build Your Website in Minutes');

        $this->actingAs($user)
            ->get(route('businesses.create'))
            ->assertOk()
            ->assertSee('Core Business Profile')
            ->assertSee('Upload Documents');

        $business = $user->businesses()->create([
            'name' => 'Lotus Care Foundation',
            'city' => 'Bengaluru',
            'status' => 'generated',
            'theme' => [
                'category' => 'ngo',
                'layout' => 'ngo-impact',
                'primary' => '#047857',
                'secondary' => '#0f172a',
                'accent' => '#d97706',
                'background' => '#f0fdf4',
                'text' => '#1e293b',
                'font_heading' => 'Plus Jakarta Sans',
                'font_body' => 'Inter',
            ],
            'collected_information' => [
                'ai_summary' => 'Community outreach NGO in Bengaluru.',
                'verified_facts' => [
                    'name' => 'Lotus Care Foundation',
                    'services' => [['name' => 'Rural Education'], ['name' => 'Clean Water']],
                ],
            ],
        ]);

        // Ensure nested verified_facts array renders cleanly without Array-to-string error
        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('Generate Custom Website')
            ->assertSee('Rural Education, Clean Water');

        $home = $business->sections()->create([
            'key' => 'home',
            'title' => 'Home',
            'is_enabled' => true,
            'sort_order' => 0,
            'content_json' => [
                'headline' => 'Empowering Communities',
                'subheadline' => 'Bengaluru Impact Initiative',
                'cta_text' => 'Join Us',
            ],
        ]);

        $projects = $business->sections()->create([
            'key' => 'projects',
            'title' => 'Initiatives',
            'is_enabled' => true,
            'sort_order' => 1,
            'content_json' => [
                'headline' => 'Active Programs',
                'items' => [
                    ['title' => 'Clean Water Drive', 'description' => '15 villages covered', 'price' => 'Ongoing'],
                ],
            ],
        ]);

        $gallery = $business->sections()->create([
            'key' => 'gallery',
            'title' => 'Gallery',
            'is_enabled' => true,
            'sort_order' => 2,
            'content_json' => ['headline' => 'Field Moments'],
        ]);

        // Upload 2 photos via editor
        $p1 = UploadedFile::fake()->create('field1.jpg', 80, 'image/jpeg');
        $p2 = UploadedFile::fake()->create('field2.jpg', 80, 'image/jpeg');
        $this->actingAs($user)->post(route('editor.photos', $business), ['photo' => $p1])->assertRedirect();
        $this->actingAs($user)->post(route('editor.photos', $business), ['photo' => $p2])->assertRedirect();

        $photoIds = $business->photos()->pluck('id')->all();
        $this->assertCount(2, $photoIds);

        // Assign photos to gallery and test editor page renders all 5 tabs
        $this->actingAs($user)
            ->put(route('editor.sections.update', [$business, $gallery]), [
                'title' => 'Gallery',
                'headline' => 'Field Moments',
                'is_enabled' => '1',
                'image_ids' => $photoIds,
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('editor.show', $business))
            ->assertOk()
            ->assertSee('Design')
            ->assertSee('Sections')
            ->assertSee('Content')
            ->assertSee('Images')
            ->assertSee('Publish')
            ->assertSee('Website Layout Style');

        // Update theme including layout, typography & custom colors
        $this->actingAs($user)
            ->put(route('editor.theme', $business), [
                'primary' => '#047857',
                'secondary' => '#0f172a',
                'accent' => '#f59e0b',
                'background' => '#f0fdf4',
                'text' => '#1e293b',
                'heading_color' => '#064e3b',
                'button_bg' => '#059669',
                'button_text' => '#ffffff',
                'section_bg' => '#ffffff',
                'gradient_start' => '#047857',
                'gradient_end' => '#0f172a',
                'font_heading' => 'Fraunces',
                'font_body' => 'Manrope',
                'layout' => 'ngo-impact',
            ])
            ->assertRedirect();

        $business->refresh();
        $this->assertSame('#064e3b', $business->theme['heading_color']);
        $this->assertSame('Fraunces', $business->theme['font_heading']);

        // Verify disabling a section with hidden input is_enabled=0 persists false
        $this->actingAs($user)
            ->put(route('editor.sections.update', [$business, $projects]), [
                'title' => 'Initiatives',
                'headline' => 'Active Programs',
                'is_enabled' => '0',
                'items' => [['title' => 'Clean Water Drive', 'description' => '15 villages covered', 'price' => 'Ongoing']],
            ])
            ->assertRedirect();

        $projects->refresh();
        $this->assertFalse($projects->is_enabled);

        // Re-enable before publishing
        $this->actingAs($user)
            ->put(route('editor.sections.update', [$business, $projects]), [
                'title' => 'Initiatives',
                'headline' => 'Active Programs',
                'is_enabled' => '1',
                'items' => [['title' => 'Clean Water Drive', 'description' => '15 villages covered', 'price' => 'Ongoing']],
            ])
            ->assertRedirect();

        // Publish and verify category-aware interactive site HTML
        $this->actingAs($user)->post(route('businesses.publish', $business))->assertRedirect();
        $business->refresh();

        $this->get('/sites/' . $business->public_slug)
            ->assertOk()
            ->assertSee('data-category="ngo"', false)
            ->assertSee('data-layout="ngo-impact"', false)
            ->assertSee('gs-visual-dashboard', false)
            ->assertSee('gs-carousel-wrap', false)
            ->assertSee('gs-lightbox', false)
            ->assertSee('Clean Water Drive');
    }
}
