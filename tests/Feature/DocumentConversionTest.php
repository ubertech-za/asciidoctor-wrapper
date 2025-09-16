<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\AsciidoctorWrapper;
use UbertechZa\AsciidoctorWrapper\StyleManager;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;
use UbertechZa\AsciidoctorWrapper\Style\ElementStyle;

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir() . '/asciidoctor-wrapper-feature-tests';
    if (!is_dir($this->tempDir)) {
        mkdir($this->tempDir, 0755, true);
    }
    
    $this->wrapper = new AsciidoctorWrapper();
    $this->styleManager = new StyleManager();
});

afterEach(function () {
    if (is_dir($this->tempDir)) {
        array_map('unlink', glob("$this->tempDir/*.*"));
        rmdir($this->tempDir);
    }
});

it('can perform end-to-end HTML conversion', function () {
    $asciidocContent = <<<'ADOC'
= Test Document
John Doe
v1.0, 2024-01-01

== Introduction

This is a test document with *bold* and _italic_ text.

=== Code Example

[source,php]
----
<?php
echo "Hello, World!";
?>
----

== Conclusion

This concludes our test document.
ADOC;

    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.html';
    
    file_put_contents($inputFile, $asciidocContent);
    
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html'
    );
    
    expect($result['success'])->toBeTrue()
        ->and(file_exists($outputFile))->toBeTrue();
    
    $htmlContent = file_get_contents($outputFile);
    expect($htmlContent)->toContain('<h1>Test Document</h1>')
        ->and($htmlContent)->toContain('<h2 id="_introduction">Introduction</h2>')
        ->and($htmlContent)->toContain('<strong>bold</strong>')
        ->and($htmlContent)->toContain('<em>italic</em>');
})->skip('Requires asciidoctor executable to be installed');

it('can perform end-to-end PDF conversion with theme', function () {
    $theme = new ThemeStyle(
        name: 'test-pdf-theme',
        colors: new ColorStyle('#2563eb', '#64748b', '#059669', '#0f172a', '#ffffff'),
        fonts: [
            'primary' => new FontStyle('Inter', '11pt', 'normal'),
            'heading' => new FontStyle('Inter', '18pt', 'bold')
        ],
        styles: [
            'document' => new ElementStyle(color: '#0f172a'),
            'heading1' => new ElementStyle(color: '#2563eb')
        ]
    );
    
    $asciidocContent = <<<'ADOC'
= PDF Test Document
:author: Test Author
:docdate: 2024-01-01

== Chapter 1

This document will be converted to PDF using a custom theme.

The theme includes custom colors and fonts.

=== Section 1.1

Some content with custom styling.
ADOC;

    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.pdf';
    
    file_put_contents($inputFile, $asciidocContent);
    
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'pdf',
        theme: $theme
    );
    
    expect($result['success'])->toBeTrue()
        ->and(file_exists($outputFile))->toBeTrue();
    
    // Check that PDF file has content (basic validation)
    $pdfContent = file_get_contents($outputFile);
    expect($pdfContent)->toContain('%PDF') // PDF header
        ->and(strlen($pdfContent))->toBeGreaterThan(1000); // Has reasonable content
})->skip('Requires asciidoctor-pdf executable to be installed');

it('can convert with theme inheritance', function () {
    // Create base theme
    $baseTheme = new ThemeStyle(
        name: 'base-theme',
        colors: new ColorStyle('#000000', '#333333', '#666666', '#0f172a', '#ffffff'),
        fonts: ['primary' => new FontStyle('Arial', '12pt')]
    );
    
    $baseThemeFile = $this->tempDir . '/base-theme.json';
    $this->styleManager->saveToJson($baseTheme, $baseThemeFile);
    
    // Create extending theme
    $extendingThemeData = [
        'name' => 'corporate-theme',
        'extends' => 'base-theme',
        'colors' => [
            'primary' => '#2563eb', // override primary
            'secondary' => '#333333',
            'accent' => '#666666',
            'text' => '#0f172a',
            'background' => '#ffffff'
        ],
        'styles' => [
            'heading1' => [
                'color' => '#2563eb'
            ]
        ]
    ];
    
    $extendingThemeFile = $this->tempDir . '/corporate-theme.json';
    file_put_contents($extendingThemeFile, json_encode($extendingThemeData));
    
    $this->styleManager->setThemesPath($this->tempDir);
    $resolvedTheme = $this->styleManager->loadFromJson($extendingThemeFile);
    
    $asciidocContent = <<<'ADOC'
= Corporate Document

== Important Section

This uses the corporate theme which extends the base theme.
ADOC;

    $inputFile = $this->tempDir . '/corporate.adoc';
    $outputFile = $this->tempDir . '/corporate.html';
    
    file_put_contents($inputFile, $asciidocContent);
    
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html',
        theme: $resolvedTheme
    );
    
    expect($result['success'])->toBeTrue()
        ->and($resolvedTheme->colors->primary)->toBe('#2563eb') // overridden
        ->and($resolvedTheme->fonts['primary']->family)->toBe('Arial'); // inherited
})->skip('Requires asciidoctor executable to be installed');

