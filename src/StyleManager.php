<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper;

use Exception;
use InvalidArgumentException;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Builder\ThemeBuilder;
use UbertechZa\AsciidoctorWrapper\Contracts\ThemeResolverInterface;
use UbertechZa\AsciidoctorWrapper\Resolver\BuiltinThemeResolver;

class StyleManager
{
    private ?ThemeResolverInterface $themeResolver = null;
    private ?string $themesPath = null;
    private array $loadedThemes = [];
    private array $validationErrors = [];

    public function __construct()
    {
        $this->themeResolver = new BuiltinThemeResolver();
    }

    public function loadFromJson(string $filePath): ThemeStyle
    {
        if (!file_exists($filePath)) {
            throw new InvalidArgumentException('Theme file not found: ' . $filePath);
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new InvalidArgumentException('Could not read theme file: ' . $filePath);
        }

        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException('Invalid JSON in theme file: ' . json_last_error_msg());
        }

        return $this->resolveTheme($data, $filePath);
    }

    public function saveToJson(ThemeStyle $theme, string $filePath): void
    {
        $data = $theme->toArray();
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        
        if ($json === false) {
            throw new InvalidArgumentException('Could not encode theme to JSON: ' . json_last_error_msg());
        }

        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (file_put_contents($filePath, $json) === false) {
            throw new InvalidArgumentException('Could not write theme file: ' . $filePath);
        }
    }

    public function createTheme(): ThemeBuilder
    {
        return new ThemeBuilder();
    }

    public function validateTheme(ThemeStyle $theme): bool
    {
        $this->validationErrors = [];

        if ($theme->name === null || trim($theme->name) === '') {
            $this->validationErrors[] = 'Theme name is required';
        }

        if ($theme->colors === null) {
            $this->validationErrors[] = 'Colors configuration is required';
        }

        return empty($this->validationErrors);
    }

    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }

    public function setThemeResolver(ThemeResolverInterface $resolver): void
    {
        $this->themeResolver = $resolver;
    }

    public function setThemesPath(string $path): void
    {
        $this->themesPath = $path;
    }

    private function resolveTheme(array $data, string $currentFilePath): ThemeStyle
    {
        // Resolve relative paths in cover_page before creating ThemeStyle
        if (isset($data['cover_page']['logo_path'])) {
            $logoPath = $data['cover_page']['logo_path'];
            if (!$this->isAbsolutePath($logoPath)) {
                // Resolve relative to the JSON file directory
                $jsonDir = dirname($currentFilePath);
                $data['cover_page']['logo_path'] = realpath($jsonDir . '/' . $logoPath) ?: $logoPath;
            }
        }

        $theme = ThemeStyle::fromArray($data);

        // Handle theme inheritance
        if ($theme->extends !== null) {
            $baseTheme = $this->loadBaseTheme($theme->extends, $currentFilePath);
            $theme = $theme->mergeWith($baseTheme);
        }

        return $theme;
    }

    private function isAbsolutePath(string $path): bool
    {
        return $path[0] === '/' || (strlen($path) > 1 && $path[1] === ':');
    }

    private function loadBaseTheme(string $baseName, string $currentFilePath): ThemeStyle
    {
        // Prevent circular inheritance
        static $loadingStack = [];
        if (in_array($baseName, $loadingStack)) {
            throw new InvalidArgumentException('Circular theme inheritance detected: ' . implode(' -> ', $loadingStack) . ' -> ' . $baseName);
        }

        // Check if it's a builtin theme
        if ($this->themeResolver->isBuiltinTheme($baseName)) {
            return $this->themeResolver->resolveBuiltinTheme($baseName);
        }

        // Load from file system
        $baseFilePath = $this->findThemeFile($baseName, $currentFilePath);
        if ($baseFilePath === null) {
            throw new InvalidArgumentException('Base theme not found: ' . $baseName);
        }

        // Check if already loaded to prevent infinite recursion
        if (isset($this->loadedThemes[$baseFilePath])) {
            return $this->loadedThemes[$baseFilePath];
        }

        $loadingStack[] = $baseName;
        try {
            $baseTheme = $this->loadFromJson($baseFilePath);
            $this->loadedThemes[$baseFilePath] = $baseTheme;
            array_pop($loadingStack);
            return $baseTheme;
        } catch (Exception $e) {
            array_pop($loadingStack);
            throw $e;
        }
    }

    private function findThemeFile(string $themeName, string $currentFilePath): ?string
    {
        $searchPaths = [];

        // Add directory of current file
        $currentDir = dirname($currentFilePath);
        $searchPaths[] = $currentDir . '/' . $themeName . '.json';

        // Add configured themes path
        if ($this->themesPath !== null) {
            $searchPaths[] = $this->themesPath . '/' . $themeName . '.json';
        }

        foreach ($searchPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}