<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\Style\ElementStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;

it('can create element style with minimal properties', function () {
    $element = new ElementStyle();
    
    expect($element->font)->toBeNull()
        ->and($element->color)->toBeNull()
        ->and($element->backgroundColor)->toBeNull()
        ->and($element->border)->toBeNull()
        ->and($element->padding)->toBeNull()
        ->and($element->margin)->toBeNull()
        ->and($element->customProperties)->toBe([]);
});

it('can create element style with all properties', function () {
    $font = new FontStyle('Inter', '14pt', 'bold');
    
    $element = new ElementStyle(
        font: $font,
        color: '#2563eb',
        backgroundColor: '#f8fafc',
        border: '1pt solid #e2e8f0',
        padding: '8pt',
        margin: '16pt 0',
        customProperties: ['line-height' => '1.5']
    );
    
    expect($element->font)->toBe($font)
        ->and($element->color)->toBe('#2563eb')
        ->and($element->backgroundColor)->toBe('#f8fafc')
        ->and($element->border)->toBe('1pt solid #e2e8f0')
        ->and($element->padding)->toBe('8pt')
        ->and($element->margin)->toBe('16pt 0')
        ->and($element->customProperties)->toBe(['line-height' => '1.5']);
});

it('can convert to array', function () {
    $font = new FontStyle('Arial', '12pt');
    $element = new ElementStyle(
        font: $font,
        color: '#000000',
        padding: '4pt',
        customProperties: ['text-align' => 'center']
    );
    
    $array = $element->toArray();
    
    expect($array)->toHaveKeys(['font', 'color', 'backgroundColor', 'border', 'padding', 'margin', 'customProperties'])
        ->and($array['font'])->toBe($font->toArray())
        ->and($array['color'])->toBe('#000000')
        ->and($array['padding'])->toBe('4pt')
        ->and($array['customProperties'])->toBe(['text-align' => 'center']);
});

it('can create from array', function () {
    $data = [
        'font' => [
            'family' => 'Times New Roman',
            'size' => '11pt',
            'weight' => 'normal',
            'style' => 'normal'
        ],
        'color' => '#333333',
        'backgroundColor' => '#fafafa',
        'padding' => '12pt',
        'customProperties' => ['font-variant' => 'small-caps']
    ];
    
    $element = ElementStyle::fromArray($data);
    
    expect($element->font)->toBeInstanceOf(FontStyle::class)
        ->and($element->font->family)->toBe('Times New Roman')
        ->and($element->color)->toBe('#333333')
        ->and($element->backgroundColor)->toBe('#fafafa')
        ->and($element->padding)->toBe('12pt')
        ->and($element->customProperties)->toBe(['font-variant' => 'small-caps']);
});

it('can merge with another element style', function () {
    $base = new ElementStyle(
        color: '#000000',
        padding: '8pt',
        customProperties: ['line-height' => '1.4']
    );
    
    $override = new ElementStyle(
        backgroundColor: '#ffffff',
        padding: '12pt',
        customProperties: ['text-align' => 'center']
    );
    
    $merged = $base->merge($override);
    
    expect($merged->color)->toBe('#000000') // from base
        ->and($merged->backgroundColor)->toBe('#ffffff') // from override
        ->and($merged->padding)->toBe('12pt') // override wins
        ->and($merged->customProperties)->toBe([
            'line-height' => '1.4',
            'text-align' => 'center'
        ]);
});