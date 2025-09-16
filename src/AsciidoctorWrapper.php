<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper;

use InvalidArgumentException;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Contracts\ExecutorInterface;
use UbertechZa\AsciidoctorWrapper\Executor\ProcessExecutor;
use Symfony\Component\Yaml\Yaml;

class AsciidoctorWrapper
{
    private ExecutorInterface $executor;
    private ?string $chapterSignifier = null;
    
    private const SUPPORTED_FORMATS = [
        'html', 'html5', 'docbook', 'docbook5', 'manpage',
        'pdf', 'docx'
    ];

    public function __construct(
        private string $asciidoctorPath = 'asciidoctor',
        private string $asciidoctorPdfPath = 'asciidoctor-pdf'
    ) {
        $this->executor = new ProcessExecutor();
    }

    public function convertWithYamlTheme(
        string $input,
        string $output,
        string $format,
        ?string $yamlThemePath = null,
        array $attributes = [],
        ?string $safeMode = null,
        ?string $doctype = null
    ): array {
        if (!file_exists($input)) {
            throw new InvalidArgumentException('Input file not found: ' . $input);
        }

        if (!in_array($format, self::SUPPORTED_FORMATS)) {
            throw new InvalidArgumentException('Unsupported output format: ' . $format);
        }

        $command = $this->getCommandForFormat($format);
        
        // Merge with default attributes, but don't override user-provided attributes
        $defaultAttributes = $this->getDefaultAttributes($format, $yamlThemePath !== null, $doctype);
        $mergedAttributes = $attributes + $defaultAttributes;
        
        $themeFile = null;
        if ($yamlThemePath !== null) {
            $themeFile = $this->processYamlTheme($yamlThemePath);
        }
        
        $args = $this->buildCommandArgsForYaml($input, $output, $format, $themeFile, $mergedAttributes, $safeMode);

        return $this->executor->execute($command, $args);
    }

    public function convert(
        string $input,
        string $output,
        string $format,
        ?ThemeStyle $theme = null,
        array $attributes = [],
        ?string $safeMode = null,
        ?string $doctype = null
    ): array {
        if (!file_exists($input)) {
            throw new InvalidArgumentException('Input file not found: ' . $input);
        }

        if (!in_array($format, self::SUPPORTED_FORMATS)) {
            throw new InvalidArgumentException('Unsupported output format: ' . $format);
        }

        $command = $this->getCommandForFormat($format);
        
        // Merge with default attributes, but don't override user-provided attributes
        $defaultAttributes = $this->getDefaultAttributes($format, $theme !== null, $doctype);
        $mergedAttributes = $attributes + $defaultAttributes;
        
        // Validate logo file if specified in cover page
        if ($theme !== null && $theme->coverPage !== null && $theme->coverPage->logoPath !== null) {
            $this->validateLogoFile($theme->coverPage->logoPath);
        }
        
        $args = $this->buildCommandArgs($input, $output, $format, $theme, $mergedAttributes, $safeMode);

        // Command built successfully

        return $this->executor->execute($command, $args);
    }

    public function isAsciidoctorAvailable(): bool
    {
        return $this->executor->isExecutableAvailable($this->asciidoctorPath);
    }

    public function isAsciidoctorPdfAvailable(): bool
    {
        return $this->executor->isExecutableAvailable($this->asciidoctorPdfPath);
    }

    public function getSupportedFormats(): array
    {
        return self::SUPPORTED_FORMATS;
    }

    public function getAsciidoctorPath(): string
    {
        return $this->asciidoctorPath;
    }

    public function getAsciidoctorPdfPath(): string
    {
        return $this->asciidoctorPdfPath;
    }

    public function setExecutor(ExecutorInterface $executor): void
    {
        $this->executor = $executor;
    }

    public function withChapterSignifier(string $chapterSignifier): self
    {
        $this->chapterSignifier = $chapterSignifier;
        return $this;
    }

