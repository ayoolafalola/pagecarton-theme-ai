<?php

declare(strict_types=1);

namespace PageCarton\Components;

/**
 * Card markup for one collection item, shared by the editor preview, the HTML5 export and the
 * PageCarton export, so a metric, testimonial or pricing plan looks the same everywhere.
 *
 * Values are plain text (or PageCarton {{{placeholders}}}) and are escaped here.
 */
final class CollectionCard
{
    /** Fields a written item may have; everything else is ignored. */
    public const ITEM_FIELDS = ['title', 'text', 'image', 'image_alt', 'meta', 'name', 'rating', 'features', 'badge', 'featured', 'button_text', 'button_url'];

    /**
     * @param array{title?:string,text?:string,image?:string,image_alt?:string,meta?:string,name?:string,rating?:int|null,features?:list<string>,badge?:string,featured?:bool,button_text?:string,button_url?:string,link?:string,cart_button?:string,old_price?:string,savings?:string} $f
     */
    public static function render(string $postType, array $f, bool $showImage, string $display = 'grid'): string
    {
        $title = trim((string) ($f['title'] ?? ''));
        $text = trim((string) ($f['text'] ?? ''));
        $meta = trim((string) ($f['meta'] ?? ''));
        $image = $showImage ? trim((string) ($f['image'] ?? '')) : '';
        $alt = (string) ($f['image_alt'] ?? $title);
        $badge = trim((string) ($f['badge'] ?? ''));
        $featured = !empty($f['featured']);
        $button = self::button($f, in_array($postType, ['call-to-action', 'pricing', 'product'], true) || $display === 'slideshow');
        $class = 'pc-card pc-item-' . self::e($postType) . ($featured ? ' is-featured' : '');
        $badgeHtml = $badge !== '' ? '<span class="pc-card-badge">' . self::e($badge) . '</span>' : '';

        if ($postType === 'metric') {
            return '<article class="' . $class . '">' . $badgeHtml . '<strong class="pc-metric" data-pc-count>' . self::e($meta !== '' ? $meta : '0') . '</strong>'
                . ($title !== '' ? '<h3>' . self::e($title) . '</h3>' : '') . ($text !== '' ? '<p>' . self::e($text) . '</p>' : '') . '</article>';
        }

        if ($postType === 'testimonial') {
            $name = trim((string) ($f['name'] ?? '')) ?: $title;
            $avatar = $image !== '' ? '<img class="pc-avatar" src="' . self::e($image) . '" alt="' . self::e($name) . '" loading="lazy">' : '<span class="pc-avatar pc-avatar-initials" aria-hidden="true">' . self::e(self::initials($name)) . '</span>';

            return '<article class="' . $class . '">' . self::stars($f['rating'] ?? null) . '<blockquote><p>' . self::e($text) . '</p></blockquote>'
                . '<footer class="pc-author">' . $avatar . '<span><strong>' . self::e($name) . '</strong>' . ($meta !== '' ? '<small>' . self::e($meta) . '</small>' : '') . '</span></footer></article>';
        }

        if ($postType === 'pricing') {
            $badgeHtml = $badge === '' && $featured ? '<span class="pc-card-badge">Most popular</span>' : $badgeHtml;

            return '<article class="' . $class . '">' . $badgeHtml . '<h3>' . self::e($title) . '</h3>' . ($meta !== '' ? '<strong class="pc-price">' . self::e($meta) . '</strong>' : '')
                . ($text !== '' ? '<p>' . self::e($text) . '</p>' : '') . self::features($f['features'] ?? []) . $button . '</article>';
        }

        if ($postType === 'product') {
            return self::product($f, $image, $alt, $title, $text, $meta, $badgeHtml, $button);
        }

        $cover = $image !== '' ? '<img class="pc-card-cover" src="' . self::e($image) . '" alt="' . self::e($alt) . '" loading="lazy">' : '';
        $link = (string) ($f['link'] ?? '');
        $heading = $title === '' ? '' : ($link !== '' && $button === '' ? '<h3><a href="' . self::e(self::href($link)) . '">' . self::e($title) . '</a></h3>' : '<h3>' . self::e($title) . '</h3>');
        $metaHtml = $meta === '' ? '' : (in_array($postType, ['product', 'pricing'], true) ? '<strong class="pc-price">' . self::e($meta) . '</strong>' : '<small class="pc-byline">' . self::e($meta) . '</small>');

        return '<article class="' . $class . '">' . $cover . $badgeHtml . $heading . $metaHtml . ($text !== '' ? '<p>' . self::e($text) . '</p>' : '') . self::features($f['features'] ?? []) . $button . '</article>';
    }

