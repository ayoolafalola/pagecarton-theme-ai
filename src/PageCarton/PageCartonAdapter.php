<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

use PageCarton\Components\CartComponent;
use PageCarton\Components\CollectionCard;
use PageCarton\Components\ComponentRegistry;
use PageCarton\Components\ContactFormComponent;
use PageCarton\Renderer\NavigationStyle;
use PageCarton\Renderer\SliderMarkup;
use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;

final class PageCartonAdapter
{
    /** What PageCarton fills in on product cards: its add-to-cart form, the old price and the percentage saved. */
    private const PRODUCT_PLACEHOLDERS = ['cart_button' => '{{{button_add_to_cart}}}', 'old_price' => '{{{item_old_price}}}', 'savings' => '{{{price_percentage_savings}}}'];

    public function __construct(
        private readonly ComponentRegistry $components = new ComponentRegistry(),
        private readonly PostTypeRegistry $postTypes = new PostTypeRegistry(),
        private readonly PaginationRules $pagination = new PaginationRules(),
        private readonly DependencyRegistry $dependencies = new DependencyRegistry(),
    ) {}

    public function renderPage(ThemeState $theme, ThemePage $page): string
    {
        return $this->document($theme, $page->title, $this->renderSections($theme, $page), $page->path);
    }

    public function renderTemplate(ThemeState $theme): string
    {
        return $this->document($theme, (string) ($theme->site['name'] ?? ''), $this->templateSections($theme), '/');
    }

    public function renderDefaultLayout(ThemeState $theme): string
    {
        return $this->document($theme, 'Default Layout', $this->renderSections($theme, $this->largestPage($theme)), '/default-layout');
    }

    public function renderPostViewer(ThemeState $theme, ?string $postType = null): string
    {
        $params = ['class' => 'Application_Article_View'];
        $body = '<img class="pc-post-cover" src="{{{document_url_uri}}}?width=1200&amp;height=630" alt=""><h1>{{{article_title}}}</h1><p>{{{article_description}}}</p><div>{{{article_content}}}</div>';
        $sectionName = $postType ? 'post-viewer-' . $postType : 'post-viewer';
        $content = '<section data-pc-section-name="' . $this->e($sectionName) . '" class="pc-section pc-post-viewer"><div class="container">' . $this->widget($params, $body) . '</div></section>';
        return $this->document($theme, 'Post Viewer', $content, $postType ? '/post-viewer-' . $postType : '/post-viewer');
    }