    /**
     * Get the fonts directory path.
     * Falls back gracefully when Laravel is not available (e.g., in tests).
     */
    protected function getFontsPath(): string
    {
        return $this->getConfiguredPath('asciidoctor.fonts_path', 'asciidoc/fonts');
    }

    /**
     * Get the templates directory path.
     * Falls back gracefully when Laravel is not available (e.g., in tests).
     */
    protected function getTemplatesPath(): string
    {
        return $this->getConfiguredPath('asciidoctor.templates_path', 'asciidoc/templates');
    }

    /**
     * Get the themes directory path.
     * Falls back gracefully when Laravel is not available (e.g., in tests).
     */
    protected function getThemesPath(): string
    {
        return $this->getConfiguredPath('asciidoctor.themes_path', 'asciidoc/themes');
    }

    /**
     * Get a configured path with graceful fallbacks for test environments.
     */
    protected function getConfiguredPath(string $configKey, string $storagePath): string
    {
        // Check if we're in a Laravel environment with proper container
        if (function_exists('app')) {
            try {
                $app = app();
                
                // Try Laravel config first if app has storagePath method
                if (method_exists($app, 'storagePath')) {
                    if (function_exists('config')) {
                        $configPath = config($configKey);
                        if ($configPath !== null) {
                            return $configPath;
                        }
                    }

                    // Fall back to storage_path if available
                    if (function_exists('storage_path')) {
                        return storage_path($storagePath);
                    }
                }
            } catch (\Exception $e) {
                // Laravel helpers might fail in tests
            }
        }

        // Final fallback for test environments
        return __DIR__ . '/../tests/fixtures/' . basename($storagePath);
    }

    public function loadThemeFromFile(string $themeName): ThemeStyle
    {
        $themesPath = $this->getThemesPath();
        $themeFile = $themesPath . '/' . $themeName . '.json';
        
        $styleManager = new \UbertechZa\AsciidoctorWrapper\StyleManager();
        $styleManager->setThemesPath($themesPath);
        
        return $styleManager->loadFromJson($themeFile);
    }

    private function getCommandForFormat(string $format): string
    {
        return match ($format) {
            'pdf' => $this->asciidoctorPdfPath,
            default => $this->asciidoctorPath
        };
    }

    private function buildCommandArgs(
        string $input,
        string $output,
        string $format,
        ?ThemeStyle $theme,
        array $attributes,
        ?string $safeMode
    ): array {
        $args = [];

        // Output format
        if ($format !== 'pdf') {
            $args[] = '-b';
            $args[] = $format;
        }

        // Output file
        $args[] = '-o';
        $args[] = $output;

        // Safe mode
        if ($safeMode !== null) {
            $args[] = "--safe-mode={$safeMode}";
        }

        // Theme (for PDF)
        if ($theme !== null && $format === 'pdf') {
            $themeFile = $this->createTemporaryThemeFile($theme);
            $args[] = "--theme={$themeFile}";
        }

        // Add pdf-fontsdir attribute to point to our custom fonts
        if ($format === 'pdf') {
            $args[] = '-a';
            $args[] = 'pdf-fontsdir=' . $this->getFontsPath();
        }
        
        // Attributes
        foreach ($attributes as $key => $value) {
            $args[] = '-a';
            if (is_bool($value)) {
                $args[] = $value ? $key : "!{$key}";
            } else {
                $args[] = "{$key}={$value}";
            }
        }

        // Input file (last)
        $args[] = $input;

        return $args;
    }

    private function createTemporaryThemeFile(ThemeStyle $theme): string
    {
        // Generate YAML files in the templates directory for relative path resolution
        $templatesDir = $this->getTemplatesPath();
        if (!is_dir($templatesDir)) {
            mkdir($templatesDir, 0755, true);
        }
        
        // Use theme name for the YAML file, fallback to 'template' if no name
        $themeName = $theme->name ?? 'template';
        $themeFile = $templatesDir . '/' . $themeName . '.yml';
        
        $yamlContent = $this->convertThemeToYaml($theme);
        file_put_contents($themeFile, $yamlContent);

        // Don't register cleanup so file persists for debugging and relative paths work
        return $themeFile;
    }

