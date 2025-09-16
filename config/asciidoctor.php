<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Asciidoctor Executables
    |--------------------------------------------------------------------------
    |
    | Configure the paths to your Asciidoctor executables. These can be
    | absolute paths or commands available in your system's PATH.
    |
    */
    'executables' => [
        'asciidoctor' => env('ASCIIDOCTOR_PATH', 'asciidoctor'),
        'asciidoctor_pdf' => env('ASCIIDOCTOR_PDF_PATH', 'asciidoctor-pdf'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Theme
    |--------------------------------------------------------------------------
    |
    | The default theme to use when no specific theme is requested.
    | This should correspond to a JSON file in the themes_path directory.
    |
    */
    'default_theme' => env('ASCIIDOCTOR_DEFAULT_THEME', 'default-with-font-fallbacks'),

    /*
    |--------------------------------------------------------------------------
    | Themes Path
    |--------------------------------------------------------------------------
    |
    | Directory where theme JSON files are stored. Themes define the styling
    | configuration for different document types and purposes.
    |
    */
    'themes_path' => env('ASCIIDOCTOR_THEMES_PATH', storage_path('asciidoc/themes')),

    /*
    |--------------------------------------------------------------------------
    | Templates Path
    |--------------------------------------------------------------------------
    |
    | Directory where AsciiDoc template files are stored. These can be used
    | as base templates for document generation.
    |
    */
    'templates_path' => env('ASCIIDOCTOR_TEMPLATES_PATH', storage_path('asciidoc/templates')),

    /*
    |--------------------------------------------------------------------------
    | Fonts Path
    |--------------------------------------------------------------------------
    |
    | Directory where custom fonts are stored. These fonts can be referenced
    | in theme configurations and will be embedded in PDF outputs.
    | Can be overridden with ASCIIDOCTOR_FONTS_PATH environment variable.
    |
    */
    'fonts_path' => env('ASCIIDOCTOR_FONTS_PATH', storage_path('asciidoc/fonts')),

    /*
    |--------------------------------------------------------------------------
    | Output Path
    |--------------------------------------------------------------------------
    |
    | Default directory for generated documents when no specific output
    | path is provided.
    |
    */
    'output_path' => env('ASCIIDOCTOR_OUTPUT_PATH', storage_path('asciidoc/documents')),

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

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Enable caching of compiled styles and configurations to improve
    | performance for repeated conversions.
    |
    */
    'cache' => [
        'enabled' => env('ASCIIDOCTOR_CACHE_ENABLED', true),
        'path' => storage_path('app/asciidoctor/cache'),
        'ttl' => env('ASCIIDOCTOR_CACHE_TTL', 3600), // 1 hour
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Style Configuration
    |--------------------------------------------------------------------------
    |
    | Basic styling defaults that can be overridden by themes.
    |
    */
    'defaults' => [
        'fonts' => [
            'primary' => [
                'family' => 'Inter',
                'size' => '11pt',
                'weight' => 'normal',
            ],
            'mono' => [
                'family' => 'JetBrains Mono',
                'size' => '9pt',
                'weight' => 'normal',
            ],
        ],
        'colors' => [
            'primary' => '#2563eb',
            'secondary' => '#64748b',
            'accent' => '#059669',
            'text' => '#0f172a',
            'background' => '#ffffff',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Book Settings
    |--------------------------------------------------------------------------
    |
    | Configuration specific to book document types.
    |
    */
    'book' => [
        'chapter_signifier' => env('ASCIIDOCTOR_CHAPTER_SIGNIFIER', 'Chapter'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Processing Options
    |--------------------------------------------------------------------------
    |
    | Global options for document processing.
    |
    */
    'processing' => [
        'safe_mode' => env('ASCIIDOCTOR_SAFE_MODE', 'safe'),
        'source_highlighter' => env('ASCIIDOCTOR_HIGHLIGHTER', 'rouge'),
        'attributes' => [
            'source-highlighter' => 'rouge',
            'rouge-style' => 'github',
            'icons' => 'font',
            'sectanchors' => '',
            'idprefix' => '',
            'idseparator' => '-',
        ],
    ],
];