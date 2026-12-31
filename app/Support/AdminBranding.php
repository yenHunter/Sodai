<?php

namespace App\Support;

/**
 * Resolves the admin panel logos from the Design settings, falling back to
 * the bundled Sodai logo files when no custom logo is uploaded.
 */
class AdminBranding
{
    /**
     * Header, side menu and auth page logo URLs.
     *
     * @return array{logo: string, logo_dark: string, logo_small: string, logo_dark_small: string}
     */
    public static function logos(): array
    {
        $logoPath = StorefrontBranding::imagePath('design', 'logo');
        $logoDarkPath = StorefrontBranding::imagePath('design', 'logo_dark');

        return [
            'logo' => self::url($logoPath, 'images/logo-black.png'),
            'logo_dark' => self::url($logoDarkPath, 'images/logo-sodai-white.png'),
            'logo_small' => self::url($logoPath, 'images/logo-sodai-mark-dark.png'),
            'logo_dark_small' => self::url($logoDarkPath, 'images/logo-sodai-mark-white.png'),
        ];
    }

    private static function url(?string $path, string $fallback): string
    {
        return $path !== null ? asset('storage/'.$path) : asset($fallback);
    }
}
