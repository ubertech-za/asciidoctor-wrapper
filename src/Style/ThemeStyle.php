<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class ThemeStyle
{
    public function __construct(
        public ?string $name = null,
        public ?string $extends = null,
        public ?ColorStyle $colors = null,
        public array $fonts = [],
        public array $styles = [],
        public ?CoverPageStyle $coverPage = null,
        public ?PageStyle $page = null,
        public ?HeaderFooterStyle $header = null,
        public ?HeaderFooterStyle $footer = null,
        public ?TocStyle $toc = null
    ) {}

    public function addFont(string $name, FontStyle $font): void
    {
        $this->fonts[$name] = $font;
    }

    public function addStyle(string $element, ElementStyle $style): void
    {
        $this->styles[$element] = $style;
    }

    public function setCoverPage(CoverPageStyle $coverPage): void
    {
        $this->coverPage = $coverPage;
    }

    public function toArray(): array
    {
        $fontsArray = [];
        foreach ($this->fonts as $name => $font) {
            $fontsArray[$name] = $font->toArray();
        }

        $stylesArray = [];
        foreach ($this->styles as $element => $style) {
            $stylesArray[$element] = $style->toArray();
        }

        return [
            'name' => $this->name,
            'extends' => $this->extends,
            'colors' => $this->colors?->toArray(),
            'fonts' => $fontsArray,
            'styles' => $stylesArray,
            'cover_page' => $this->coverPage?->toArray(),
            'page' => $this->page?->toArray(),
            'header' => $this->header?->toArray(),
            'footer' => $this->footer?->toArray(),
            'toc' => $this->toc?->toArray(),
        ];
    }

    public static function fromArray(array $data): self
    {
        $colors = isset($data['colors']) ? ColorStyle::fromArray($data['colors']) : null;

        $fonts = [];
        if (isset($data['fonts'])) {
            foreach ($data['fonts'] as $name => $fontData) {
                $fonts[$name] = FontStyle::fromArray($fontData);
            }
        }

        $styles = [];
        if (isset($data['styles'])) {
            foreach ($data['styles'] as $element => $styleData) {
                $styles[$element] = ElementStyle::fromArray($styleData);
            }
        }

        $coverPage = isset($data['cover_page']) ? CoverPageStyle::fromArray($data['cover_page']) : null;
        $page = isset($data['page']) ? PageStyle::fromArray($data['page']) : null;
        $header = isset($data['header']) ? HeaderFooterStyle::fromArray($data['header']) : null;
        $footer = isset($data['footer']) ? HeaderFooterStyle::fromArray($data['footer']) : null;
        $toc = isset($data['toc']) ? TocStyle::fromArray($data['toc']) : null;

        return new self(
            name: $data['name'] ?? null,
            extends: $data['extends'] ?? null,
            colors: $colors,
            fonts: $fonts,
            styles: $styles,
            coverPage: $coverPage,
            page: $page,
            header: $header,
            footer: $footer,
            toc: $toc
        );
    }

    public function mergeWith(ThemeStyle $base): self
    {
        $mergedFonts = array_merge($base->fonts, $this->fonts);
        
        $mergedStyles = $base->styles;
        foreach ($this->styles as $element => $style) {
            if (isset($mergedStyles[$element])) {
                $mergedStyles[$element] = $mergedStyles[$element]->merge($style);
            } else {
                $mergedStyles[$element] = $style;
            }
        }

        return new self(
            name: $this->name,
            extends: $this->extends,
            colors: $this->colors ?? $base->colors,
            fonts: $mergedFonts,
            styles: $mergedStyles,
            coverPage: $this->coverPage ?? $base->coverPage,
            page: $this->page ?? $base->page,
            header: $this->header ?? $base->header,
            footer: $this->footer ?? $base->footer,
            toc: $this->toc ?? $base->toc
        );
    }
}