    public function renderComponent(ThemeState $theme, ThemeComponent $component): string
    {
        $p = $component->props;
        if ($component->type === 'cart') {
            // PageCarton repeats <repeat> once per item in the cart and fills the totals around it.
            $row = '<repeat>' . CartComponent::row('{{{subscription_label}}}', '{{{item_link}}}', '{{{multiple}}}', '{{{price}}}', '{{{total}}}', '{{{delete_url}}}') . '</repeat>';
            $cart = CartComponent::markup($p, '{{{no_of_distinct_items}}}', $row, '{{{currency}}}{{{grand_total_price}}}', '{{{empty_cart_url}}}', '', fn(string $url) => $this->routeHref($url));
            $checkout = !empty($p['show_checkout']) ? '<div class="pc-checkout" id="pc-checkout"><h3>Delivery and payment</h3>' . $this->widget(['class' => 'Application_Subscription_Checkout'], '') . '</div>' : '';

            return '<section id="' . $this->e($component->id) . '" data-pc-section-name="' . $this->e($component->id) . '" class="pc-section pc-cart-section"><div class="container">'
                . $this->widget(['class' => 'Application_Subscription_Cart'], $cart) . $checkout . '</div></section>' . "\n";
        }
        if ($component->type === 'contact-form') {
            // PageCarton's own contact form: messages land in the site's inbox.
            $form = $this->widget(['class' => 'Application_ContactUs_Creator'], '');

            return '<section id="' . $this->e($component->id) . '" data-pc-section-name="' . $this->e($component->id) . '" class="pc-section"><div class="container">' . ContactFormComponent::layout($p, $form) . '</div></section>' . "\n";
        }
        if ($component->type === 'product-grid') {
            $columns = max(2, (int) ($p['columns'] ?? 3));
            $display = in_array($p['display'] ?? '', ['grid','cards','carousel','slideshow'], true) ? $p['display'] : 'grid';
            $previewCount = in_array($display, ['carousel','slideshow'], true) ? max(4, $columns) : $columns;
            $params = ['class' => 'Application_Article_ShowAll'] + $this->postTypes->get('product') + ['add_a_new_post' => $previewCount,'no_of_post_to_show' => (int) ($p['page_size'] ?? 12)];
            $fields = ['title' => '{{{article_title}}}', 'text' => '{{{article_description}}}', 'link' => '{{{post_link}}}', 'image_alt' => '{{{article_title}}}', 'image' => '{{{document_url_uri}}}?width=' . max(1, (int) ($p['image_width'] ?? 600)) . '&height=' . max(1, (int) ($p['image_height'] ?? 700))]
                + (!array_key_exists('show_price', $p) || $p['show_price'] ? ['meta' => '{{{item_price_with_currency}}}'] : [])
                + self::PRODUCT_PLACEHOLDERS;
            $item = CollectionCard::render('product', $fields, !empty($p['show_image']), $display);
            $track = '<div class="pc-grid pc-collection-' . $display . ' pc-columns-' . $columns . '" data-pc-track><repeat>' . $item . '</repeat></div>';
            $body = $this->interactive($display, $track, $p);
            return $this->editableWidgetSection($component, 'pc-products', '<h2>' . $this->e($p['heading'] ?? 'Shop Products') . '</h2>', $params, $body);
        }
        if ($component->type === 'category-list') {
            $columns = max(2, (int) ($p['columns'] ?? 3));
            $params = ['class' => 'Application_Category_ShowAll','add_a_new_post' => $columns,'no_of_post_to_show' => max($columns, (int) ($p['page_size'] ?? $columns))];
            $image = !empty($p['show_image']) ? '<img class="pc-card-cover" src="' . $this->postImage($p, 600, 400) . '" alt="{{{category_label}}}">' : '';
            $item = '<article class="pc-card">' . $image . '<a href="{{{post_link}}}"><h3>{{{category_label}}}</h3></a><p>{{{category_description}}}</p></article>';
            $body = '<div class="pc-grid pc-columns-' . $columns . '"><repeat>' . $item . '</repeat></div>';
            return $this->editableWidgetSection($component, 'pc-categories', '<h2>' . $this->e($p['heading'] ?? 'Browse Categories') . '</h2>', $params, $body);
        }
        if ($component->type !== 'collection') {
            return $this->components->get($component->type)->renderExport($component, $theme);
        }
        if (CollectionCard::items($p) !== []) {
            // Items written in the theme are part of the design, not PageCarton posts.
            return $this->components->get('collection')->renderExport($component, $theme);
        }
        $postType = $this->postTypes->normalize((string) ($p['post_type'] ?? ''));
        $columns = max(1, (int) ($p['columns'] ?? 3));
        $style = (new CollectionStyleRegistry())->resolve($p, $postType);
        $display = $style['mode'];
        $previewCount = in_array($display, ['carousel','slideshow'], true) ? max(4, $columns) : $columns;
        $params = ['class' => 'Application_Article_ShowAll'] + $this->postTypes->get($postType) + ['add_a_new_post' => $previewCount] + $this->pagination->parameters($p);
        $category = $p['category'] ?? [];
        if (isset($category['name'])) {
            $params['category_name'] = $category['name'];
        }
        if (!empty($category['dynamic'])) {
            $params['allow_dynamic_category_selection'] = true;
            $params['pc_module_url_values_category_offset'] = (int) ($category['offset'] ?? 0);
        }
        $heading = trim((string) ($p['heading'] ?? ''));
        $styleLabel = trim((string) ($p['style_label'] ?? ''));
        $contentLabel = trim((string) ($p['content_label'] ?? ''));
        $eyebrow = $styleLabel !== '' ? '<span class="pc-eyebrow">' . $this->e($styleLabel) . '</span>' : '';
        $title = $heading !== '' ? '<h2>' . $this->e($heading) . '</h2>' : '';
        $badge = $contentLabel !== '' ? '<span class="pc-dynamic-badge">' . $this->e($contentLabel) . '</span>' : '';
        $collectionHeading = ($eyebrow . $title . $badge) !== '' ? '<div class="pc-collection-heading"><div>' . $eyebrow . $title . '</div>' . $badge . '</div>' : '';
        $showImage = array_key_exists('show_image', $p) ? !empty($p['show_image']) : $style['image'];
        $width = max(1, (int) ($p['image_width'] ?? $style['width']));
        $height = max(1, (int) ($p['image_height'] ?? $style['height']));
        $fields = [
            'title' => '{{{article_title}}}', 'text' => '{{{article_description}}}', 'link' => '{{{post_link}}}',
            'image' => '{{{document_url_uri}}}?width=' . ($postType === 'testimonial' ? 160 : $width) . '&height=' . ($postType === 'testimonial' ? 160 : $height), 'image_alt' => '{{{article_title}}}',
            'meta' => match ($postType) {
                'product', 'pricing' => '{{{item_price_with_currency}}}',
                'metric' => '{{{number}}}',
                'team-member' => '{{{position}}}',
                'testimonial' => '{{{position}}}',
                default => '',
            },
            'name' => $postType === 'testimonial' ? '{{{full_name}}}' : '',
            'button_text' => match ($postType) {
                'pricing' => 'Choose plan',
                'call-to-action', 'service', 'slideshow' => 'Learn more',
                default => '',
            },
            'button_url' => '{{{post_link}}}',
        ];
        if ($postType === 'product') {
            $fields += self::PRODUCT_PLACEHOLDERS;
        }
        $item = CollectionCard::render($postType, $fields, $showImage || $postType === 'testimonial', $display);
        $track = '<div class="pc-grid pc-collection-' . $display . ' pc-columns-' . $columns . ' ' . $this->e($style['class']) . '" data-pc-track><repeat>' . $item . '</repeat></div>';
        $body = $this->interactive($display, $track, $p) . $this->paginator($p);
        return $this->editableWidgetSection($component, 'pc-collection', $collectionHeading, $params, $body);
    }

