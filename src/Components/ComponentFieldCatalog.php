<?php

declare(strict_types=1);

namespace PageCarton\Components;

/**
 * Editor field definitions for each component type.
 *
 * Every property in a component's schema() becomes a field; the hints below add labels, widgets
 * and options, and a few shared fields (icon, image, style and layout) every section supports.
 * Keys are paths under the section's props, except "@variant", which is the section's variant.
 */
final class ComponentFieldCatalog
{
    public const POST_TYPES = [
        'service' => 'Services', 'team-member' => 'Team members', 'product' => 'Products', 'blog-post' => 'Blog posts',
        'portfolio' => 'Portfolio', 'slideshow' => 'Slideshows', 'testimonial' => 'Testimonials', 'metric' => 'Metrics',
        'gallery-item' => 'Gallery items', 'feature' => 'Features', 'pricing' => 'Pricing', 'call-to-action' => 'Calls to action',
    ];

    private const LABELS = [
        'hero' => 'Hero', 'text' => 'Text', 'cta' => 'Call to action', 'collection' => 'Collection',
        'category-list' => 'Category list', 'product-grid' => 'Product grid', 'cart' => 'Shopping cart', 'html' => 'Custom HTML', 'faq' => 'FAQ',
        'contact-form' => 'Contact form', 'search' => 'Search box',
    ];

    private const DESCRIPTIONS = [
        'hero' => 'Large headline with an introduction and a button',
        'text' => 'A heading with paragraphs of text',
        'cta' => 'A short prompt with a button',
        'collection' => 'Cards, carousels and slideshows: written here or filled from PageCarton posts',
        'category-list' => 'PageCarton categories with images and links',
        'product-grid' => 'Products with images, prices and links',
        'cart' => 'Cart items, order total and checkout',
        'html' => 'Your own HTML, sanitized on save',
        'faq' => 'Questions and answers that open and close',
        'contact-form' => 'A message form beside your email, phone and opening hours',
        'search' => 'A search box that finds products and posts',
    ];

    private const VARIANTS = [
        'hero' => ['' => 'Default', 'centered' => 'Centered', 'split' => 'Split image', 'image-background' => 'Image background'],
        'text' => ['' => 'Standard', 'narrow' => 'Narrow editorial', 'two-column' => 'Two columns', 'feature' => 'Feature block'],
        'cta' => ['' => 'Standard', 'banner' => 'Full-width banner', 'card' => 'Card', 'split' => 'Split'],
        'faq' => ['' => 'Stacked', 'two-column' => 'Heading beside questions'],
    ];

    private const ICONS = ['' => 'No icon', 'star' => 'Star', 'check' => 'Check', 'bolt' => 'Bolt', 'heart' => 'Heart', 'arrow' => 'Arrow', 'shield' => 'Shield'];

    /** Per-property hints: label, widget type, group and options. */
    private const HINTS = [
        'heading' => ['label' => 'Heading', 'type' => 'text'],
        'description' => ['label' => 'Introduction', 'type' => 'textarea'],
        'content' => ['label' => 'Text', 'type' => 'textarea'],
        'text' => ['label' => 'Text', 'type' => 'textarea'],
        'html' => ['label' => 'HTML', 'type' => 'code'],
        'button' => ['label' => 'Button', 'type' => 'button'],
        'secondary_button' => ['label' => 'Second button (optional)', 'type' => 'button'],
        'items' => ['label' => 'Items', 'type' => 'items'],
        'open_first' => ['label' => 'Open the first answer', 'type' => 'boolean'],
        'image' => ['label' => 'Image', 'type' => 'asset'],
        'post_type' => ['label' => 'Content type', 'type' => 'select', 'options' => self::POST_TYPES],
        'style' => ['label' => 'Presentation style', 'type' => 'collection-style', 'group' => 'style'],
        'style_label' => ['label' => 'Top-left label', 'type' => 'text', 'placeholder' => 'Leave blank to hide'],
        'content_label' => ['label' => 'Top-right label', 'type' => 'text', 'placeholder' => 'Leave blank to hide'],
        'display' => ['label' => 'Display', 'type' => 'select', 'group' => 'style', 'options' => ['grid' => 'Grid', 'carousel' => 'Carousel', 'slideshow' => 'Slideshow']],
        'show_image' => ['label' => 'Show images', 'type' => 'boolean', 'group' => 'style'],
        'show_price' => ['label' => 'Show prices', 'type' => 'boolean'],
        'columns' => ['label' => 'Columns', 'type' => 'number', 'min' => 1, 'max' => 4, 'group' => 'style'],
        'pagination' => ['label' => 'Show pagination', 'type' => 'boolean'],
        'page_size' => ['label' => 'Items per page', 'type' => 'number', 'min' => 1, 'max' => 100],
        'button_text' => ['label' => 'Button text', 'type' => 'text'],
        'empty_text' => ['label' => 'Empty cart message', 'type' => 'text'],
        'checkout_text' => ['label' => 'Checkout button', 'type' => 'text'],
        'continue_url' => ['label' => 'Continue shopping link', 'type' => 'text', 'placeholder' => '/shop'],
        'email' => ['label' => 'Email address', 'type' => 'text', 'placeholder' => 'hello@example.com'],
        'phone' => ['label' => 'Phone number', 'type' => 'text'],
        'hours' => ['label' => 'Opening hours', 'type' => 'text'],
        'placeholder' => ['label' => 'Placeholder text', 'type' => 'text'],
        'show_checkout' => ['label' => 'Show the checkout form under the cart', 'type' => 'boolean'],
        'image_width' => ['label' => 'Image width (px)', 'type' => 'number', 'min' => 50, 'max' => 2400],
        'image_height' => ['label' => 'Image height (px)', 'type' => 'number', 'min' => 50, 'max' => 2400],
        'autoplay' => ['label' => 'Autoplay', 'type' => 'boolean', 'group' => 'style'],
        'interval' => ['label' => 'Seconds per slide', 'type' => 'number', 'min' => 2000, 'max' => 20000, 'step' => 500, 'group' => 'style'],
        'category' => null,
        'preview_photos' => null,
        'preview_titles' => null,
    ];

