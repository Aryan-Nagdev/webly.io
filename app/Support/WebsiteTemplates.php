<?php

namespace App\Support;

class WebsiteTemplates
{
    public static function all(): array
    {
        return [
            'hotel-luxury' => [
                'key' => 'hotel-luxury',
                'name' => 'Grand Heritage',
                'tagline' => 'Luxury Hotels & Resorts',
                'description' => 'Royal navy & champagne gold framing with room suites, amenities, and concierge booking inquiry.',
                'category' => 'hotel',
                'layout' => 'hotel-luxury',
                'recommended_sections' => ['home', 'about', 'rooms', 'gallery', 'contact'],
                'preview_gradient' => 'linear-gradient(135deg, #0c1b2a 0%, #1c3144 55%, #b47d24 100%)',
                'theme' => [
                    'category' => 'hotel',
                    'layout' => 'hotel-luxury',
                    'primary' => '#0c1b2a',
                    'secondary' => '#b47d24',
                    'accent' => '#c99846',
                    'background' => '#faf7f2',
                    'section_bg' => '#ffffff',
                    'heading_color' => '#0c1b2a',
                    'text' => '#334155',
                    'button_bg' => '#b47d24',
                    'button_text' => '#ffffff',
                    'gradient_start' => '#0c1b2a',
                    'gradient_end' => '#1c3144',
                    'font_heading' => 'Cinzel',
                    'font_body' => 'Manrope',
                ],
            ],
            'restaurant-warm' => [
                'key' => 'restaurant-warm',
                'name' => 'Saffron & Ember',
                'tagline' => 'Restaurants & Cafes',
                'description' => 'Appetizing terracotta & espresso tones with searchable digital menus, prices, and table inquiry.',
                'category' => 'restaurant',
                'layout' => 'restaurant-warm',
                'recommended_sections' => ['home', 'about', 'products', 'gallery', 'contact'],
                'preview_gradient' => 'linear-gradient(135deg, #7f1d1d 0%, #9b1c1c 55%, #d97706 100%)',
                'theme' => [
                    'category' => 'restaurant',
                    'layout' => 'restaurant-warm',
                    'primary' => '#9b1c1c',
                    'secondary' => '#1f1715',
                    'accent' => '#d97706',
                    'background' => '#fffbf5',
                    'section_bg' => '#ffffff',
                    'heading_color' => '#1f1715',
                    'text' => '#3f312c',
                    'button_bg' => '#9b1c1c',
                    'button_text' => '#ffffff',
                    'gradient_start' => '#7f1d1d',
                    'gradient_end' => '#291714',
                    'font_heading' => 'Playfair Display',
                    'font_body' => 'Plus Jakarta Sans',
                ],
            ],
            'ngo-impact' => [
                'key' => 'ngo-impact',
                'name' => 'Verdant Mission',
                'tagline' => 'NGOs, Charities & Foundations',
                'description' => 'Trustworthy forest emerald design highlighting mission story, active initiatives, and community reach.',
                'category' => 'ngo',
                'layout' => 'ngo-impact',
                'recommended_sections' => ['home', 'about', 'projects', 'gallery', 'contact'],
                'preview_gradient' => 'linear-gradient(135deg, #065f46 0%, #047857 55%, #0f2922 100%)',
                'theme' => [
                    'category' => 'ngo',
                    'layout' => 'ngo-impact',
                    'primary' => '#047857',
                    'secondary' => '#0f2922',
                    'accent' => '#d97706',
                    'background' => '#f2fbf6',
                    'section_bg' => '#ffffff',
                    'heading_color' => '#064e3b',
                    'text' => '#1e293b',
                    'button_bg' => '#047857',
                    'button_text' => '#ffffff',
                    'gradient_start' => '#065f46',
                    'gradient_end' => '#0f2922',
                    'font_heading' => 'Plus Jakarta Sans',
                    'font_body' => 'Inter',
                ],
            ],
            'medical-clean' => [
                'key' => 'medical-clean',
                'name' => 'CarePulse Studio',
                'tagline' => 'Medical Clinics, Hospitals & Wellness',
                'description' => 'Calming ocean teal clinical precision with treatments grid, credentials, and patient inquiry.',
                'category' => 'healthcare',
                'layout' => 'medical-clean',
                'recommended_sections' => ['home', 'about', 'services', 'gallery', 'contact'],
                'preview_gradient' => 'linear-gradient(135deg, #0f766e 0%, #0d9488 50%, #0284c7 100%)',
                'theme' => [
                    'category' => 'healthcare',
                    'layout' => 'medical-clean',
                    'primary' => '#0d9488',
                    'secondary' => '#0f172a',
                    'accent' => '#0284c7',
                    'background' => '#f4f9fc',
                    'section_bg' => '#ffffff',
                    'heading_color' => '#0f172a',
                    'text' => '#334155',
                    'button_bg' => '#0d9488',
                    'button_text' => '#ffffff',
                    'gradient_start' => '#0f766e',
                    'gradient_end' => '#0e4f68',
                    'font_heading' => 'Plus Jakarta Sans',
                    'font_body' => 'Inter',
                ],
            ],
            'fashion-minimal' => [
                'key' => 'fashion-minimal',
                'name' => 'Atelier Noir',
                'tagline' => 'Retail Stores, Fashion & Studios',
                'description' => 'High-contrast editorial aesthetic with crisp edges, product showcases, and lookbook photography.',
                'category' => 'retail',
                'layout' => 'fashion-minimal',
                'recommended_sections' => ['home', 'about', 'products', 'gallery', 'contact'],
                'preview_gradient' => 'linear-gradient(135deg, #111111 0%, #27272a 55%, #be185d 100%)',
                'theme' => [
                    'category' => 'retail',
                    'layout' => 'fashion-minimal',
                    'primary' => '#111111',
                    'secondary' => '#27272a',
                    'accent' => '#be185d',
                    'background' => '#fafafa',
                    'section_bg' => '#ffffff',
                    'heading_color' => '#09090b',
                    'text' => '#27272a',
                    'button_bg' => '#111111',
                    'button_text' => '#ffffff',
                    'gradient_start' => '#111111',
                    'gradient_end' => '#3f1d2b',
                    'font_heading' => 'Cormorant Garamond',
                    'font_body' => 'Inter',
                ],
            ],
            'industrial-bold' => [
                'key' => 'industrial-bold',
                'name' => 'Apex Construct',
                'tagline' => 'Construction, Venues & Agencies',
                'description' => 'Bold structural design with amber accents, service capabilities, signature projects, and quote form.',
                'category' => 'construction',
                'layout' => 'industrial-bold',
                'recommended_sections' => ['home', 'about', 'services', 'projects', 'contact'],
                'preview_gradient' => 'linear-gradient(135deg, #0f172a 0%, #1e3a5f 55%, #ea580c 100%)',
                'theme' => [
                    'category' => 'construction',
                    'layout' => 'industrial-bold',
                    'primary' => '#ea580c',
                    'secondary' => '#0f172a',
                    'accent' => '#f59e0b',
                    'background' => '#f8fafc',
                    'section_bg' => '#ffffff',
                    'heading_color' => '#0f172a',
                    'text' => '#1e293b',
                    'button_bg' => '#ea580c',
                    'button_text' => '#ffffff',
                    'gradient_start' => '#0f172a',
                    'gradient_end' => '#1e3a5f',
                    'font_heading' => 'Outfit',
                    'font_body' => 'Manrope',
                ],
            ],
        ];
    }

    public static function get(?string $key): ?array
    {
        if (! $key) {
            return null;
        }

        return self::all()[$key] ?? null;
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }
}
