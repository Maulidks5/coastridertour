<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderCompanySeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'general' => [
                ['site_tagline', 'Tagline', 'text', 'Tours, Safaris & Reliable Transport'],
                ['footer_description', 'Footer description', 'textarea', 'Your trusted local partner for Zanzibar tours, Tanzania safaris and comfortable, reliable private transport.'],
                ['default_seo_title', 'Default SEO title', 'text', 'Coast Rider Tour Company Limited — Zanzibar Tours & Tanzania Safaris'],
                ['default_seo_description', 'Default SEO description', 'textarea', 'Explore Zanzibar, discover Tanzania safaris and book reliable private transport with Coast Rider Tour Company Limited.'],
            ],
            'contact' => [
                ['phone', 'Phone number', 'tel', '+255 671 921 474'],
                ['whatsapp_number', 'WhatsApp number (digits only)', 'text', '255671921474'],
                ['whatsapp_message', 'Default WhatsApp message', 'textarea', 'Hello Coast Rider Tour, I would like help planning my trip.'],
                ['email', 'Email address', 'email', 'info@coastridertour.com'],
                ['location', 'Business location', 'text', 'Zanzibar, Tanzania'],
            ],
            'social' => [
                ['facebook_url', 'Facebook URL', 'url', 'https://www.facebook.com/share/1EnsuYC6DD/'],
                ['instagram_url', 'Instagram URL', 'url', 'https://www.instagram.com/coastridertour/'],
                ['tiktok_url', 'TikTok URL', 'url', 'https://www.tiktok.com/@coastridertour'],
            ],
            'pages' => [
                ['about_eyebrow', 'About page eyebrow', 'text', 'Your local Zanzibar team'],
                ['about_title', 'About page heading', 'text', 'Meaningful journeys, planned with local care'],
                ['about_description', 'About page introduction', 'textarea', 'Coast Rider Tour Company Limited helps travellers discover Zanzibar and Tanzania through well-planned tours, safaris and reliable transport.'],
                ['about_story_title', 'About story heading', 'text', 'More than a tour, a local connection'],
                ['about_story', 'About story', 'textarea', 'From island escapes and cultural visits to ocean adventures and mainland safaris, our goal is to make every part of your journey clear, comfortable and memorable. We listen to how you want to travel, then help shape the right experience around your time, group and interests.'],
                ['contact_page_eyebrow', 'Contact page eyebrow', 'text', 'Talk to our local team'],
                ['contact_page_title', 'Contact page heading', 'text', "Let's plan your Zanzibar experience"],
                ['contact_page_description', 'Contact page introduction', 'textarea', 'Tell us your travel dates, group size and the experiences you are interested in. We will help you with the next steps.'],
            ],
        ];

        DB::transaction(function () use ($groups): void {
            foreach ($groups as $group => $settings) {
                foreach ($settings as $index => [$key, $label, $type, $value]) {
                    SiteSetting::query()->updateOrCreate(
                        ['key' => $key],
                        compact('group', 'label', 'type', 'value') + ['sort_order' => $index],
                    );
                }
            }
        });

        SiteSetting::forgetCache();
    }
}
