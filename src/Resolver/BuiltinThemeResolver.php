<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Resolver;

use InvalidArgumentException;
use UbertechZa\AsciidoctorWrapper\Contracts\ThemeResolverInterface;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;
use UbertechZa\AsciidoctorWrapper\Style\ElementStyle;

class BuiltinThemeResolver implements ThemeResolverInterface
{
    private array $enabledThemes;

    public function __construct(array $enabledThemes = [])
    {
        $this->enabledThemes = array_merge([
            'default' => true,
            'default-for-print' => true,
            'default-with-fallback-font' => true,
        ], $enabledThemes);
    }

    public function resolveBuiltinTheme(string $name): ThemeStyle
    {
        if (!$this->isBuiltinTheme($name)) {
            throw new InvalidArgumentException("Unknown builtin theme: {$name}");
        }

        return match ($name) {
            'default' => $this->getDefaultTheme(),
            'default-for-print' => $this->getDefaultForPrintTheme(),
            'default-with-fallback-font' => $this->getDefaultWithFallbackFontTheme(),
            default => throw new InvalidArgumentException("Unknown builtin theme: {$name}")
        };
    }

    public function isBuiltinTheme(string $name): bool
    {
        return isset($this->enabledThemes[$name]) && $this->enabledThemes[$name];
    }

    public function getBuiltinThemes(): array
    {
        return array_keys(array_filter($this->enabledThemes));
    }

    private function getDefaultTheme(): ThemeStyle
    {
        return new ThemeStyle(
            name: 'default',
            colors: new ColorStyle(
                primary: '#2563eb',
                secondary: '#64748b',
                accent: '#059669',
                text: '#0f172a',
                background: '#ffffff'
            ),
            fonts: [
                'primary' => new FontStyle('Liberation Sans', '11pt'),
                'heading' => new FontStyle('Liberation Sans', '18pt', 'bold'),
                'mono' => new FontStyle('Liberation Mono', '9pt'),
            ],
            styles: [
                'document' => new ElementStyle(color: '#0f172a'),
                'heading1' => new ElementStyle(color: '#2563eb'),
                'heading2' => new ElementStyle(color: '#2563eb'),
                'heading3' => new ElementStyle(color: '#2563eb'),
                'code_block' => new ElementStyle(backgroundColor: '#f8fafc'),
            ]
        );
    }

    private function getDefaultForPrintTheme(): ThemeStyle
    {
        return new ThemeStyle(
            name: 'default-for-print',
            extends: 'default',
            colors: new ColorStyle(
                primary: '#000000',
                secondary: '#333333',
                accent: '#666666',
                text: '#000000',
                background: '#ffffff'
            ),
            fonts: [
                'primary' => new FontStyle('Times New Roman', '12pt'),
                'heading' => new FontStyle('Times New Roman', '16pt', 'bold'),
                'mono' => new FontStyle('Courier New', '10pt'),
            ],
            styles: [
                'document' => new ElementStyle(color: '#000000'),
                'heading1' => new ElementStyle(color: '#000000'),
                'heading2' => new ElementStyle(color: '#000000'),
                'code_block' => new ElementStyle(backgroundColor: '#f5f5f5'),
            ]
        );
    }

    private function getDefaultWithFallbackFontTheme(): ThemeStyle
    {
        return new ThemeStyle(
            name: 'default-with-fallback-font',
            extends: 'default',
            fonts: [
                'primary' => new FontStyle('Inter, system-ui, -apple-system, sans-serif', '11pt'),
                'heading' => new FontStyle('Inter, system-ui, -apple-system, sans-serif', '18pt', 'bold'),
                'mono' => new FontStyle('JetBrains Mono, Consolas, Monaco, monospace', '9pt'),
            ]
        );
    }
}