    private function validateLogoFile(string $logoPath): void
    {
        // Check if logo file exists
        if (!file_exists($logoPath)) {
            throw new InvalidArgumentException("Logo file not found: {$logoPath}");
        }
    }

    private function convertThemeToYaml(ThemeStyle $theme): string
    {
        // Generate proper asciidoctor-pdf theme YAML structure
        $yaml = "---\n";
        
        // Add extends property if theme extends another theme
        if ($theme->extends !== null) {
            $yaml .= "extends: {$theme->extends}\n\n";
        }
        
        // Add page configuration
        if ($theme->page !== null) {
            $yaml .= "page:\n";
            $pageConfig = $theme->page->toArray();
            foreach ($pageConfig as $key => $value) {
                if (is_array($value)) {
                    $yaml .= "  {$key}: [" . implode(', ', $value) . "]\n";
                } else {
                    $yaml .= "  {$key}: {$value}\n";
                }
            }
            $yaml .= "\n";
        }
        
        // Generate dynamic font catalog based on fonts used in theme
        $yaml .= $this->generateFontCatalog($theme);
        
        // Set base font properties using custom fonts
        if (!empty($theme->fonts) && isset($theme->fonts['body'])) {
            $yaml .= "base:\n";
            $yaml .= "  font_family: {$theme->fonts['body']->family}\n";
            $yaml .= "  font_size: " . (int)filter_var($theme->fonts['body']->size, FILTER_SANITIZE_NUMBER_INT) . "\n";
            if ($theme->colors !== null) {
                $yaml .= "  font_color: " . ltrim($theme->colors->text, '#') . "\n";
            }
            $yaml .= "  line_height: 1.6\n\n";
        }
        
        // Set heading font properties using custom fonts
        if (!empty($theme->fonts) && isset($theme->fonts['heading'])) {
            $yaml .= "heading:\n";
            $yaml .= "  font_family: {$theme->fonts['heading']->family}\n";
            $yaml .= "  font_size: " . (int)filter_var($theme->fonts['heading']->size, FILTER_SANITIZE_NUMBER_INT) . "\n";
            if ($theme->colors !== null) {
                $yaml .= "  font_color: " . ltrim($theme->colors->primary, '#') . "\n";
            }
            $yaml .= "  font_style: {$theme->fonts['heading']->weight}\n\n";
        }
        
        // Set code/monospace font properties using custom monospace font
        if (!empty($theme->fonts) && isset($theme->fonts['mono'])) {
            $yaml .= "code:\n";
            $yaml .= "  font_family: {$theme->fonts['mono']->family}\n";
            $yaml .= "  font_size: " . (int)filter_var($theme->fonts['mono']->size, FILTER_SANITIZE_NUMBER_INT) . "\n";
            $yaml .= "  padding: [6, 8, 6, 8]\n";
            $yaml .= "  line_height: 1.4\n";
            if ($theme->colors !== null) {
                $yaml .= "  background_color: f8f9fa\n";
                $yaml .= "  border_color: e9ecef\n";
            }
            $yaml .= "  border_radius: 3\n";
            $yaml .= "  border_width: 0.75\n\n";
        }
        
        // Add link colors if defined
        if ($theme->colors !== null) {
            $yaml .= "link:\n";
            $yaml .= "  font_color: " . ltrim($theme->colors->accent, '#') . "\n\n";
        }

        // Add cover page/title page configuration
        if ($theme->coverPage !== null) {
            $yaml .= "title_page:\n";
            $coverPageConfig = $theme->coverPage->toArray();
            
            foreach ($coverPageConfig as $key => $value) {
                if ($value === null) continue;
                
                if (is_array($value)) {
                    $yaml .= "  {$key}:\n";
                    foreach ($value as $subKey => $subValue) {
                        if ($subValue !== null) {
                            $yaml .= "    {$subKey}: {$subValue}\n";
                        }
                    }
                } else {
                    $yaml .= "  {$key}: {$value}\n";
                }
            }
            $yaml .= "\n";
        }

        // Add header configuration
        if ($theme->header !== null) {
            $yaml .= "header:\n";
            $headerConfig = $theme->header->toArray();
            foreach ($headerConfig as $key => $value) {
                if ($value === null) continue;
                
                if (is_array($value)) {
                    $yaml .= "  {$key}:\n";
                    foreach ($value as $subKey => $subValue) {
                        if (is_array($subValue)) {
                            $yaml .= "    {$subKey}:\n";
                            foreach ($subValue as $subSubKey => $subSubValue) {
                                if ($subSubValue !== null) {
                                    // Quote values that start with special YAML characters
                                    $quotedValue = $this->quoteYamlValue($subSubValue);
                                    $yaml .= "      {$subSubKey}: {$quotedValue}\n";
                                }
                            }
                        } else if ($subValue !== null) {
                            // Quote values that start with special YAML characters
                            $quotedValue = $this->quoteYamlValue($subValue);
                            // Convert underscores to hyphens for asciidoctor-pdf
                            $yamlKey = str_replace('_', '-', $subKey);
                            $yaml .= "    {$yamlKey}: {$quotedValue}\n";
                        }
                    }
                } else {
                    // Convert underscores to hyphens for asciidoctor-pdf
                    $yamlKey = str_replace('_', '-', $key);
                    $yaml .= "  {$yamlKey}: {$value}\n";
                }
            }
            $yaml .= "\n";
        }

        // Add footer configuration
        if ($theme->footer !== null) {
            $yaml .= "footer:\n";
            $footerConfig = $theme->footer->toArray();
            foreach ($footerConfig as $key => $value) {
                if ($value === null) continue;
                
                if (is_array($value)) {
                    $yaml .= "  {$key}:\n";
                    foreach ($value as $subKey => $subValue) {
                        if (is_array($subValue)) {
                            $yaml .= "    {$subKey}:\n";
                            foreach ($subValue as $subSubKey => $subSubValue) {
                                if ($subSubValue !== null) {
                                    // Quote values that start with special YAML characters
                                    $quotedValue = $this->quoteYamlValue($subSubValue);
                                    $yaml .= "      {$subSubKey}: {$quotedValue}\n";
                                }
                            }
                        } else if ($subValue !== null) {
                            // Quote values that start with special YAML characters
                            $quotedValue = $this->quoteYamlValue($subValue);
                            // Convert underscores to hyphens for asciidoctor-pdf
                            $yamlKey = str_replace('_', '-', $subKey);
                            $yaml .= "    {$yamlKey}: {$quotedValue}\n";
                        }
                    }
                } else {
                    // Convert underscores to hyphens for asciidoctor-pdf
                    $yamlKey = str_replace('_', '-', $key);
                    $yaml .= "  {$yamlKey}: {$value}\n";
                }
            }
            $yaml .= "\n";
        }

        // Add TOC configuration
        if ($theme->toc !== null) {
            $yaml .= "toc:\n";
            $tocConfig = $theme->toc->toArray();
            foreach ($tocConfig as $key => $value) {
                if ($value !== null) {
                    // Convert underscores to hyphens for asciidoctor-pdf
                    $yamlKey = str_replace('_', '-', $key);
                    $yaml .= "  {$yamlKey}: {$value}\n";
                }
            }
            $yaml .= "\n";
        }

        // Add custom styles configuration  
        if (!empty($theme->styles)) {
            foreach ($theme->styles as $styleName => $style) {
                $yaml .= "{$styleName}:\n";
                $styleArray = $style->toArray();
                
                foreach ($styleArray as $property => $value) {
                    if ($value === null) continue;
                    
                    if (is_array($value)) {
                        // Handle nested properties like font
                        if (!empty(array_filter($value))) {
                            foreach ($value as $subProperty => $subValue) {
                                if ($subValue !== null) {
                                    // Convert underscores to hyphens for asciidoctor-pdf
                                    $yamlProperty = str_replace('_', '-', $property) . '-' . str_replace('_', '-', $subProperty);
                                    $yaml .= "  {$yamlProperty}: {$subValue}\n";
                                }
                            }
                        }
                    } else {
                        // Convert underscores to hyphens for asciidoctor-pdf
                        $yamlProperty = str_replace('_', '-', $property);
                        $yaml .= "  {$yamlProperty}: {$value}\n";
                    }
                }
                $yaml .= "\n";
            }
        }

        return $yaml;
    }
    