    private function editableWidgetSection(
        ThemeComponent $component,
        string $class,
        string $before,
        array $parameters,
        string $widgetBody,
    ): string {
        return '<section id="' . $this->e($component->id) . '" data-pc-section-name="' . $this->e($component->id) . '" class="pc-section ' . $this->e($class) . '"><div class="container">' . $before . $this->widget($parameters, $widgetBody) . '</div></section>' . "\n";
    }

    private function renderSections(ThemeState $theme, ThemePage $page): string
    {
        $sections = '';
        foreach ($page->sections as $component) {
            $sections .= $this->renderComponent($theme, $component);
        }
        return $sections;
    }

    private function largestPage(ThemeState $theme): ThemePage
    {
        $largest = $theme->pages[0] ?? null;
        if (!$largest) {
            throw new \InvalidArgumentException('A PageCarton theme must contain at least one page.');
        }
        foreach ($theme->pages as $page) {
            if (count($page->sections) > count($largest->sections)) {
                $largest = $page;
            }
        }
        return $largest;
    }

    private function templateSections(ThemeState $theme): string
    {
        $count = max(1, count($this->largestPage($theme)->sections));
        $sections = TemplateRules::CONTENT_ANCHOR;
        for ($index = 2;$index <= $count;$index++) {
            $sections .= '<section data-pc-section-name="template-section-' . $index . '"></section>';
        }
        return $sections;
    }

