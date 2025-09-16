<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Contracts;

use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;

interface ThemeResolverInterface
{
    /**
     * Resolve a built-in theme by name.
     */
    public function resolveBuiltinTheme(string $name): ThemeStyle;

    /**
     * Check if a theme is a built-in theme.
     */
    public function isBuiltinTheme(string $name): bool;

    /**
     * Get list of available built-in themes.
     */
    public function getBuiltinThemes(): array;
}