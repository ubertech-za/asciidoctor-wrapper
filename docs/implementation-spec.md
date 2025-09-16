# Asciidoctor Wrapper Package - Implementation Specification

## Overview

The `ubertech-za/asciidoctor-wrapper` package provides a PHP wrapper around the Asciidoctor toolchain with advanced styling and theming capabilities. This package enables developers to programmatically control Asciidoctor's styling through PHP style objects and JSON configuration files.

## Architecture

### Core Components

#### 1. AsciidoctorWrapper
- **Purpose**: Main wrapper class for executing Asciidoctor commands
- **Responsibilities**:
  - Execute `asciidoctor` and `asciidoctor-pdf` commands
  - Pass configuration and styling options to Asciidoctor
  - Handle different output formats (HTML, PDF, DOCX, etc.)
  - Validate executable paths and availability

#### 2. StyleManager
- **Purpose**: Manages style objects and configuration persistence
- **Responsibilities**:
  - Create, read, update, and delete style configurations
  - Export style objects to JSON format
  - Import style configurations from JSON files
  - Validate style object structure
  - Map style objects to Asciidoctor configuration format

#### 3. FontManager
- **Purpose**: Handles custom font management
- **Responsibilities**:
  - Register custom font paths
  - Validate font file availability
  - Generate font-face CSS for HTML output
  - Configure PDF font embedding settings

#### 4. Style Objects System
- **Purpose**: PHP objects representing styling configuration
- **Components**:
  - `FontStyle`: Font family, size, weight, style properties
  - `ColorStyle`: Text, background, border color definitions
  - `ElementStyle`: Composite styling for specific elements
  - `ThemeStyle`: Complete theme configuration

## Configuration Structure

### JSON Configuration Format

```json
{
  "extends": "default-theme",
  "executables": {
    "asciidoctor": "/usr/local/bin/asciidoctor",
    "asciidoctor_pdf": "/usr/local/bin/asciidoctor-pdf"
  },
  "fonts": {
    "primary": {
      "family": "Inter",
      "regular": "/path/to/Inter-Regular.ttf",
      "bold": "/path/to/Inter-Bold.ttf",
      "italic": "/path/to/Inter-Italic.ttf"
    },
    "mono": {
      "family": "JetBrains Mono",
      "regular": "/path/to/JetBrainsMono-Regular.ttf"
    }
  },
  "colors": {
    "primary": "#2563eb",
    "secondary": "#64748b",
    "accent": "#059669",
    "text": "#0f172a",
    "background": "#ffffff"
  },
  "styles": {
    "document": {
      "font_family": "primary",
      "font_size": "11pt",
      "line_height": "1.5",
      "color": "text",
      "background_color": "background"
    },
    "heading1": {
      "font_family": "primary",
      "font_size": "24pt",
      "font_weight": "bold",
      "color": "primary",
      "margin_top": "20pt",
      "margin_bottom": "10pt"
    },
    "heading2": {
      "font_family": "primary",
      "font_size": "20pt",
      "font_weight": "bold",
      "color": "primary",
      "margin_top": "16pt",
      "margin_bottom": "8pt"
    },
    "code_block": {
      "font_family": "mono",
      "font_size": "9pt",
      "background_color": "#f8fafc",
      "border": "1pt solid #e2e8f0",
      "padding": "8pt"
    },
    "table_header": {
      "font_weight": "bold",
      "background_color": "#f1f5f9",
      "color": "text"
    }
  }
}
```

### Theme Inheritance and Extension

The `extends` property allows a theme to inherit from another theme configuration, enabling:

1. **Built-in Theme Extension**: Extend predefined Asciidoctor themes
2. **Custom Theme Inheritance**: Build upon existing custom themes
3. **Selective Overrides**: Only specify properties that need to be changed

#### Built-in Asciidoctor Themes

Support for extending standard Asciidoctor themes:

- `default` - Asciidoctor's default styling
- `default-with-fallback-font` - Default with system font fallbacks
- `default-for-print` - Optimized for print output
- Custom themes from `asciidoctor-pdf-cjk` extension
- User-defined themes in the themes directory

