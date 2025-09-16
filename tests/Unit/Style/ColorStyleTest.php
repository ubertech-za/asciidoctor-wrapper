<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;

it('can create a color style with all colors', function () {
    $colors = new ColorStyle(
        primary: '#2563eb',
        secondary: '#64748b',
        accent: '#059669',
        text: '#0f172a',
        background: '#ffffff'
    );
    
    expect($colors->primary)->toBe('#2563eb')
        ->and($colors->secondary)->toBe('#64748b')
        ->and($colors->accent)->toBe('#059669')
        ->and($colors->text)->toBe('#0f172a')
        ->and($colors->background)->toBe('#ffffff');
});

it('validates hex color format', function () {
    expect(fn () => new ColorStyle(
        primary: 'invalid-color',
        secondary: '#64748b',
        accent: '#059669',
        text: '#0f172a',
        background: '#ffffff'
    ))->toThrow(InvalidArgumentException::class, 'Invalid color format');
});

it('can convert to array', function () {
    $colors = new ColorStyle('#ff0000', '#00ff00', '#0000ff', '#000000', '#ffffff');
    
    $array = $colors->toArray();
    
    expect($array)->toBe([
        'primary' => '#ff0000',
        'secondary' => '#00ff00',
        'accent' => '#0000ff',
        'text' => '#000000',
        'background' => '#ffffff'
    ]);
});

it('can create from array', function () {
    $data = [
        'primary' => '#1e40af',
        'secondary' => '#475569',
        'accent' => '#dc2626',
        'text' => '#111827',
        'background' => '#f9fafb'
    ];
    
    $colors = ColorStyle::fromArray($data);
    
    expect($colors->primary)->toBe('#1e40af')
        ->and($colors->secondary)->toBe('#475569')
        ->and($colors->accent)->toBe('#dc2626')
        ->and($colors->text)->toBe('#111827')
        ->and($colors->background)->toBe('#f9fafb');
});

it('supports rgb color format', function () {
    $colors = new ColorStyle(
        primary: 'rgb(37, 99, 235)',
        secondary: 'rgb(100, 116, 139)',
        accent: 'rgb(5, 150, 105)',
        text: 'rgb(15, 23, 42)',
        background: 'rgb(255, 255, 255)'
    );
    
    expect($colors->primary)->toBe('rgb(37, 99, 235)');
});

it('supports named colors', function () {
    $colors = new ColorStyle('red', 'blue', 'green', 'black', 'white');
    
    expect($colors->primary)->toBe('red')
        ->and($colors->secondary)->toBe('blue')
        ->and($colors->accent)->toBe('green');
});