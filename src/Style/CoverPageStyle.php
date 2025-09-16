<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class CoverPageStyle
{
    public function __construct(
        public readonly ?string $logoPath = null,
        public readonly ?string $logoWidth = null,
        public readonly ?string $logoAlign = 'center',
        public readonly ?string $logoTop = '15%',
        public readonly ?string $titleTop = '55%',
        public readonly ?string $titleAlign = 'center',
        public readonly ?string $titleFontSize = '28',
        public readonly ?string $titleFontColor = null,
        public readonly ?string $titleTextTransform = 'uppercase',
        public readonly ?string $subtitleFontSize = '14',
        public readonly ?string $subtitleFontColor = null,
        public readonly ?string $authorsFontSize = '12',
        public readonly ?string $authorsFontColor = null,
        public readonly ?string $revisionFontSize = '11',
        public readonly ?string $revisionFontColor = null,
        public readonly ?string $backgroundColor = 'ffffff'
    ) {}

    public function toArray(): array
    {
        $config = [
            'align' => $this->titleAlign,
            'background_color' => $this->backgroundColor,
        ];

        // Logo configuration
        if ($this->logoPath !== null) {
            // Format as AsciiDoc image syntax with pdfwidth and align attributes
            // Use the full path to the logo file, not just the basename
            
            // Handle different width formats
            if ($this->logoWidth) {
                $width = $this->logoWidth;
                // If it's just a number, assume it's pixels and convert to inches (96 DPI)
                if (is_numeric($width)) {
                    $inches = round($width / 96, 2);
                    $pdfWidth = "pdfwidth={$inches}in";
                } else {
                    // Already has unit (%, in, cm, etc.)
                    $pdfWidth = "pdfwidth={$width}";
                }
            } else {
                $pdfWidth = "pdfwidth=80%";
            }
            
            // Use full path to logo in AsciiDoc image syntax
            $imageDirective = "image:{$this->logoPath}[{$pdfWidth},align={$this->logoAlign}]";
            
            $config['logo'] = [
                'image' => $imageDirective,
                'top' => $this->logoTop,
                'align' => $this->logoAlign,
            ];
        }

        // Title configuration
        $config['title'] = [
            'top' => $this->titleTop,
            'font_size' => $this->titleFontSize,
            'font_style' => 'bold',
            'line_height' => '1.2',
            'margin_top' => '20',
            'margin_bottom' => '10',
            'align' => $this->titleAlign,
        ];

        if ($this->titleFontColor !== null) {
            $config['title']['font_color'] = ltrim($this->titleFontColor, '#');
        }

        if ($this->titleTextTransform !== null) {
            $config['title']['text_transform'] = $this->titleTextTransform;
        }

        // Subtitle configuration
        $config['subtitle'] = [
            'font_size' => $this->subtitleFontSize,
            'font_style' => 'normal',
            'line_height' => '1.4',
            'margin_top' => '10',
            'margin_bottom' => '30',
        ];

        if ($this->subtitleFontColor !== null) {
            $config['subtitle']['font_color'] = ltrim($this->subtitleFontColor, '#');
        }

        // Authors configuration
        $config['authors'] = [
            'margin_top' => '40',
            'font_size' => $this->authorsFontSize,
        ];

        if ($this->authorsFontColor !== null) {
            $config['authors']['font_color'] = ltrim($this->authorsFontColor, '#');
        }

        // Revision configuration
        $config['revision'] = [
            'margin_top' => '20',
            'font_size' => $this->revisionFontSize,
        ];

        if ($this->revisionFontColor !== null) {
            $config['revision']['font_color'] = ltrim($this->revisionFontColor, '#');
        }

        return $config;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            logoPath: $data['logo_path'] ?? null,
            logoWidth: $data['logo_width'] ?? null,
            logoAlign: $data['logo_align'] ?? 'center',
            logoTop: $data['logo_top'] ?? '15%',
            titleTop: $data['title_top'] ?? '55%',
            titleAlign: $data['title_align'] ?? 'center',
            titleFontSize: $data['title_font_size'] ?? '28',
            titleFontColor: $data['title_font_color'] ?? null,
            titleTextTransform: $data['title_text_transform'] ?? 'uppercase',
            subtitleFontSize: $data['subtitle_font_size'] ?? '14',
            subtitleFontColor: $data['subtitle_font_color'] ?? null,
            authorsFontSize: $data['authors_font_size'] ?? '12',
            authorsFontColor: $data['authors_font_color'] ?? null,
            revisionFontSize: $data['revision_font_size'] ?? '11',
            revisionFontColor: $data['revision_font_color'] ?? null,
            backgroundColor: $data['background_color'] ?? 'ffffff'
        );
    }
}