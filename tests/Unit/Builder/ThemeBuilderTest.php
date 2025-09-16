<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\Builder\ThemeBuilder;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;
use UbertechZa\AsciidoctorWrapper\Style\ElementStyle;

it('can create empty theme builder', function () {
    $builder = new ThemeBuilder();
    
    expect($builder)->toBeInstanceOf(ThemeBuilder::class);
});

it('can set theme name', function () {
    $builder = new ThemeBuilder();
    $result = $builder->name('test-theme');
    
    expect($result)->toBe($builder) // fluent interface
        ->and($builder->getName())->toBe('test-theme');
});

it('can set extending theme', function () {
    $builder = new ThemeBuilder();
    $result = $builder->extending('default');
    
    expect($result)->toBe($builder)
        ->and($builder->getExtends())->toBe('default');
});

it('can set colors', function () {
    $builder = new ThemeBuilder();
    $colors = [
        'primary' => '#2563eb',
        'secondary' => '#64748b',
        'accent' => '#059669',
        'text' => '#0f172a',
        'background' => '#ffffff'
    ];
    
    $result = $builder->withColors($colors);
    
    expect($result)->toBe($builder)
        ->and($builder->getColors())->toBe($colors);
});

it('can add individual color', function () {
    $builder = new ThemeBuilder();
    $result = $builder->withColor('primary', '#ff0000');
    
    expect($result)->toBe($builder)
        ->and($builder->getColors()['primary'])->toBe('#ff0000');
});

it('can set font', function () {
    $builder = new ThemeBuilder();
    $result = $builder->withFont('heading', 'Inter', '18pt', 'bold');
    
    expect($result)->toBe($builder);
    
    $fonts = $builder->getFonts();
    expect($fonts)->toHaveKey('heading')
        ->and($fonts['heading'])->toBeInstanceOf(FontStyle::class)
        ->and($fonts['heading']->family)->toBe('Inter')
        ->and($fonts['heading']->size)->toBe('18pt')
        ->and($fonts['heading']->weight)->toBe('bold');
});

it('can set element style', function () {
    $builder = new ThemeBuilder();
    $result = $builder->withElementStyle('paragraph', [
        'color' => '#333333',
        'font' => ['family' => 'Arial', 'size' => '11pt']
    ]);
    
    expect($result)->toBe($builder);
    
    $styles = $builder->getStyles();
    expect($styles)->toHaveKey('paragraph')
        ->and($styles['paragraph'])->toBeInstanceOf(ElementStyle::class)
        ->and($styles['paragraph']->color)->toBe('#333333')
        ->and($styles['paragraph']->font->family)->toBe('Arial');
});

it('can build theme style', function () {
    $builder = new ThemeBuilder();
    $theme = $builder
        ->name('test-theme')
        ->extending('default')
        ->withColors([
            'primary' => '#2563eb',
            'secondary' => '#64748b',
            'accent' => '#059669',
            'text' => '#0f172a',
            'background' => '#ffffff'
        ])
        ->withFont('heading', 'Inter', '18pt', 'bold')
        ->withElementStyle('document', ['color' => '#0f172a'])
        ->build();
    
    expect($theme)->toBeInstanceOf(ThemeStyle::class)
        ->and($theme->name)->toBe('test-theme')
        ->and($theme->extends)->toBe('default')
        ->and($theme->colors)->toBeInstanceOf(ColorStyle::class)
        ->and($theme->colors->primary)->toBe('#2563eb')
        ->and($theme->fonts)->toHaveKey('heading')
        ->and($theme->styles)->toHaveKey('document');
});

it('can chain multiple operations', function () {
    $builder = new ThemeBuilder();
    $theme = $builder
        ->name('chained-theme')
        ->withColor('primary', '#ff0000')
        ->withColor('secondary', '#00ff00')
        ->withColor('accent', '#0000ff')
        ->withColor('text', '#000000')
        ->withColor('background', '#ffffff')
        ->withFont('primary', 'Arial')
        ->withFont('mono', 'Courier New', '10pt')
        ->withElementStyle('heading1', ['color' => '#ff0000'])
        ->withElementStyle('heading2', ['color' => '#00ff00'])
        ->build();
    
    expect($theme->name)->toBe('chained-theme')
        ->and($theme->colors->primary)->toBe('#ff0000')
        ->and($theme->colors->secondary)->toBe('#00ff00')
        ->and($theme->fonts)->toHaveCount(2)
        ->and($theme->styles)->toHaveCount(2);
});

it('can reset builder', function () {
    $builder = new ThemeBuilder();
    $builder->name('test')->withColor('primary', '#ff0000');
    
    $builder->reset();
    
    expect($builder->getName())->toBeNull()
        ->and($builder->getColors())->toBe([])
        ->and($builder->getFonts())->toBe([])
        ->and($builder->getStyles())->toBe([]);
});

it('throws exception when building without required properties', function () {
    $builder = new ThemeBuilder();
    
    expect(fn () => $builder->build())
        ->toThrow(InvalidArgumentException::class, 'Theme name is required');
});

it('can validate theme during build', function () {
    $builder = new ThemeBuilder();
    $builder->name('valid-theme')->withColors([
        'primary' => '#000000',
        'secondary' => '#111111',
        'accent' => '#222222',
        'text' => '#333333',
        'background' => '#ffffff'
    ]);
    
    $theme = $builder->build();
    
    expect($theme)->toBeInstanceOf(ThemeStyle::class);
});

it('can create from existing theme', function () {
    $existingTheme = new ThemeStyle(
        name: 'existing',
        colors: new ColorStyle('#000', '#111', '#222', '#333', '#fff'),
        fonts: ['primary' => new FontStyle('Arial')]
    );
    
    $builder = ThemeBuilder::fromTheme($existingTheme);
    $newTheme = $builder
        ->name('modified-theme')
        ->withColor('primary', '#ff0000')
        ->build();
    
    expect($newTheme->name)->toBe('modified-theme')
        ->and($newTheme->colors->primary)->toBe('#ff0000') // overridden
        ->and($newTheme->colors->secondary)->toBe('#111') // preserved
        ->and($newTheme->fonts['primary']->family)->toBe('Arial'); // preserved
});