    private function getDefaultAttributes(string $format, bool $hasCustomTheme = false, ?string $doctype = null): array
    {
        $defaults = [
            'icons' => 'font',           // Enable font-based icons for checkboxes, etc.
            'source-highlighter' => 'rouge',  // Syntax highlighting
            'sectanchors' => '',         // Add anchor links to sections
            'idprefix' => '',           // No prefix for IDs
            'idseparator' => '-',       // Use hyphens in IDs
        ];
        
        // PDF-specific defaults - only set pdf-theme if no custom theme is being used
        if ($format === 'pdf' && !$hasCustomTheme) {
            $defaults['pdf-theme'] = 'default';
        }
        
        // Book-specific defaults or explicit chapter signifier override
        if ($doctype === 'book' || $this->chapterSignifier !== null) {
            // Use instance override if set, otherwise use config for book documents
            $chapterSignifier = $this->chapterSignifier ?? config('asciidoctor.book.chapter_signifier', 'Chapter');
            $defaults['chapter-signifier'] = $chapterSignifier;
        }
        
        return $defaults;
    }
    
    private function quoteYamlValue(string $value): string
    {
        // Always quote strings that contain special YAML characters, even if they have attribute references
        if (preg_match('/^[*&%@`\[\{]/', $value) || 
            strpos($value, ': ') !== false ||
            strpos($value, '# ') !== false ||
            strpos($value, ' | ') !== false ||  // Add pipe character check
            preg_match('/^(true|false|null|yes|no|\d+)$/i', $value)) {
            return '"' . str_replace('"', '\"', $value) . '"';
        }
        
        return $value;
    }

