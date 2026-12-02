<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteConfig;
use App\Http\Requests\Admin\SiteConfigRequest;
use App\Support\AuditLogger;
use App\Support\SiteSettings;

class SiteConfigController extends Controller
{
    /**
     * Display a listing of site configurations grouped.
     */
    public function index()
    {
        $defaults = SiteSettings::defaults();

        $defaultSettings = [
            'general' => [
                'site_name' => ['label' => 'Site Name', 'value' => $defaults['site_name'], 'type' => 'text'],
                'site_tagline' => ['label' => 'Site Tagline', 'value' => $defaults['site_tagline'], 'type' => 'text'],
                'footer_copyright' => ['label' => 'Footer Copyright Notice', 'value' => $defaults['footer_copyright'], 'type' => 'text'],
            ],
            'contact' => [
                'contact_email' => ['label' => 'Contact Email', 'value' => $defaults['contact_email'], 'type' => 'email'],
                'contact_phone' => ['label' => 'Contact Phone Number', 'value' => $defaults['contact_phone'], 'type' => 'text'],
                'office_address' => ['label' => 'Main Office Address', 'value' => $defaults['office_address'], 'type' => 'textarea'],
                'linkedin_url' => ['label' => 'LinkedIn Profile URL', 'value' => $defaults['linkedin_url'], 'type' => 'url'],
                'twitter_url' => ['label' => 'X (Twitter) Profile URL', 'value' => $defaults['twitter_url'], 'type' => 'url'],
            ],
            'seo' => [
                'default_seo_title' => ['label' => 'Default SEO Title', 'value' => $defaults['default_seo_title'], 'type' => 'text'],
                'default_seo_description' => ['label' => 'Default Meta Description', 'value' => $defaults['default_seo_description'], 'type' => 'textarea'],
            ],
        ];

        // Fetch existing config key-value pairs from DB
        $dbConfigs = SiteConfig::all()->keyBy('key');

        return view('admin.settings.index', compact('defaultSettings', 'dbConfigs'));
    }

    /**
     * Store or update batch configuration settings.
     */
    public function store(SiteConfigRequest $request)
    {
        $settings = $request->validated()['settings'];

        foreach ($settings as $key => $value) {
            SiteConfig::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value ?? '',
                ]
            );
        }

        SiteSettings::forget();
        AuditLogger::record('UPDATE', 'SiteConfig', null, ['keys' => array_keys($settings)]);

        return redirect()->route('admin.site-configs.index')
            ->with('success', 'Site configurations saved successfully.');
    }
}
