<?php

namespace App\Support;

use App\Models\SiteConfig;
use Illuminate\Support\Facades\Cache;

/**
 * Reads editable site settings from the `settings` table (SiteConfig)
 * with production Synova Infotech defaults as fallbacks.
 */
class SiteSettings
{
    private const CACHE_KEY = 'site_settings.all';

    /** @return array<string, string> */
    public static function defaults(): array
    {
        return [
            'site_name' => 'Synova Infotech',
            'site_tagline' => 'Enterprise software solutions engineered for scale, security, and performance.',
            'footer_copyright' => '© '.date('Y').' Synova Infotech Private Limited. All rights reserved.',
            'contact_email' => 'contact@synovainfo.com',
            'contact_phone' => '+91 90118 96656',
            'office_address' => "Fl-24, Trish Manor, Kondhwa Kd,\nnr Kausar Baug, Pune,\nMaharashtra 411048, India",
            'linkedin_url' => 'https://www.linkedin.com/company/synovainfo',
            'twitter_url' => 'https://x.com/synovainfo',
            'default_seo_title' => 'Enterprise Software Solutions & Digital Transformation',
            'default_seo_description' => 'Synova Infotech delivers custom software, enterprise business solutions, IT infrastructure, and AI/VR technology services for organizations of all sizes.',
        ];
    }

    /** @return array<string, string> */
    public static function all(): array
    {
        $defaults = self::defaults();

        try {
            $stored = Cache::remember(self::CACHE_KEY, 300, function () {
                return SiteConfig::query()
                    ->whereNotNull('value')
                    ->pluck('value', 'key')
                    ->all();
            });

            foreach ($stored as $key => $value) {
                if (is_string($value) && trim($value) !== '') {
                    $defaults[$key] = $value;
                }
            }
        } catch (\Throwable $e) {
            // Fall back to defaults when DB/cache is not yet migrated.
        }

        return $defaults;
    }

    public static function get(string $key, ?string $fallback = null): string
    {
        $all = self::all();

        return $all[$key] ?? $fallback ?? '';
    }

    public static function forget(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // Ignore cache errors.
        }
    }
}