    private function generateFontCatalog(ThemeStyle $theme): string
    {
        $yaml = "font:\n";
        $yaml .= "  catalog:\n";
        $yaml .= "    merge: true\n";
        
        // Collect all font families used in the theme
        $usedFonts = $this->collectUsedFonts($theme);
        
        // Get fonts directory path
        $fontsPath = $this->getFontsPath();
        
        // Generate font catalog entries for each used font
        foreach ($usedFonts as $fontFamily) {
            $variants = $this->findFontVariants($fontFamily, $fontsPath);
            if (!empty($variants)) {
                $yaml .= "    {$fontFamily}:\n";
                foreach ($variants as $style => $filename) {
                    $yaml .= "      {$style}: {$filename}\n";
                }
            }
        }
        
        $yaml .= "\n";
        return $yaml;
    }

    private function collectUsedFonts(ThemeStyle $theme): array
    {
        $fonts = [];
        
        // Collect fonts from theme fonts configuration
        if (!empty($theme->fonts)) {
            foreach ($theme->fonts as $fontConfig) {
                if (isset($fontConfig->family)) {
                    $fonts[] = $fontConfig->family;
                }
            }
        }
        
        // Collect fonts from styles configuration
        if (!empty($theme->styles)) {
            foreach ($theme->styles as $style) {
                if ($style->font !== null && isset($style->font->family)) {
                    $fonts[] = $style->font->family;
                }
            }
        }
        
        return array_unique($fonts);
    }

