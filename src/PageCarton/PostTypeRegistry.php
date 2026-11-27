<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class PostTypeRegistry
{
    private const TYPES = ['service' => ['article_types' => 'service'],'team-member' => ['article_types' => 'team-member','post_type_custom_fields' => 'position,full_name,facebook_url,twitter_url,instagram_url,linkedin_url'],'product' => ['article_types' => 'product','true_post_type' => 'product'],'blog-post' => ['article_types' => 'blog-post','true_post_type' => 'article'],'portfolio' => ['article_types' => 'portfolio','true_post_type' => 'link'],'slideshow' => ['article_types' => 'slideshow'],'testimonial' => ['article_types' => 'testimonial','post_type_custom_fields' => 'position,full_name'],'metric' => ['article_types' => 'metric','post_type_custom_fields' => 'number'],'gallery-item' => ['article_types' => 'gallery-item'],'feature' => ['article_types' => 'feature'],'pricing' => ['article_types' => 'pricing','true_post_type' => 'product','post_type_custom_fields' => 'feature_1,feature_2,feature_3,feature_4,feature_5'],'call-to-action' => ['article_types' => 'call-to-action','true_post_type' => 'link']];

    private const ALIASES = ['' => 'service','post' => 'blog-post','posts' => 'blog-post','blog' => 'blog-post','blog_posts' => 'blog-post','services' => 'service','testimonials' => 'testimonial','portfolios' => 'portfolio'];

    public function normalize(string $name): string
    {
        $name = strtolower(trim($name));
        return self::ALIASES[$name] ?? $name;
    }

    public function has(string $name): bool
    {
        return isset(self::TYPES[$this->normalize($name)]);
    }

    public function get(string $name): array
    {
        $normalized = $this->normalize($name);
        if (!isset(self::TYPES[$normalized])) {
            throw new \InvalidArgumentException("Unknown post type: {$name}");
        }
        return self::TYPES[$normalized];
    }

    public function all(): array
    {
        return self::TYPES;
    }
}
