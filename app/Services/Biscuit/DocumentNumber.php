<?php

namespace App\Services\Biscuit;

use Illuminate\Support\Str;

final class DocumentNumber
{
    // Render once on GET, preserve through validation errors, reuse on duplicate POST.
    public static function make(string $prefix): string
    {
        return $prefix . '-' . now()->format('Ymd') . '-' . Str::upper(Str::random(16));
    }
}
