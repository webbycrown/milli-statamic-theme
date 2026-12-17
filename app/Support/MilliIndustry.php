<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Statamic\Facades\Stache;
use Statamic\Facades\YAML;

/**
 * Switches Milli demo branding between catalogue packs in content/industries/{pack}.
 *
 * Only content files are replaced. Catalogue photographs live under
 * public/assets/image/catalogues/{pack} and are never written by setup.
 */
class MilliIndustry
{
    public const SLUGS = [
        'original',
        'fashion',
        'menswear',
        'womenswear',
        'kids',
        'streetwear',
        'jewellery',
        'beauty',
        'accessories',
        'homeware',
    ];

    /** Page entries replaced by the pack copy in content/industries/{pack}/pages. */
    public const PAGES = ['home', 'home-two', 'home-three', 'about'];

    /** Setting global fields replaced by the pack's setting.yaml. */
    public const SETTING_KEYS = [
        'site_name',
        'industry',
        'industry_label',
        'logo',
        'logo_white',
        'seo_description',
        'theme_color',
        'theme_color_soft',
        'theme_color_dark',
    ];

    /**
     * Lines describing exactly what apply() replaces, for the confirmation prompt.
     *
     * @return array<int, string>
     */
    public static function summary(string $industry): array
    {
        return [
            'Overwrites these pages with the '.$industry.' demo copy: '.implode(', ', self::PAGES).'.',
            'Overwrites these Setting fields: '.implode(', ', self::SETTING_KEYS).'.',
            'Does not change any file in public/assets, any collection entry (culture, news, editions, workshops), or any other Setting field.',
            'Catalogue photos stay in public/assets/image/catalogues/{pack}; pages point at those paths. Run milli:setup fashion or milli:setup original to return to a shipped baseline.',
        ];
    }

    public static function apply(string $industry): bool
    {
        $industry = strtolower($industry);
        if (! in_array($industry, self::SLUGS, true)) {
            return false;
        }

        $pack = self::packPath($industry);
        if (! is_dir($pack)) {
            return false;
        }

        $meta = YAML::file($pack.'/setting.yaml')->parse() ?? [];

        $pagesDir = base_path('content/collections/pages');
        foreach (self::PAGES as $page) {
            $source = $pack.'/pages/'.$page.'.md';
            if (File::exists($source)) {
                File::copy($source, $pagesDir.'/'.$page.'.md');
            }
        }

        self::applySettings((array) ($meta['settings'] ?? []));

        if (class_exists(Stache::class)) {
            try {
                Stache::refresh();
            } catch (\Throwable $e) {
                // Content files are already written; the next request rebuilds the Stache.
            }
        }

        return true;
    }

    private static function applySettings(array $settings): void
    {
        $settings = array_intersect_key($settings, array_flip(self::SETTING_KEYS));

        $configPath = base_path('content/globals/setting.yaml');
        $variablesPath = base_path('content/globals/default/setting.yaml');
        File::ensureDirectoryExists(dirname($variablesPath));

        $config = File::exists($configPath) ? (YAML::file($configPath)->parse() ?? []) : [];
        if (! empty($config['data']) && is_array($config['data'])) {
            $data = $config['data'];
        } else {
            $data = File::exists($variablesPath) ? (YAML::file($variablesPath)->parse() ?? []) : [];
        }

        $data = array_merge($data, $settings);

        $config['title'] = $config['title'] ?? 'Setting';
        $config['data'] = $data;
        File::put($configPath, YAML::dump($config));
        File::put($variablesPath, YAML::dump($data));
    }

    private static function packPath(string $industry): string
    {
        return base_path('content/industries/'.strtolower($industry));
    }
}
