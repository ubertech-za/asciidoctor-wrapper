<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;
use UbertechZa\AsciidoctorWrapper\Style\ElementStyle;

it('can create empty theme style', function () {
    $theme = new ThemeStyle();
    
    expect($theme->name)->toBeNull()
        ->and($theme->extends)->toBeNull()
        ->and($theme->colors)->toBeNull()
        ->and($theme->fonts)->toBe([])
        ->and($theme->styles)->toBe([]);
});

it('can create theme style with all properties', function () {
    $colors = new ColorStyle('#000', '#111', '#222', '#333', '#fff');
    $fonts = [
        'primary' => new FontStyle('Inter'),
        'mono' => new FontStyle('JetBrains Mono')
    ];
    $styles = [
        'document' => new ElementStyle(color: '#000'),
        'heading1' => new ElementStyle(color: '#111')
    ];
    
    $theme = new ThemeStyle(
        name: 'corporate',
        extends: 'default',
        colors: $colors,
        fonts: $fonts,
        styles: $styles
    );
    
    expect($theme->name)->toBe('corporate')
        ->and($theme->extends)->toBe('default')
        ->and($theme->colors)->toBe($colors)
        ->and($theme->fonts)->toBe($fonts)
        ->and($theme->styles)->toBe($styles);
});

it('can add font to theme', function () {
    $theme = new ThemeStyle();
    $font = new FontStyle('Arial');
    
    $theme->addFont('heading', $font);
    
    expect($theme->fonts)->toHaveKey('heading')
        ->and($theme->fonts['heading'])->toBe($font);
});

it('can add style to theme', function () {
    $theme = new ThemeStyle();
    $style = new ElementStyle(color: '#ff0000');
    
    $theme->addStyle('paragraph', $style);
    
    expect($theme->styles)->toHaveKey('paragraph')
        ->and($theme->styles['paragraph'])->toBe($style);
});

it('can convert to array', function () {
    $colors = new ColorStyle('#000', '#111', '#222', '#333', '#fff');
    $font = new FontStyle('Inter');
    $style = new ElementStyle(color: '#000');
    
    $theme = new ThemeStyle(
        name: 'test-theme',
        extends: 'default',
        colors: $colors,
        fonts: ['primary' => $font],
        styles: ['document' => $style]
    );
    
    $array = $theme->toArray();
    
    expect($array)->toHaveKeys(['name', 'extends', 'colors', 'fonts', 'styles'])
        ->and($array['name'])->toBe('test-theme')
        ->and($array['extends'])->toBe('default')
        ->and($array['colors'])->toBe($colors->toArray())
        ->and($array['fonts']['primary'])->toBe($font->toArray())
        ->and($array['styles']['document'])->toBe($style->toArray());
});

it('can create from array', function () {
    $data = [
        'name' => 'from-array',
        'extends' => 'base-theme',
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
                'size' => '11pt',
                'weight' => 'normal',
                'style' => 'normal'
            ]
        ],
        'styles' => [
            'document' => [
                'color' => '#0f172a'
            ]
        ]
    ];
    
    $theme = ThemeStyle::fromArray($data);
    
    expect($theme->name)->toBe('from-array')
        ->and($theme->extends)->toBe('base-theme')
        ->and($theme->colors)->toBeInstanceOf(ColorStyle::class)
        ->and($theme->colors->primary)->toBe('#2563eb')
        ->and($theme->fonts)->toHaveKey('primary')
        ->and($theme->fonts['primary'])->toBeInstanceOf(FontStyle::class)
        ->and($theme->styles)->toHaveKey('document')
        ->and($theme->styles['document'])->toBeInstanceOf(ElementStyle::class);
});

it('can merge with base theme', function () {
    $base = new ThemeStyle(
        colors: new ColorStyle('#000', '#111', '#222', '#333', '#fff'),
        fonts: ['primary' => new FontStyle('Arial')],
        styles: [
            'document' => new ElementStyle(color: '#000'),
            'heading1' => new ElementStyle(color: '#111')
        ]
    );
    
    $child = new ThemeStyle(
        extends: 'base',
        colors: new ColorStyle('#ff0000', '#111', '#222', '#333', '#fff'), // override primary
        styles: [
            'heading1' => new ElementStyle(color: '#ff0000'), // override heading1
            'heading2' => new ElementStyle(color: '#0000ff')  // add heading2
        ]
    );
    
    $merged = $child->mergeWith($base);
    
    expect($merged->colors->primary)->toBe('#ff0000') // overridden
        ->and($merged->fonts)->toHaveKey('primary') // inherited
        ->and($merged->styles['document']->color)->toBe('#000') // inherited
        ->and($merged->styles['heading1']->color)->toBe('#ff0000') // overridden
        ->and($merged->styles['heading2']->color)->toBe('#0000ff'); // added
});