    private function widget(array $parameters, string $body): string
    {
        return '<widget><script type="application/json">' . json_encode($parameters, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . $body . '</widget>' . "\n";
    }

    private function postImage(array $props, int $defaultWidth, int $defaultHeight): string
    {
        $width = max(1, (int) ($props['image_width'] ?? $defaultWidth));
        $height = max(1, (int) ($props['image_height'] ?? $defaultHeight));
        return '{{{document_url_uri}}}?width=' . $width . '&amp;height=' . $height;
    }

    private function interactive(string $display, string $track, array $props): string
    {
        return SliderMarkup::wrap($display, $track, $props, trim((string) ($props['heading'] ?? '')));
    }

    private function paginator(array $props): string
    {
        if (empty($props['pagination'])) {
            return '';
        }
        return '<nav class="pc-pagination"><data-paginator_before><repeat><a href="{{{pagination_url}}}">{{{pagination_number}}}</a></repeat></data-paginator_before><span>{{{paginator_current_page_number}}}</span><data-paginator_after><repeat><a href="{{{pagination_url}}}">{{{pagination_number}}}</a></repeat></data-paginator_after></nav>';
    }

    private function document(ThemeState $theme, string $title, string $content, string $path): string
    {
        $site = $this->e($theme->site['name'] ?? '');
        $lang = $this->e($theme->site['language'] ?? 'en');
        $items = '';
        foreach ($theme->navigation as $index => $item) {
            $route = (string) ($item['path'] ?? '#');
            $active = $index === 0 ? ' class="active"' : '';
            $items .= '<li' . $active . '><a href="' . $this->e($this->routeHref($route)) . '" class="nav-link">' . $this->e($item['label'] ?? '') . '</a></li>';
        }
        $navigationSettings = (array) ($theme->settings['navigation'] ?? []);
        $dynamic = !array_key_exists('dynamic_menu', $navigationSettings) || !empty($navigationSettings['dynamic_menu']);
        if ($dynamic) {
            $parameters = ['class' => 'Ayoola_Menu'];
            $menuName = trim((string) ($navigationSettings['menu_name'] ?? ''));
            if ($menuName !== '') {
                $parameters['menu_name'] = $menuName;
            }
            $items .= $this->widget($parameters, '<li><a href="{{{url}}}" class="nav-link">{{{option_name}}}</a></li>');
        }
        $menuIgnore = $dynamic ? '' : ' data-pc-menu-ignore="1"';
        $nav = '<nav class="site-navigation" role="navigation"' . $menuIgnore . '><ul class="site-menu main-menu">' . $items . '</ul></nav>';
        $deps = $this->dependencyTags($theme);
        $logo = $this->assetSrc((string) ($theme->design['brand']['logo'] ?? ''), $theme);
        $brand = '<img src="' . $this->e($logo !== '' ? $logo : '/img/logo.png?height=58') . '" alt="{Organization Name}">';
        $favicon = $this->assetSrc((string) ($theme->design['brand']['favicon'] ?? ''), $theme);
        $faviconTag = $favicon !== '' ? '<link rel="icon" href="' . $this->e($favicon) . '">' : '';
        $footer = $theme->settings['footer'] ?? [];
        $columns = '';
        foreach ($footer['columns'] ?? [] as $column) {
            $columns .= '<div><h3>' . $this->e($column['title'] ?? '') . '</h3><p>' . $this->e($column['content'] ?? '') . '</p></div>';
        }
        $footerText = $this->e($footer['text'] ?? '© {Organization Name}. All rights reserved.');
        return '<!DOCTYPE html><html lang="' . $lang . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . $this->e($title) . ' | ' . $site . '</title>' . $faviconTag . $deps['css'] . '<link rel="stylesheet" href="assets/css/style.css"></head><body><header class="' . NavigationStyle::headerClass($theme->design) . '"><div class="container"><a href="index.html" class="site-logo">' . $brand . '</a>' . NavigationStyle::toggle() . $nav . NavigationStyle::button($theme->design, fn(string $url) => $this->routeHref($url)) . NavigationStyle::shopIcons($theme->settings, fn(string $url) => $this->routeHref($url), '{{{no_of_distinct_items}}}', fn(string $cart) => $this->widget(['class' => 'Application_Subscription_Cart'], $cart)) . '</div></header>' . $content . '<footer class="pc-footer"><div class="container"><div class="pc-footer-columns">' . $columns . '</div>' . $footerText . '</div></footer>' . $deps['js'] . '<script src="assets/js/script.js"></script></body></html>';
    }

    private function routeHref(string $route): string
    {
        if ($route === '#' || preg_match('#^(?:https?:|mailto:|tel:)#i', $route)) {
            return $route;
        }
        return $route === '/' ? 'index.html' : str_replace('/', '-', trim($route, '/')) . '.html';
    }

    private function assetSrc(string $reference, ThemeState $theme): string
    {
        $id = str_starts_with($reference, 'asset:') ? substr($reference, 6) : $reference;
        return (string) ($theme->assets[$id]['src'] ?? '');
    }

    private function dependencyTags(ThemeState $theme): array
    {
        $css = '';
        $js = '';
        $selected = $theme->settings['dependencies'] ?? [];
        if (in_array('swiper', $selected, true) && in_array('owlcarousel', $selected, true)) {
            throw new \InvalidArgumentException('Swiper and OwlCarousel cannot both provide the carousel implementation.');
        }
        foreach ($selected as $name) {
            $dep = $this->dependencies->get((string) $name);
            if (isset($dep['css'])) {
                $css .= '<link rel="stylesheet" href="' . $this->e($dep['css']) . '">';
            }
            if (isset($dep['js'])) {
                $js .= '<script src="' . $this->e($dep['js']) . '"></script>';
            }
        }
        return ['css' => $css,'js' => $js];
    }

    private function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
