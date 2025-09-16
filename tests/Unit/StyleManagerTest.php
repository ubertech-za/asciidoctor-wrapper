<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\StyleManager;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;
use UbertechZa\AsciidoctorWrapper\Contracts\ThemeResolverInterface;

beforeEach(function () {
    $this->styleManager = new StyleManager();
    $this->tempDir = sys_get_temp_dir() . '/asciidoctor-wrapper-tests';
    if (!is_dir($this->tempDir)) {
        mkdir($this->tempDir, 0755, true);
    }
});

afterEach(function () {
    if (is_dir($this->tempDir)) {
        array_map('unlink', glob("$this->tempDir/*"));
        rmdir($this->tempDir);
    }
});

it('can load theme from JSON file', function () {
    $jsonContent = json_encode([
        'name' => 'test-theme',
        'colors' => [
            'primary' => '#2563eb',
            'secondary' => '#64748b',
            'accent' => '#059669',
            'text' => '#0f172a',
            'background' => '#ffffff'
        ],
        'fonts' => [
            'primary' => [
                'family' => 'Inter',
                'size' => '11pt'
            ]
        ],
        'styles' => [
            'document' => [
                'color' => '#0f172a'
            ]
        ]
    ]);
    
    $jsonFile = $this->tempDir . '/test-theme.json';
    file_put_contents($jsonFile, $jsonContent);
    
    $theme = $this->styleManager->loadFromJson($jsonFile);
    
    expect($theme)->toBeInstanceOf(ThemeStyle::class)
        ->and($theme->name)->toBe('test-theme')
        ->and($theme->colors->primary)->toBe('#2563eb')
        ->and($theme->fonts['primary']->family)->toBe('Inter')
        ->and($theme->styles['document']->color)->toBe('#0f172a');
});

it('throws exception when JSON file does not exist', function () {
    expect(fn () => $this->styleManager->loadFromJson('/nonexistent/file.json'))
        ->toThrow(InvalidArgumentException::class, 'Theme file not found');
});

it('throws exception when JSON is invalid', function () {
    $invalidJson = '{ "name": "test", invalid json }';
    $jsonFile = $this->tempDir . '/invalid.json';
    file_put_contents($jsonFile, $invalidJson);
    
    expect(fn () => $this->styleManager->loadFromJson($jsonFile))
        ->toThrow(InvalidArgumentException::class, 'Invalid JSON in theme file');
});

it('can save theme to JSON file', function () {
    $theme = new ThemeStyle(
        name: 'save-test',
        colors: new ColorStyle('#ff0000', '#00ff00', '#0000ff', '#000000', '#ffffff')
    );
    
    $jsonFile = $this->tempDir . '/save-test.json';
    $this->styleManager->saveToJson($theme, $jsonFile);
    
    expect(file_exists($jsonFile))->toBeTrue();
    
    $content = json_decode(file_get_contents($jsonFile), true);
    expect($content['name'])->toBe('save-test')
        ->and($content['colors']['primary'])->toBe('#ff0000');
});

it('can resolve theme with extends property', function () {
    // Create base theme
    $baseTheme = json_encode([
        'name' => 'base',
        'colors' => [
            'primary' => '#000000',
            'secondary' => '#111111',
            'accent' => '#222222',
            'text' => '#333333',
            'background' => '#ffffff'
        ],
        'fonts' => [
            'primary' => ['family' => 'Arial']
        ]
    ]);
    file_put_contents($this->tempDir . '/base.json', $baseTheme);
    
    // Create extending theme
    $childTheme = json_encode([
        'name' => 'child',
        'extends' => 'base',
        'colors' => [
            'primary' => '#ff0000', // override
            'secondary' => '#111111',
            'accent' => '#222222',
            'text' => '#333333',
            'background' => '#ffffff'
        ]
    ]);
    file_put_contents($this->tempDir . '/child.json', $childTheme);
    
    $this->styleManager->setThemesPath($this->tempDir);
    $theme = $this->styleManager->loadFromJson($this->tempDir . '/child.json');
    
    expect($theme->name)->toBe('child')
        ->and($theme->extends)->toBe('base')
        ->and($theme->colors->primary)->toBe('#ff0000') // overridden
        ->and($theme->fonts['primary']->family)->toBe('Arial'); // inherited
});

it('can resolve built-in themes', function () {
    $resolver = Mockery::mock(ThemeResolverInterface::class);
    $resolver->shouldReceive('isBuiltinTheme')
        ->with('default')
        ->andReturn(true);
    $resolver->shouldReceive('resolveBuiltinTheme')
        ->with('default')
        ->andReturn(new ThemeStyle(
            name: 'default',
            colors: new ColorStyle('#000', '#111', '#222', '#333', '#fff')
        ));
    
    $this->styleManager->setThemeResolver($resolver);
    
    $childTheme = json_encode([
        'name' => 'child',
        'extends' => 'default',
        'colors' => [
            'primary' => '#ff0000',
            'secondary' => '#111',
            'accent' => '#222',
            'text' => '#333',
            'background' => '#fff'
        ]
    ]);
    file_put_contents($this->tempDir . '/child.json', $childTheme);
    
    $theme = $this->styleManager->loadFromJson($this->tempDir . '/child.json');
    
    expect($theme->colors->primary)->toBe('#ff0000'); // overridden
});

it('can create fluent theme builder', function () {
    $builder = $this->styleManager->createTheme();
    
    expect($builder)->toBeInstanceOf(\UbertechZa\AsciidoctorWrapper\Builder\ThemeBuilder::class);
});

it('throws exception for circular theme inheritance', function () {
    // Theme A extends B
    $themeA = json_encode(['name' => 'A', 'extends' => 'B']);
    file_put_contents($this->tempDir . '/A.json', $themeA);
    
    // Theme B extends A (circular)
    $themeB = json_encode(['name' => 'B', 'extends' => 'A']);
    file_put_contents($this->tempDir . '/B.json', $themeB);
    
    $this->styleManager->setThemesPath($this->tempDir);
    
    expect(fn () => $this->styleManager->loadFromJson($this->tempDir . '/A.json'))
        ->toThrow(InvalidArgumentException::class, 'Circular theme inheritance detected');
});

it('can validate theme structure', function () {
    $validTheme = new ThemeStyle(
        name: 'valid',
        colors: new ColorStyle('#000', '#111', '#222', '#333', '#fff')
    );
    
    $isValid = $this->styleManager->validateTheme($validTheme);
    
    expect($isValid)->toBeTrue();
});

it('can detect invalid theme structure', function () {
    $invalidTheme = new ThemeStyle(
        name: 'invalid',
        colors: null // missing required colors
    );
    
    $isValid = $this->styleManager->validateTheme($invalidTheme);
    
    expect($isValid)->toBeFalse();
});

it('can get validation errors', function () {
    $invalidTheme = new ThemeStyle(name: null); // missing name and colors
    
    $this->styleManager->validateTheme($invalidTheme);
    $errors = $this->styleManager->getValidationErrors();
    
    expect($errors)->toContain('Theme name is required')
        ->and($errors)->toContain('Colors configuration is required');
});