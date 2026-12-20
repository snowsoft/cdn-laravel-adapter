<?php

namespace CdnServices\Services;

/**
 * Generates Core Web Vitals compliant AVIF/WebP responsive srcset & img attributes.
 */
class ResponsiveImageHelper
{
    /**
     * Builds responsive image attributes with AVIF/WebP format query, srcset, explicit dimensions,
     * and LCP-aware loading/fetchpriority directives.
     *
     * @param  string $baseUrl
     * @param  int    $width
     * @param  int    $height
     * @param  int[]  $widths
     * @param  bool   $isLcp
     * @param  string $format  'webp' or 'avif'
     * @return array<string, string|int>
     */
    public static function attributes(
        string $baseUrl,
        int $width,
        int $height,
        array $widths = [320, 640, 960, 1280],
        bool $isLcp = false,
        string $format = 'webp',
        string $sizes = '100vw'
    ): array {
        $fmt = in_array(strtolower($format), ['webp', 'avif'], true) ? strtolower($format) : 'webp';
        $sep = str_contains($baseUrl, '?') ? '&' : '?';

        $srcsetParts = [];
        foreach ($widths as $w) {
            $w = max(64, (int) $w);
            $srcsetParts[] = sprintf('%s%sw=%d&fmt=%s %dw', $baseUrl, $sep, $w, $fmt, $w);
        }

        $attrs = [
            'src' => sprintf('%s%sw=%d&fmt=%s', $baseUrl, $sep, max(64, $width), $fmt),
            'srcset' => implode(', ', $srcsetParts),
            'sizes' => $sizes,
            'width' => max(1, $width),
            'height' => max(1, $height),
            'decoding' => 'async',
            'loading' => $isLcp ? 'eager' : 'lazy',
        ];

        if ($isLcp) {
            $attrs['fetchpriority'] = 'high';
        }

        return $attrs;
    }

    /**
     * Renders an escaped HTML <img> tag from responsive attributes.
     */
    public static function toHtml(
        string $baseUrl,
        string $alt,
        int $width,
        int $height,
        array $widths = [320, 640, 960, 1280],
        bool $isLcp = false,
        string $format = 'webp',
        string $class = ''
    ): string {
        $attrs = self::attributes($baseUrl, $width, $height, $widths, $isLcp, $format);
        $attrs['alt'] = $alt;
        if ($class !== '') {
            $attrs['class'] = $class;
        }

        $parts = [];
        foreach ($attrs as $k => $v) {
            $parts[] = sprintf('%s="%s"', $k, htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'));
        }

        return '<img ' . implode(' ', $parts) . '>';
    }

    /**
     * Emits a Core Web Vitals LCP <link rel="preload" as="image"> tag matching responsive srcset.
     *
     * @param  int[] $widths
     */
    public static function preloadLink(
        string $baseUrl,
        int $width,
        array $widths = [320, 640, 960, 1280],
        string $format = 'webp',
        string $sizes = '100vw'
    ): string {
        $attrs = self::attributes($baseUrl, $width, 1, $widths, true, $format, $sizes);
        return sprintf(
            '<link rel="preload" as="image" href="%s" imagesrcset="%s" imagesizes="%s" fetchpriority="high">',
            htmlspecialchars((string) $attrs['src'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string) $attrs['srcset'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string) $attrs['sizes'], ENT_QUOTES, 'UTF-8')
        );
    }
}