    public function __construct(private readonly ComponentRegistry $components = new ComponentRegistry()) {}

    /** @return array<string,array{type:string,label:string,description:string,fields:list<array<string,mixed>>}> */
    public function all(): array
    {
        $catalog = [];
        foreach ($this->components->types() as $type) {
            $catalog[$type] = [
                'type' => $type,
                'label' => self::LABELS[$type] ?? ucfirst($type),
                'description' => self::DESCRIPTIONS[$type] ?? '',
                'fields' => $this->fields($type, $this->components->get($type)->schema()),
            ];
        }

        return $catalog;
    }

    /**
     * @param array<string,mixed> $schema
     * @return list<array<string,mixed>>
     */
    private function fields(string $type, array $schema): array
    {
        $fields = [];
        foreach ((array) ($schema['properties'] ?? []) as $key => $kind) {
            if ((array_key_exists($key, self::HINTS) && self::HINTS[$key] === null) || ($type === 'collection' && $key === 'display')) {
                // Collections are presented by their style; "display" only remains for older themes.
                continue;
            }
            $hint = self::HINTS[$key] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $key)), 'type' => match ($kind) {
                'boolean' => 'boolean', 'integer' => 'number', default => 'text',
            }];
            $fields[] = $this->field((string) $key, $hint, in_array($key, (array) ($schema['required'] ?? []), true));
        }
        if (in_array($type, ['hero', 'text', 'cta'], true)) {
            $fields[] = $this->field('icon', ['label' => 'Icon', 'type' => 'select', 'options' => self::ICONS]);
            if ($type !== 'cta' && !in_array('image', array_column($fields, 'key'), true)) {
                $fields[] = $this->field('image', self::HINTS['image']);
            }
            $fields[] = $this->field('image_alt', ['label' => 'Image description (alt text)', 'type' => 'text']);
        }
        if (isset(self::VARIANTS[$type])) {
            $fields[] = $this->field('@variant', ['label' => 'Layout', 'type' => 'select', 'group' => 'style', 'options' => self::VARIANTS[$type]]);
        }
        $fields[] = $this->field('_style.alignment', ['label' => 'Alignment', 'type' => 'select', 'group' => 'style', 'default' => 'left', 'options' => ['left' => 'Left', 'center' => 'Center', 'right' => 'Right']]);
        $fields[] = $this->field('_style.spacing', ['label' => 'Spacing', 'type' => 'select', 'group' => 'style', 'default' => 'standard', 'options' => ['compact' => 'Compact', 'standard' => 'Standard', 'spacious' => 'Spacious']]);
        $fields[] = $this->field('_style.background', ['label' => 'Background color', 'type' => 'color', 'group' => 'style']);
        $fields[] = $this->field('_style.background_image', ['label' => 'Background image', 'type' => 'asset', 'group' => 'style']);
        $fields[] = $this->field('_layout.columns', ['label' => 'Section width', 'type' => 'select', 'group' => 'style', 'default' => '12', 'options' => ['12' => 'Full width', '8' => 'Two thirds', '6' => 'Half', '4' => 'One third']]);

        return $fields;
    }

    /**
     * @param array<string,mixed> $hint
     * @return array<string,mixed>
     */
    private function field(string $key, array $hint, bool $required = false): array
    {
        $field = array_merge(['group' => 'content'], $hint, ['key' => $key, 'required' => $required]);
        if (isset($field['options'])) {
            $field['options'] = array_map(fn($value, $label) => ['value' => (string) $value, 'label' => $label], array_keys($field['options']), $field['options']);
        }

        return $field;
    }
}
