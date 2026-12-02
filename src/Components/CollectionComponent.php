<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class CollectionComponent extends AbstractComponent
{
    /** Demo photos the editor preview shows for each post type. */
    private const SAMPLE_PHOTOS = [
        'product' => ['watch.jpg', 'headphones.jpg', 'fashion.jpg', 'shop.jpg'],
        'slideshow' => ['lifestyle.jpg', 'landscape.jpg', 'interior.jpg', 'mountains.jpg'],
        'team-member' => ['portrait-woman.jpg', 'portrait-man.jpg', 'team.jpg', 'meeting.jpg'],
        'testimonial' => ['portrait-man.jpg', 'portrait-woman.jpg'],
        'portfolio' => ['architecture.jpg', 'interior.jpg', 'camera.jpg', 'office.jpg'],
        'gallery-item' => ['landscape.jpg', 'mountains.jpg', 'travel.jpg', 'lifestyle.jpg'],
        'blog-post' => ['workspace.jpg', 'coffee.jpg', 'laptop.jpg', 'travel.jpg'],
        'service' => ['meeting.jpg', 'presentation.jpg', 'office.jpg', 'analytics.jpg'],
        'feature' => ['analytics.jpg', 'code.jpg', 'laptop.jpg', 'workspace.jpg'],
        'default' => ['architecture.jpg', 'team.jpg', 'shop.jpg', 'lifestyle.jpg'],
    ];

    /** Preview text for each post type, so previews read like a real site. */
    private const SAMPLE_CONTENT = [
        'blog-post' => ['text' => 'A short excerpt introduces the story and invites readers to keep going.', 'meta' => ['5 min read', '3 min read', '8 min read', '4 min read'], 'button' => 'Read more'],
        'product' => ['text' => 'A short product summary appears here.', 'meta' => ['₦12,500', '₦25,000', '₦37,500', '₦50,000']],
        'service' => ['text' => 'Explain what this service includes and the result your customers can expect.', 'button' => 'Learn more'],
        'feature' => ['text' => 'Describe the benefit in one or two short sentences.'],
        'testimonial' => ['text' => 'Working with them was a pleasure: clear communication, great results and real care for the details.', 'name' => ['Amaka Obi', 'Tunde Bello', 'Grace Eze', 'David Okafor'], 'meta' => ['Founder, Bloom Studio', 'Operations lead', 'Marketing director', 'Small business owner']],
        'metric' => ['titles' => ['Projects delivered', 'Client satisfaction', 'Happy customers', 'Support'], 'meta' => ['120+', '98%', '15,000', '24/7'], 'text' => ''],
        'pricing' => ['titles' => ['Starter', 'Growth', 'Scale', 'Enterprise'], 'meta' => ['₦15,000/mo', '₦45,000/mo', '₦120,000/mo', 'Custom'], 'text' => 'Everything you need to get started.', 'features' => ['All core features', 'Email support', 'Free updates'], 'button' => 'Choose plan'],
        'team-member' => ['meta' => ['Founder', 'Design lead', 'Engineer', 'Client success'], 'text' => ''],
        'slideshow' => ['text' => 'A short line that supports the slide and leads to the button.', 'button' => 'Discover more'],
        'call-to-action' => ['text' => 'A short reason to act now.', 'button' => 'Get started'],
        'default' => ['text' => 'Add a useful description for this item.'],
    ];

    public function getType(): string
    {
        return 'collection';
    }

    public function schema(): array
    {
        return ['required' => ['post_type'],'properties' => ['heading' => 'string','post_type' => 'string','items' => 'array','style' => 'string','style_label' => 'string','content_label' => 'string','display' => 'string','show_image' => 'boolean','columns' => 'integer','pagination' => 'boolean','page_size' => 'integer','category' => 'array','autoplay' => 'boolean','interval' => 'integer','preview_photos' => 'array','preview_titles' => 'array']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        return $this->render($c, $t, true);
    }

    /** Sections with written items export them as they are; PageCarton post lists are exported by the PageCarton adapter. */
    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->render($c, $t, false);
    }

    private function render(ThemeComponent $c, ThemeState $t, bool $editor): string
    {
        $p = $this->props($c, $t);
        $postType = (string) ($p['post_type'] ?? 'service');
        $style = (new CollectionStyleRegistry())->resolve($p, $postType);
        $columns = max(1, min(4, (int) ($p['columns'] ?? 3)));
        $display = $style['mode'];
        $showImage = array_key_exists('show_image', $p) ? !empty($p['show_image']) : $style['image'];
        $written = CollectionCard::items($p);
        $cards = '';
        if ($written !== []) {
            foreach ($written as $item) {
                $cards .= CollectionCard::render($postType, CollectionCard::fromItem($item, fn(string $reference) => $this->asset($reference, $t, $editor)), $showImage, $display);
            }
        } else {
            // Preview-only sample content: the installed PageCarton site shows real posts instead.
            $samples = $this->samples($p, self::SAMPLE_PHOTOS[$postType] ?? self::SAMPLE_PHOTOS['default']);
            for ($i = 0;$i < max($columns, 4);$i++) {
                $cards .= CollectionCard::render($postType, $this->sample($postType, $samples, $i), $showImage, $display);
            }
        }
        $heading = trim((string) ($p['heading'] ?? ''));
        $styleLabel = trim((string) ($p['style_label'] ?? ''));
        $contentLabel = trim((string) ($p['content_label'] ?? ''));
        $eyebrow = $styleLabel !== '' ? '<span class="pc-eyebrow">' . $this->e($styleLabel) . '</span>' : '';
        $title = $heading !== '' ? '<h2>' . $this->e($heading) . '</h2>' : '';
        $badge = $contentLabel !== '' ? '<span class="pc-dynamic-badge">' . $this->e($contentLabel) . '</span>' : '';
        $collectionHeading = ($eyebrow . $title . $badge) !== '' ? '<div class="pc-collection-heading"><div>' . $eyebrow . $title . '</div>' . $badge . '</div>' : '';
        $track = '<div class="pc-grid pc-collection-' . $display . ' pc-columns-' . $columns . ' ' . $this->e($style['class']) . '" data-pc-track>' . $cards . '</div>';

        return $this->section($c, $collectionHeading . $this->interactive($display, $track, $p), $editor);
    }

    /**
     * Preview sample for one card.
     *
     * @param array{photos:list<string>,titles:list<string>} $samples
     * @return array<string,mixed>
     */
    private function sample(string $postType, array $samples, int $i): array
    {
        $type = str_replace(['-','_'], ' ', $postType);
        $content = self::SAMPLE_CONTENT[$postType] ?? self::SAMPLE_CONTENT['default'];
        $pick = fn(string $key) => isset($content[$key]) ? (is_array($content[$key]) ? $content[$key][$i % count($content[$key])] : $content[$key]) : '';
        $fallbackTitle = isset($content['titles']) ? $content['titles'][$i % count($content['titles'])] : 'Sample ' . ucwords($type) . ' ' . ($i + 1);
        $photo = '/assets/demo/' . $samples['photos'][$i % count($samples['photos'])];

        return [
            'title' => $this->sampleTitle($samples, $i, $fallbackTitle), 'text' => $pick('text'), 'meta' => $pick('meta'), 'image' => $photo,
            'name' => $pick('name'), 'rating' => $postType === 'testimonial' ? 5 : null, 'features' => isset($content['features']) ? $content['features'] : [],
            'featured' => $postType === 'pricing' && $i === 1, 'button_text' => $pick('button'), 'button_url' => '#', 'link' => '#',
        ] + ($postType === 'product' ? self::sampleSale($i) : []);
    }

    /**
     * Preview of what PageCarton adds to product cards: an add-to-cart button, and on one card a sale price.
     *
     * @return array{cart_button:string,old_price?:string,savings?:string,meta?:string}
     */
    public static function sampleSale(int $i): array
    {
        $prices = ['₦12,500', '₦25,000', '₦37,500', '₦50,000'];

        return ['cart_button' => '<a class="pc-button" href="/cart">Add to cart</a>'] + ($i % 4 === 1 ? ['old_price' => '₦31,250', 'savings' => '20', 'meta' => $prices[1]] : []);
    }
}