it('can handle theme with custom fonts', function () {
    $theme = new ThemeStyle(
        name: 'font-test-theme',
        colors: new ColorStyle('#000', '#111', '#222', '#333', '#fff'),
        fonts: [
            'primary' => new FontStyle(
                family: 'Custom Font',
                size: '12pt',
                regularPath: $this->tempDir . '/custom-regular.ttf',
                boldPath: $this->tempDir . '/custom-bold.ttf'
            )
        ]
    );
    
    // Create dummy font files
    file_put_contents($this->tempDir . '/custom-regular.ttf', 'dummy font data');
    file_put_contents($this->tempDir . '/custom-bold.ttf', 'dummy font data');
    
    $asciidocContent = "= Font Test\n\nThis document uses custom fonts.";
    $inputFile = $this->tempDir . '/font-test.adoc';
    $outputFile = $this->tempDir . '/font-test.pdf';
    
    file_put_contents($inputFile, $asciidocContent);
    
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'pdf',
        theme: $theme
    );
    
    expect($result['success'])->toBeTrue();
})->skip('Requires asciidoctor-pdf executable to be installed');

it('can validate asciidoc content before conversion', function () {
    $invalidContent = "= Invalid Document\n\n<<missing-reference>>";
    $inputFile = $this->tempDir . '/invalid.adoc';
    
    file_put_contents($inputFile, $invalidContent);
    
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $this->tempDir . '/invalid.html',
        format: 'html'
    );
    
    // Should succeed but may contain warnings
    expect($result)->toHaveKeys(['success', 'output', 'exit_code']);
})->skip('Requires asciidoctor executable to be installed');

it('can handle large documents efficiently', function () {
    $largeContent = "= Large Document\n\n";
    
    // Generate large content
    for ($i = 1; $i <= 100; $i++) {
        $largeContent .= "== Section $i\n\n";
        $largeContent .= "This is section $i with some content.\n\n";
        for ($j = 1; $j <= 10; $j++) {
            $largeContent .= "Paragraph $j in section $i. ";
            $largeContent .= "Lorem ipsum dolor sit amet, consectetur adipiscing elit. ";
            $largeContent .= "Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.\n\n";
        }
    }
    
    $inputFile = $this->tempDir . '/large.adoc';
    $outputFile = $this->tempDir . '/large.html';
    
    file_put_contents($inputFile, $largeContent);
    
    $startTime = microtime(true);
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html'
    );
    $endTime = microtime(true);
    
    $processingTime = $endTime - $startTime;
    
    expect($result['success'])->toBeTrue()
        ->and($processingTime)->toBeLessThan(30) // Should complete within 30 seconds
        ->and(file_exists($outputFile))->toBeTrue();
})->skip('Requires asciidoctor executable to be installed');

it('can convert with custom attributes', function () {
    $asciidocContent = <<<'ADOC'
= Document with TOC
:toc: left
:numbered:
:source-highlighter: rouge

== Introduction

This document has a table of contents.

== Code Sample

[source,php]
----
echo "Hello World";
----

== Conclusion

End of document.
ADOC;

    $inputFile = $this->tempDir . '/toc-test.adoc';
    $outputFile = $this->tempDir . '/toc-test.html';
    
    file_put_contents($inputFile, $asciidocContent);
    
    $result = $this->wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html',
        attributes: [
            'toc' => 'left',
            'numbered' => true,
            'source-highlighter' => 'rouge'
        ]
    );
    
    expect($result['success'])->toBeTrue();
    
    if (file_exists($outputFile)) {
        $htmlContent = file_get_contents($outputFile);
        expect($htmlContent)->toContain('toc');
    }
})->skip('Requires asciidoctor executable to be installed');