    private function findFontVariants(string $fontFamily, string $fontsPath): array
    {
        $variants = [];
        
        // Define the variant patterns to look for
        $variantPatterns = [
            'normal' => ['-Regular.ttf', '.ttf'],
            'bold' => ['-Bold.ttf'],
            'italic' => ['-Italic.ttf'],
            'bold_italic' => ['-BoldItalic.ttf']
        ];
        
        foreach ($variantPatterns as $style => $patterns) {
            foreach ($patterns as $pattern) {
                $filename = $fontFamily . $pattern;
                $filepath = $fontsPath . '/' . $filename;
                
                if (file_exists($filepath)) {
                    $variants[$style] = $filename;
                    break; // Use the first match for this style
                }
            }
        }
        
        return $variants;
    }

    private function processYamlTheme(string $yamlThemePath): string
    {
        if (!file_exists($yamlThemePath)) {
            throw new InvalidArgumentException("Theme file not found: {$yamlThemePath}");
        }

        // Read the source YAML theme
        $yamlContent = file_get_contents($yamlThemePath);
        try {
            $themeData = Yaml::parse($yamlContent);
        } catch (\Exception $e) {
            throw new InvalidArgumentException("Invalid YAML in theme file: {$yamlThemePath}. Error: " . $e->getMessage());
        }

        // Auto-generate font catalog if missing or incomplete
        $themeData = $this->addFontCatalogToYamlTheme($themeData, $yamlThemePath);
        
        // Resolve asset paths
        $themeData = $this->resolveAssetPaths($themeData, $yamlThemePath);

        // Generate output YAML in templates directory
        $templatesDir = $this->getTemplatesPath();
        if (!is_dir($templatesDir)) {
            mkdir($templatesDir, 0755, true);
        }
        
        $themeName = pathinfo($yamlThemePath, PATHINFO_FILENAME);
        $outputPath = $templatesDir . '/' . $themeName . '.yml';
        
        file_put_contents($outputPath, Yaml::dump($themeData, 4, 2));
        
        return $outputPath;
    }

    private function addFontCatalogToYamlTheme(array $themeData, string $yamlThemePath): array
    {
        // Extract used fonts from the theme
        $usedFonts = $this->extractFontsFromYamlTheme($themeData);
        
        if (empty($usedFonts)) {
            return $themeData;
        }

        // Get fonts directory path
        $fontsPath = $this->getFontsPath();
        
        // Generate font catalog
        $fontCatalog = ['merge' => true];
        
        foreach ($usedFonts as $fontFamily) {
            $variants = $this->findFontVariants($fontFamily, $fontsPath);
            if (!empty($variants)) {
                $fontCatalog[$fontFamily] = $variants;
            }
        }
        
        // Add or enhance font catalog in theme data
        if (!isset($themeData['font'])) {
            $themeData['font'] = [];
        }
        
        $themeData['font']['catalog'] = $fontCatalog;
        
        return $themeData;
    }

    private function extractFontsFromYamlTheme(array $themeData): array
    {
        $fonts = [];
        
        // Extract fonts from various sections
        $this->extractFontsFromSection($themeData, 'base', $fonts);
        $this->extractFontsFromSection($themeData, 'heading', $fonts);
        $this->extractFontsFromSection($themeData, 'code', $fonts);
        $this->extractFontsFromSection($themeData, 'literal', $fonts);
        $this->extractFontsFromSection($themeData, 'caption', $fonts);
        $this->extractFontsFromSection($themeData, 'table', $fonts);
        
        // Extract heading-level specific fonts from the heading section
        $this->extractHeadingFonts($themeData, $fonts);
        
        // Extract fonts from individual heading sections (for backward compatibility)
        $this->extractFontsFromSection($themeData, 'heading1', $fonts);
        $this->extractFontsFromSection($themeData, 'heading2', $fonts);
        $this->extractFontsFromSection($themeData, 'heading3', $fonts);
        $this->extractFontsFromSection($themeData, 'heading4', $fonts);
        $this->extractFontsFromSection($themeData, 'heading5', $fonts);
        $this->extractFontsFromSection($themeData, 'heading6', $fonts);
        
        return array_unique($fonts);
    }

    private function extractFontsFromSection(array $themeData, string $section, array &$fonts): void
    {
        if (isset($themeData[$section]['font-family'])) {
            $fonts[] = $themeData[$section]['font-family'];
        }
    }