    /**
     * The card fields for an item written in the section's props.
     *
     * @param array<string,mixed> $item
     * @param callable(string):string $image turns an image reference into a URL
     * @return array<string,mixed>
     */
    public static function fromItem(array $item, callable $image): array
    {
        $string = fn(string $key): string => is_scalar($item[$key] ?? null) ? trim((string) $item[$key]) : '';
        $features = $item['features'] ?? [];
        $features = is_string($features) ? preg_split('/\r?\n/', $features) : (is_array($features) ? $features : []);
        $rating = is_numeric($item['rating'] ?? null) ? max(0, min(5, (int) $item['rating'])) : null;
        $reference = $string('image');

        return [
            'title' => $string('title'), 'text' => $string('text'), 'image' => $reference !== '' ? $image($reference) : '', 'image_alt' => $string('image_alt') ?: $string('title'),
            'meta' => $string('meta'), 'name' => $string('name'), 'rating' => $rating, 'badge' => $string('badge'), 'featured' => !empty($item['featured']),
            'features' => array_values(array_filter(array_map(fn($line) => is_scalar($line) ? trim((string) $line) : '', $features), fn($line) => $line !== '')),
            'button_text' => $string('button_text'), 'button_url' => $string('button_url'),
        ];
    }

    /**
     * The items written in a section's props, or [] when the section shows PageCarton posts.
     *
     * @param array<string,mixed> $props
     * @return list<array<string,mixed>>
     */
    public static function items(array $props): array
    {
        $items = $props['items'] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    /** A link that cannot run script: javascript:, data: and similar schemes become '#'. */
    public static function href(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '#';
        }

        return preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) && !preg_match('/^(https?|mailto|tel):/i', $url) ? '#' : $url;
    }

    /**
     * A product card: sale badge, price with the old price crossed out, an add-to-cart control and a details link.
     * `cart_button` is trusted markup (PageCarton's {{{button_add_to_cart}}} placeholder); everything else is escaped.
     *
     * @param array<string,mixed> $f
     */
    private static function product(array $f, string $image, string $alt, string $title, string $text, string $meta, string $badgeHtml, string $button): string
    {
        $link = (string) ($f['link'] ?? '');
        $savings = trim((string) ($f['savings'] ?? ''));
        $oldPrice = trim((string) ($f['old_price'] ?? ''));
        $sale = $savings !== '' ? '<span class="pc-sale-badge" data-pc-savings="' . self::e($savings) . '">−' . self::e($savings) . '%</span>' : '';
        $cover = $image !== '' ? '<img class="pc-card-cover" src="' . self::e($image) . '" alt="' . self::e($alt) . '" loading="lazy">' : '';
        $heading = $link !== '' ? '<h3><a href="' . self::e(self::href($link)) . '">' . self::e($title) . '</a></h3>' : '<h3>' . self::e($title) . '</h3>';
        $prices = $meta !== '' || $oldPrice !== '' ? '<div class="pc-price-row"><strong class="pc-price">' . self::e($meta) . '</strong>' . ($oldPrice !== '' ? '<s class="pc-old-price">' . self::e($oldPrice) . '</s>' : '') . '</div>' : '';
        $cart = (string) ($f['cart_button'] ?? '');
        $details = $link !== '' && $cart !== '' ? '<a class="pc-card-link" href="' . self::e(self::href($link)) . '">Details <span aria-hidden="true">→</span></a>' : '';
        $actions = $cart . $button . $details;

        return '<article class="pc-card pc-item-product pc-product-card' . (!empty($f['featured']) ? ' is-featured' : '') . '">' . $cover . $sale . $badgeHtml . $heading . $prices
            . ($text !== '' ? '<p>' . self::e($text) . '</p>' : '') . ($actions !== '' ? '<div class="pc-product-actions">' . $actions . '</div>' : '') . '</article>';
    }

    /** @param array<string,mixed> $f */
    private static function button(array $f, bool $solid): string
    {
        $text = trim((string) ($f['button_text'] ?? ''));
        if ($text === '') {
            return '';
        }
        $url = self::href((string) ($f['button_url'] ?? ''));

        return $solid ? '<a class="pc-button" href="' . self::e($url) . '">' . self::e($text) . '</a>' : '<a class="pc-card-link" href="' . self::e($url) . '">' . self::e($text) . ' <span aria-hidden="true">→</span></a>';
    }

    private static function stars(mixed $rating): string
    {
        if (!is_int($rating) || $rating < 1) {
            return '';
        }

        return '<div class="pc-rating" role="img" aria-label="Rated ' . $rating . ' out of 5">' . str_repeat('<span class="on">★</span>', $rating) . str_repeat('<span>★</span>', 5 - $rating) . '</div>';
    }

    /** @param list<string> $features */
    private static function features(array $features): string
    {
        if ($features === []) {
            return '';
        }

        return '<ul class="pc-features">' . implode('', array_map(fn(string $line) => '<li>' . self::e($line) . '</li>', $features)) . '</ul>';
    }

    private static function initials(string $name): string
    {
        $letters = '';
        foreach (preg_split('/\s+/', trim($name)) ?: [] as $word) {
            if ($word !== '' && strlen($letters) < 2) {
                $letters .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return $letters !== '' ? $letters : '•';
    }

    private static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