#### Theme Resolution Process

1. **Load Base Theme**: If `extends` is specified, load the base theme configuration
2. **Merge Configurations**: Deep merge current configuration over base theme
3. **Resolve References**: Process font and color references
4. **Validate**: Ensure all required properties are defined

#### Example: Extending Default Theme

```json
{
  "extends": "default",
  "colors": {
    "primary": "#1e40af",
    "accent": "#dc2626"
  },
  "styles": {
    "heading1": {
      "color": "primary",
      "font_size": "28pt"
    },
    "code_block": {
      "background_color": "#f8fafc"
    }
  }
}
```

#### Example: Chain Inheritance

```json
{
  "extends": "corporate-base",
  "colors": {
    "primary": "#brand-blue"
  }
}
```

Where `corporate-base.json` might extend the default theme:

```json
{
  "extends": "default",
  "fonts": {
    "primary": {
      "family": "Corporate Sans",
      "regular": "/fonts/corporate-sans-regular.ttf"
    }
  }
}
```

### Style Object Classes

#### FontStyle
```php
class FontStyle
{
    public function __construct(
        public string $family,
        public string $size = '11pt',
        public string $weight = 'normal',
        public string $style = 'normal',
        public ?string $regularPath = null,
        public ?string $boldPath = null,
        public ?string $italicPath = null
    ) {}
}
```

#### ColorStyle
```php
class ColorStyle
{
    public function __construct(
        public string $primary,
        public string $secondary,
        public string $accent,
        public string $text,
        public string $background
    ) {}
}
```

#### ElementStyle
```php
class ElementStyle
{
    public function __construct(
        public ?FontStyle $font = null,
        public ?string $color = null,
        public ?string $backgroundColor = null,
        public ?string $border = null,
        public ?string $padding = null,
        public ?string $margin = null,
        public array $customProperties = []
    ) {}
}
```

## API Design

### Basic Usage

```php
use UbertechZa\AsciidoctorWrapper\AsciidoctorWrapper;
use UbertechZa\AsciidoctorWrapper\StyleManager;

// Initialize wrapper with custom executable paths
$wrapper = new AsciidoctorWrapper(
    asciidoctorPath: '/usr/local/bin/asciidoctor',
    asciidoctorPdfPath: '/usr/local/bin/asciidoctor-pdf'
);

// Load style configuration with theme extension
$styleManager = new StyleManager();
$config = $styleManager->loadFromJson('/path/to/corporate-theme.json'); // extends "default"

// Convert document with styling
$output = $wrapper->convert(
    input: '/path/to/document.adoc',
    output: '/path/to/output.pdf',
    format: 'pdf',
    styleConfig: $config
);

// Alternative: Create theme programmatically with inheritance
$config = $styleManager->createTheme()
    ->extending('default-for-print')
    ->withColors(['primary' => '#2563eb'])
    ->withFont('heading', 'Inter', '18pt', 'bold')
    ->build();
```

### Laravel Integration

```php
use UbertechZa\AsciidoctorWrapper\Facades\Asciidoctor;

// Using facade with theme that extends built-in theme
$output = Asciidoctor::convert(
    input: 'document.adoc',
    output: 'output.pdf',
    format: 'pdf',
    theme: 'corporate' // This theme extends 'default-for-print'
);

// Create theme extending built-in theme
Asciidoctor::createTheme('my-print-theme')
    ->extending('default-for-print')
    ->withColors(['primary' => '#1e40af'])
    ->save();

// Using dependency injection
class DocumentController extends Controller
{
    public function convert(AsciidoctorWrapper $asciidoctor)
    {
        return $asciidoctor->convert(
            input: request('input_file'),
            format: request('format', 'pdf'),
            theme: request('theme', 'default')
        );
    }
}
```

## Output Format Support

### HTML Output
- Custom CSS generation from style objects
- Font-face declarations for custom fonts
- Responsive design support
- Theme switching capabilities

### PDF Output
- Font embedding configuration
- Page layout and margins
- Header/footer customization
- Print-specific styling

