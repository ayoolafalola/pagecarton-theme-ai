<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class CollectionStyleRegistry
{
    private const STYLES = [
        'cards-clean' => ['label' => 'Clean cards','mode' => 'grid','image' => false,'width' => 600,'height' => 400,'class' => 'pc-style-cards-clean'],
        'cards-image' => ['label' => 'Image cards','mode' => 'grid','image' => true,'width' => 600,'height' => 420,'class' => 'pc-style-cards-image'],
        'cards-overlay' => ['label' => 'Image overlay cards','mode' => 'grid','image' => true,'width' => 700,'height' => 520,'class' => 'pc-style-cards-overlay'],
        'list-editorial' => ['label' => 'Editorial list','mode' => 'list','image' => true,'width' => 420,'height' => 300,'class' => 'pc-style-list-editorial'],
        'featured-split' => ['label' => 'Featured split','mode' => 'featured','image' => true,'width' => 900,'height' => 600,'class' => 'pc-style-featured-split'],
        'carousel-cards' => ['label' => 'Card carousel','mode' => 'carousel','image' => true,'width' => 600,'height' => 420,'class' => 'pc-style-carousel-cards'],
        'carousel-peek' => ['label' => 'Peek carousel','mode' => 'carousel','image' => true,'width' => 720,'height' => 480,'class' => 'pc-style-carousel-peek'],
        'carousel-centered' => ['label' => 'Centered carousel','mode' => 'carousel','image' => true,'width' => 800,'height' => 520,'class' => 'pc-style-carousel-centered'],
        'carousel-minimal' => ['label' => 'Minimal text carousel','mode' => 'carousel','image' => false,'width' => 600,'height' => 400,'class' => 'pc-style-carousel-minimal'],
        'carousel-coverflow' => ['label' => 'Coverflow carousel','mode' => 'carousel','image' => true,'width' => 760,'height' => 560,'class' => 'pc-style-carousel-coverflow'],
        'slideshow-hero' => ['label' => 'Full-width hero slideshow','mode' => 'slideshow','image' => true,'width' => 1600,'height' => 800,'class' => 'pc-style-slideshow-hero'],
        'slideshow-split' => ['label' => 'Split-content slideshow','mode' => 'slideshow','image' => true,'width' => 900,'height' => 700,'class' => 'pc-style-slideshow-split'],
        'slideshow-fade' => ['label' => 'Soft fade slideshow','mode' => 'slideshow','image' => true,'width' => 1400,'height' => 760,'class' => 'pc-style-slideshow-fade'],
        'slideshow-cinematic' => ['label' => 'Cinematic slideshow','mode' => 'slideshow','image' => true,'width' => 1600,'height' => 900,'class' => 'pc-style-slideshow-cinematic'],
        'slideshow-quote' => ['label' => 'Portrait quote slideshow','mode' => 'slideshow','image' => true,'width' => 420,'height' => 420,'class' => 'pc-style-slideshow-quote'],
        'testimonial-quotes' => ['label' => 'Quote card wall','mode' => 'grid','image' => false,'width' => 300,'height' => 300,'class' => 'pc-style-testimonial-quotes'],
        'testimonial-portraits' => ['label' => 'Portrait testimonials','mode' => 'grid','image' => true,'width' => 320,'height' => 320,'class' => 'pc-style-testimonial-portraits'],
        'product-shop' => ['label' => 'Classic shop grid','mode' => 'grid','image' => true,'width' => 600,'height' => 760,'class' => 'pc-style-product-shop'],
        'product-minimal' => ['label' => 'Minimal product cards','mode' => 'grid','image' => true,'width' => 640,'height' => 800,'class' => 'pc-style-product-minimal'],
        'product-editorial' => ['label' => 'Editorial products','mode' => 'featured','image' => true,'width' => 900,'height' => 1100,'class' => 'pc-style-product-editorial'],
        'metrics-band' => ['label' => 'Metrics band','mode' => 'grid','image' => false,'width' => 400,'height' => 300,'class' => 'pc-style-metrics-band'],
        'pricing-plans' => ['label' => 'Pricing plans','mode' => 'grid','image' => false,'width' => 500,'height' => 400,'class' => 'pc-style-pricing-plans'],
        'gallery-mosaic' => ['label' => 'Gallery mosaic','mode' => 'grid','image' => true,'width' => 800,'height' => 650,'class' => 'pc-style-gallery-mosaic'],
        'cta-banner' => ['label' => 'CTA banner','mode' => 'list','image' => false,'width' => 900,'height' => 500,'class' => 'pc-style-cta-banner'],
        'cta-visual' => ['label' => 'Visual CTA cards','mode' => 'grid','image' => true,'width' => 900,'height' => 600,'class' => 'pc-style-cta-visual'],
    ];

    private const RECOMMENDED = [
        'service' => ['cards-clean','cards-image','list-editorial','featured-split','carousel-cards'],
        'team-member' => ['testimonial-portraits','cards-image','carousel-centered','carousel-minimal','featured-split'],
        'product' => ['product-shop','product-minimal','product-editorial','carousel-cards','slideshow-split'],
        'blog-post' => ['cards-image','list-editorial','featured-split','carousel-peek','slideshow-split'],
        'portfolio' => ['gallery-mosaic','cards-overlay','featured-split','carousel-coverflow','slideshow-cinematic'],
        'slideshow' => ['slideshow-hero','slideshow-split','slideshow-fade','slideshow-cinematic','slideshow-quote'],
        'testimonial' => ['testimonial-quotes','testimonial-portraits','slideshow-quote','carousel-centered','carousel-minimal'],
        'metric' => ['metrics-band','cards-clean','carousel-minimal','slideshow-quote'],
        'gallery-item' => ['gallery-mosaic','cards-image','carousel-peek','carousel-coverflow','slideshow-fade'],
        'feature' => ['cards-clean','cards-image','list-editorial','featured-split','carousel-cards'],
        'pricing' => ['pricing-plans','product-minimal','featured-split','carousel-cards'],
        'call-to-action' => ['cta-banner','cta-visual','featured-split','slideshow-hero','carousel-centered'],
    ];

    public function all(): array
    {
        return self::STYLES;
    }

    public function recommendations(string $postType): array
    {
        return self::RECOMMENDED[$postType] ?? self::RECOMMENDED['service'];
    }

    public function get(string $id): array
    {
        if (!isset(self::STYLES[$id])) {
            throw new \InvalidArgumentException("Unknown collection style: {$id}");
        }
        return ['id' => $id] + self::STYLES[$id];
    }

    public function resolve(array $props, string $postType): array
    {
        $id = (string) ($props['style'] ?? '');
        if (isset(self::STYLES[$id])) {
            return $this->get($id);
        }
        $legacy = (string) ($props['display'] ?? '');
        $map = ['cards' => 'cards-clean','grid' => 'cards-clean','list' => 'list-editorial','featured' => 'featured-split','carousel' => 'carousel-cards','slideshow' => 'slideshow-hero'];
        return $this->get($map[$legacy] ?? $this->recommendations($postType)[0]);
    }

    public function catalog(): array
    {
        $styles = [];
        foreach (self::STYLES as $id => $style) {
            $styles[] = ['id' => $id] + $style;
        }
        return ['styles' => $styles,'recommended' => self::RECOMMENDED];
    }
}
