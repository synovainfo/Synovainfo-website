<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Small helpers for public (unauthenticated) forms.
 */
class FormGuard
{
    /** Name of the hidden honeypot input rendered by <x-honeypot />. */
    public const HONEYPOT = 'company_website';

    /**
     * Bots fill every field; humans never see the honeypot.
     */
    public static function isBot(Request $request): bool
    {
        return filled($request->input(self::HONEYPOT));
    }

    /**
     * Normalise free text from the public: strip HTML tags, control
     * characters (except newlines/tabs) and surrounding whitespace.
     * Output is still escaped by Blade {{ }} when displayed.
     */
    public static function plain(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