### Other Formats
- DOCX: Limited styling through Asciidoctor's built-in support
- Man pages: Text-based formatting
- EPUB: E-book specific styling

## File Structure

```
packages/asciidoctor-wrapper/
├── src/
│   ├── AsciidoctorWrapper.php          # Main wrapper class
│   ├── StyleManager.php                # Style configuration management
│   ├── FontManager.php                 # Custom font handling
│   ├── Style/
│   │   ├── FontStyle.php               # Font styling objects
│   │   ├── ColorStyle.php              # Color definitions
│   │   ├── ElementStyle.php            # Element-specific styling
│   │   └── ThemeStyle.php              # Complete theme configuration
│   ├── Contracts/
│   │   ├── StyleConfigInterface.php    # Style configuration contract
│   │   └── ConverterInterface.php      # Converter contract
│   ├── Laravel/
│   │   └── AsciidoctorWrapperServiceProvider.php
│   └── Facades/
│       └── Asciidoctor.php
├── config/
│   └── asciidoctor.php                 # Default Laravel configuration
├── tests/
│   ├── Unit/                           # Unit tests
│   ├── Feature/                        # Integration tests
│   └── fixtures/                       # Test files and configurations
└── docs/
    ├── implementation-spec.md          # This document
    └── examples/                       # Usage examples
```

## Testing Strategy

### Unit Tests
- Style object creation and validation
- JSON configuration parsing
- Font path validation
- Color value parsing

### Feature Tests
- End-to-end document conversion
- Multiple output format testing
- Custom theme application
- Laravel integration testing

### Fixtures
- Sample AsciiDoc documents
- Test theme configurations
- Expected output files for comparison

## Development Phases

### Phase 1: Core Infrastructure
1. Basic AsciidoctorWrapper implementation
2. Style object classes
3. JSON configuration parsing
4. Basic conversion functionality

### Phase 2: Styling System
1. Complete style object implementation
2. Style-to-Asciidoctor configuration mapping
3. Theme inheritance and extension system
4. Custom font support
5. Color palette management

### Phase 3: Laravel Integration
1. Service provider implementation
2. Configuration publishing
3. Facade implementation
4. Artisan commands for style management

### Phase 4: Advanced Features
1. Fluent theme builder API
2. Theme validation and linting
3. Responsive styling for HTML output
4. Advanced PDF styling options
5. Performance optimization and caching

## Dependencies

### Required
- PHP 8.2+
- ext-json for JSON handling
- Asciidoctor (external binary)
- Asciidoctor-PDF (external binary, optional)

### Optional (Laravel Integration)
- illuminate/support
- illuminate/config
- illuminate/filesystem

## Configuration

### Laravel Configuration File
```php
// config/asciidoctor.php
return [
    'executables' => [
        'asciidoctor' => env('ASCIIDOCTOR_PATH', '/usr/local/bin/asciidoctor'),
        'asciidoctor_pdf' => env('ASCIIDOCTOR_PDF_PATH', '/usr/local/bin/asciidoctor-pdf'),
    ],
    
    'default_theme' => env('ASCIIDOCTOR_DEFAULT_THEME', 'default'),
    
    'themes_path' => resource_path('asciidoctor/themes'),
    
    'fonts_path' => resource_path('asciidoctor/fonts'),
    
    'output_path' => storage_path('app/documents'),

    /*
    |--------------------------------------------------------------------------
    | Built-in Theme Support
    |--------------------------------------------------------------------------
    |
    | Configuration for extending built-in Asciidoctor themes. These themes
    | are resolved from Asciidoctor's built-in theme system.
    |
    */
    'builtin_themes' => [
        'default' => true,
        'default-with-fallback-font' => true,
        'default-for-print' => true,
    ],
    
    'cache_enabled' => env('ASCIIDOCTOR_CACHE_ENABLED', true),
];
```

## Future Enhancements

1. **Theme Marketplace**: Repository of community themes
2. **Visual Theme Editor**: Web-based WYSIWYG theme creator
3. **Template Integration**: Predefined document templates with styling
4. **Performance Caching**: Compiled style caching system
5. **Multi-language Support**: Localized styling configurations