    private function extractHeadingFonts(array $themeData, array &$fonts): void
    {
        if (!isset($themeData['heading'])) {
            return;
        }

        $headingSection = $themeData['heading'];
        
        // Check for h1-font-family, h2-font-family, etc.
        for ($i = 1; $i <= 6; $i++) {
            $fontKey = "h{$i}-font-family";
            if (isset($headingSection[$fontKey])) {
                $fonts[] = $headingSection[$fontKey];
            }
        }
    }

    private function resolveAssetPaths(array $themeData, string $yamlThemePath): array
    {
        // Ensure we work with absolute paths
        $yamlThemePath = realpath($yamlThemePath);
        if (!$yamlThemePath) {
            return $themeData; // Return unchanged if path cannot be resolved
        }
        
        $themeDir = dirname($yamlThemePath);
        $themeName = pathinfo($yamlThemePath, PATHINFO_FILENAME);
        $templatesDir = realpath($this->getTemplatesPath());
        
        // Calculate relative path from templates directory to themes directory
        $relativePath = $this->getRelativePath($templatesDir, $themeDir);
        
        // Resolve logo paths in title_page section
        if (isset($themeData['title_page']['logo']['image'])) {
            $imageRef = $themeData['title_page']['logo']['image'];
            
            // Look for image references that need path resolution
            if (preg_match('/image:([^\\[]+)/', $imageRef, $matches)) {
                $imagePath = $matches[1];
                
                // If the path starts with the theme name, make it relative to the generated YAML
                if (strpos($imagePath, $themeName . '/') === 0) {
                    $newPath = $relativePath . '/' . $imagePath;
                    $themeData['title_page']['logo']['image'] = str_replace(
                        'image:' . $imagePath,
                        'image:' . $newPath,
                        $imageRef
                    );
                }
            }
        }
        
        return $themeData;
    }

    /**
     * Calculate the relative path from one directory to another
     */
    private function getRelativePath(string $from, string $to): string
    {
        $from = rtrim($from, '/');
        $to = rtrim($to, '/');
        
        $fromParts = explode('/', $from);
        $toParts = explode('/', $to);
        
        // Find common path prefix
        $commonLength = 0;
        $minLength = min(count($fromParts), count($toParts));
        for ($i = 0; $i < $minLength; $i++) {
            if ($fromParts[$i] === $toParts[$i]) {
                $commonLength++;
            } else {
                break;
            }
        }
        
        // Calculate path
        $relativeDepth = count($fromParts) - $commonLength;
        $relativePath = str_repeat('../', $relativeDepth);
        $relativePath .= implode('/', array_slice($toParts, $commonLength));
        
        return $relativePath ?: '.';
    }

    private function buildCommandArgsForYaml(
        string $input,
        string $output,
        string $format,
        ?string $themeFile,
        array $attributes,
        ?string $safeMode
    ): array {
        $args = ['-o', $output];
        
        // Backend format
        if ($format === 'html5') {
            $args[] = '-b';
            $args[] = 'html5';
        } elseif ($format !== 'html') {
            $args[] = '-b';
            $args[] = $format;
        }
        
        // Safe mode
        if ($safeMode !== null) {
            $args[] = '-S';
            $args[] = $safeMode;
        }
        
        // Theme file
        if ($themeFile !== null) {
            $args[] = '--theme=' . $themeFile;
        }
        
        // Add pdf-fontsdir attribute to point to our custom fonts
        if ($format === 'pdf') {
            $args[] = '-a';
            $args[] = 'pdf-fontsdir=' . $this->getFontsPath();
        }
        
        // Attributes
        foreach ($attributes as $key => $value) {
            $args[] = '-a';
            if (is_bool($value)) {
                $args[] = $value ? $key : "!{$key}";
            } else {
                $args[] = "{$key}={$value}";
            }
        }

        // Input file (last)
        $args[] = $input;

        return $args;
    }
}