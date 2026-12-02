<?php

declare(strict_types=1);

namespace PageCarton\Templates;

use PageCarton\Assets\DemoImages;
use PageCarton\Renderer\NavigationStyle;
use PageCarton\Theme\ThemeState;

/**
 * Complete starting themes, grouped by category. Each one is a full theme definition that uses
 * bundled demo pictures (see DemoImages) and a navigation preset, and exports without editing.
 */
final class ReadyMadeTemplateCatalog
{
    private const CATEGORIES = [
        'ecommerce' => 'Ecommerce (Online Shop)',
        'blog' => 'Blog',
        'corporate' => 'Corporate',
        'personal' => 'Personal',
        'landing' => 'Sales / Landing Page',
    ];

    /** Template ID => category, card text and the picture its card shows. */
    private const TEMPLATES = [
        'commerce-modern' => ['category' => 'ecommerce', 'name' => 'Modern Marketplace', 'description' => 'A clean, flexible storefront for general retail and growing product catalogues.', 'image' => 'shop.jpg'],
        'commerce-boutique' => ['category' => 'ecommerce', 'name' => 'Luxe Boutique', 'description' => 'An editorial, premium shop for fashion, beauty, jewellery and curated goods.', 'image' => 'fashion.jpg'],
        'commerce-bold' => ['category' => 'ecommerce', 'name' => 'Bold Retail', 'description' => 'A high-energy conversion-focused store for launches, gadgets and popular products.', 'image' => 'headphones.jpg'],
        'commerce-fresh' => ['category' => 'ecommerce', 'name' => 'Fresh Market', 'description' => 'A friendly grocery and food shop with categories, weekly deals and delivery details.', 'image' => 'grocery.jpg'],
        'blog-journal' => ['category' => 'blog', 'name' => 'Quiet Journal', 'description' => 'A calm, typographic blog for essays, newsletters and personal writing.', 'image' => 'workspace.jpg'],
        'blog-wanderlust' => ['category' => 'blog', 'name' => 'Wanderlust', 'description' => 'A photo-led travel blog with destination guides and a gallery.', 'image' => 'mountains.jpg'],
        'blog-kitchen' => ['category' => 'blog', 'name' => 'Kitchen Notes', 'description' => 'A warm food blog for recipes, cooking tips and restaurant reviews.', 'image' => 'food.jpg'],
        'corporate-summit' => ['category' => 'corporate', 'name' => 'Summit Consulting', 'description' => 'A trustworthy site for consultancies and professional services firms.', 'image' => 'meeting.jpg'],
        'corporate-apex' => ['category' => 'corporate', 'name' => 'Apex Technologies', 'description' => 'A confident technology company site with solutions, pricing and customer stories.', 'image' => 'analytics.jpg'],
        'corporate-atelier' => ['category' => 'corporate', 'name' => 'Atelier Architects', 'description' => 'A refined portfolio site for architecture, interior and design studios.', 'image' => 'architecture.jpg'],
        'personal-designer' => ['category' => 'personal', 'name' => 'Creative Portfolio', 'description' => 'A personal portfolio for designers and creatives to show work and win clients.', 'image' => 'portrait-woman.jpg'],
        'personal-photographer' => ['category' => 'personal', 'name' => 'Lens & Light', 'description' => 'A dark, image-first site for photographers and visual artists.', 'image' => 'camera.jpg'],
        'personal-developer' => ['category' => 'personal', 'name' => 'Developer Profile', 'description' => 'A résumé and project showcase for developers and technical freelancers.', 'image' => 'code.jpg'],
        'landing-launch' => ['category' => 'landing', 'name' => 'Product Launch', 'description' => 'A focused launch page that sells one product with features, pricing and pre-orders.', 'image' => 'headphones.jpg'],
        'landing-saas' => ['category' => 'landing', 'name' => 'SaaS Starter', 'description' => 'A conversion-focused page for software with metrics, features, pricing and a free trial.', 'image' => 'analytics.jpg'],
        'landing-restaurant' => ['category' => 'landing', 'name' => 'Table & Co', 'description' => 'A reservation page for restaurants, cafés and events with a menu preview.', 'image' => 'restaurant.jpg'],
    ];

    /** @return list<array{id:string,name:string,available:bool,count:int}> */
    public function categories(): array
    {
        $counts = array_count_values(array_column(self::TEMPLATES, 'category'));
        $categories = [];
        foreach (self::CATEGORIES as $id => $name) {
            $categories[] = ['id' => $id, 'name' => $name, 'available' => ($counts[$id] ?? 0) > 0, 'count' => $counts[$id] ?? 0];
        }

        return $categories;
    }

    /** @return list<array<string,mixed>> */
    public function list(): array
    {
        $list = [];
        foreach (self::TEMPLATES as $id => $meta) {
            $definition = $this->definition($id);
            $list[] = [
                'id' => $id,
                'category' => $meta['category'],
                'name' => $meta['name'],
                'description' => $meta['description'],
                'accent' => $definition['design']['colors']['primary'],
                'background' => $definition['design']['colors']['surface'],
                'image' => '/assets/demo/' . $meta['image'],
                'navigation' => NavigationStyle::PRESETS[$definition['design']['navigation']['preset']]['name'],
                'pages' => count($definition['pages']),
            ];
        }

        return $list;
    }

    public function create(string $templateId, string $themeId, string $siteName, string $description = ''): ThemeState
    {
        $definition = $this->definition($templateId);
        $definition['theme']['name'] = $themeId;
        if (trim($siteName) !== '') {
            $definition['site']['name'] = trim($siteName);
            $definition['settings']['footer']['text'] = '© ' . trim($siteName) . '. All rights reserved.';
        }
        if (trim($description) !== '') {
            $definition['site']['description'] = trim($description);
        }

        return ThemeState::fromArray($definition);
    }

    /** @return array<string,mixed> */
    private function definition(string $id): array
    {
        return match ($id) {
            'commerce-modern' => $this->modern(),
            'commerce-boutique' => $this->boutique(),
            'commerce-bold' => $this->bold(),
            'commerce-fresh' => $this->fresh(),
            'blog-journal' => $this->journal(),
            'blog-wanderlust' => $this->wanderlust(),
            'blog-kitchen' => $this->kitchen(),
            'corporate-summit' => $this->summit(),
            'corporate-apex' => $this->apex(),
            'corporate-atelier' => $this->atelier(),
            'personal-designer' => $this->designer(),
            'personal-photographer' => $this->photographer(),
            'personal-developer' => $this->developer(),
            'landing-launch' => $this->launch(),
            'landing-saas' => $this->saas(),
            'landing-restaurant' => $this->restaurant(),
            default => throw new \InvalidArgumentException("Unknown ready-made template: {$id}"),
        };
    }

    // ---------------------------------------------------------------- Ecommerce

    private function modern(): array
    {
        return $this->store([
            'name' => 'Modern Marketplace',
            'description' => 'Everything you need, delivered with confidence.',
            'colors' => ['primary' => '#2563eb','secondary' => '#0f172a','background' => '#ffffff','surface' => '#eff6ff','text' => '#172033','muted' => '#64748b'],
            'fonts' => ['Inter', 'Inter'],
            'radius' => 12,
            'navigation' => ['split', ['text' => 'Shop now', 'url' => '/shop']],
            'hero' => ['heading' => 'Better products for everyday life','description' => 'Discover reliable favourites, new arrivals and useful essentials selected for modern living.','button' => $this->button('Shop the collection', '/shop'),'image' => $this->img('shop'),'image_alt' => 'Inside a bright, modern shop'],
            'hero_variant' => 'split',
            'story' => ['heading' => 'Why customers choose us','content' => 'Thoughtfully selected products, transparent pricing, secure checkout and helpful support—from browsing to delivery.'],
            'featured_style' => 'carousel-peek',
            'products' => [['watch.jpg', 'headphones.jpg', 'fashion.jpg', 'interior.jpg'], ['Everyday smart watch', 'Studio headphones', 'Linen shirt edit', 'Living room set']],
            'css' => '.pc-product-card{transition:transform .2s,box-shadow .2s}.pc-product-card:hover{transform:translateY(-6px);box-shadow:0 24px 60px #0f172a1a}.pc-header{box-shadow:0 8px 30px #0f172a0a}',
        ]);
    }

    private function boutique(): array
    {
        return $this->store([
            'name' => 'Luxe Boutique',
            'description' => 'Considered pieces for a beautifully individual life.',
            'colors' => ['primary' => '#a16207','secondary' => '#292524','background' => '#fffdf8','surface' => '#f5efe3','text' => '#292524','muted' => '#78716c'],
            'fonts' => ['Georgia', 'Inter'],
            'radius' => 0,
            'navigation' => ['centered', null],
            'hero' => ['heading' => 'Timeless pieces, thoughtfully chosen','description' => 'Explore a refined edit of distinctive essentials designed to be loved beyond the season.','button' => $this->button('Discover the edit', '/shop'),'image' => $this->img('fashion'),'image_alt' => 'A rail of neutral clothing'],
            'hero_variant' => 'image-background',
            'story' => ['heading' => 'The art of thoughtful selection','content' => 'We favour enduring design, considered materials and pieces with a story. Every collection is chosen to feel personal and lasting.','image' => $this->img('interior'),'image_alt' => 'A calm, styled living room'],
            'story_variant' => 'feature',
            'featured_style' => 'slideshow-cinematic',
            'products' => [['fashion.jpg', 'interior.jpg', 'watch.jpg', 'lifestyle.jpg'], ['The linen edit', 'Home objects', 'Quiet luxury watch', 'Weekend essentials']],
            'css' => '.pc-hero{min-height:82vh}.pc-hero-content{max-width:720px}.pc-card{border-radius:0;box-shadow:none;border-color:#a1620730}.pc-product-card .pc-card-image{border-radius:0}.pc-header nav a{font-family:Georgia,serif;font-weight:400}.pc-section{letter-spacing:.01em}',
        ]);
    }

    private function bold(): array
    {
        return $this->store([
            'name' => 'Bold Retail',
            'description' => 'Big finds. Fast checkout. Zero fuss.',
            'colors' => ['primary' => '#e11d48','secondary' => '#18181b','background' => '#ffffff','surface' => '#fff1f2','text' => '#18181b','muted' => '#71717a'],
            'fonts' => ['Poppins', 'Inter'],
            'radius' => 24,
            'navigation' => ['dark', ['text' => 'Shop deals', 'url' => '/shop']],
            'hero' => ['heading' => 'The products everyone is talking about','description' => 'Shop trending picks, limited drops and serious value before they are gone.','button' => $this->button('Shop what is hot', '/shop')],
            'hero_variant' => 'centered',
            'story' => ['heading' => 'Built for fast, confident shopping','content' => 'Clear product choices, up-front pricing, secure checkout and customer support when you need it.','image' => $this->img('headphones'),'image_alt' => 'Headphones on a yellow background'],
            'story_variant' => 'feature',
            'featured_style' => 'carousel-coverflow',
            'products' => [['headphones.jpg', 'watch.jpg', 'fashion.jpg', 'shop.jpg'], ['Noise-cancelling headphones', 'Fitness watch', 'Streetwear drop', 'Mystery bundle']],
            'css' => '.pc-hero{background:linear-gradient(125deg,#18181b 0 48%,#e11d48 48% 100%);color:#fff}.pc-hero p{color:#ffe4e6}.pc-button{text-transform:uppercase;letter-spacing:.05em}.pc-card{border:2px solid #18181b;box-shadow:8px 8px 0 #18181b}.pc-product-card:hover{transform:translate(-3px,-3px);box-shadow:12px 12px 0 #e11d48}',
        ]);
    }

    private function fresh(): array
    {
        return $this->store([
            'name' => 'Fresh Market',
            'description' => 'Fresh groceries and pantry favourites, delivered to your door.',
            'colors' => ['primary' => '#16a34a','secondary' => '#14532d','background' => '#ffffff','surface' => '#f0fdf4','text' => '#1c2b22','muted' => '#5b6b61'],
            'fonts' => ['Poppins', 'Inter'],
            'radius' => 999,
            'navigation' => ['pills', ['text' => 'Order now', 'url' => '/shop']],
            'hero' => ['heading' => 'Fresh food, picked for your table','description' => 'Seasonal fruit and vegetables, bakery favourites and pantry staples with same-day delivery.','button' => $this->button('Start your basket', '/shop'),'image' => $this->img('grocery'),'image_alt' => 'Shelves of fresh fruit and vegetables'],
            'hero_variant' => 'image-background',
            'story' => ['heading' => 'Good food, close to home','content' => 'We work with local farms and trusted suppliers, pack every order by hand and deliver in reusable crates.','image' => $this->img('food'),'image_alt' => 'A freshly prepared plate of food'],
            'story_variant' => 'feature',
            'featured_style' => 'carousel-cards',
            'products' => [['grocery.jpg', 'food.jpg', 'coffee.jpg', 'restaurant.jpg'], ['Weekly vegetable box', 'Ready-to-cook meal kit', 'Single-origin coffee', 'Family dinner bundle']],
            'css' => '.pc-card{border-radius:1.25rem}.pc-section-icon{border-radius:999px}',
        ]);
    }

    /** @param array<string,mixed> $o */
    private function store(array $o): array
    {
        $description = $o['description'];
        $hero = $this->section('home_hero', 'hero', $o['hero'], $o['hero_variant']);

        return $this->site([
            'name' => $o['name'],
            'description' => $description,
            'template' => 'ecommerce',
            'colors' => $o['colors'],
            'fonts' => $o['fonts'],
            'radius' => $o['radius'],
            'navigation' => $o['navigation'],
            'css' => $o['css'],
            'ecommerce' => true,
            'viewer' => ['product'],
            'links' => [['Home', '/'], ['Shop', '/shop'], ['About', '/about'], ['Contact', '/contact'], ['Cart', '/cart']],
            'footer' => [['Shop', 'Products · New arrivals · Cart'], ['Help', 'Contact · Delivery · Returns'], ['Secure checkout', 'Safe payments powered by PageCarton']],
            'pages' => [
                $this->page('home', 'Home', [
                    $hero,
                    $this->section('home_categories', 'category-list', ['heading' => 'Shop by category','columns' => 3,'page_size' => 6,'show_image' => true,'image_width' => 600,'image_height' => 400]),
                    $this->posts('home_products', 'Featured products', 'product', $o['featured_style'], 3, 6, ['autoplay' => true, 'interval' => 4500, 'preview_photos' => $o['products'][0], 'preview_titles' => $o['products'][1]]),
                    $this->section('home_story', 'text', $o['story'], $o['story_variant'] ?? null),
                    $this->cta('home_cta', 'Find your next favourite', 'Browse the full collection and discover something made for you.', $this->button('Explore all products', '/shop')),
                ]),
                $this->page('shop', 'Shop', [
                    $this->hero('shop_hero', 'Shop the collection', 'Browse new arrivals, customer favourites and products chosen for quality.'),
                    $this->posts('shop_products', 'All products', 'product', 'product-shop', 4, 16, ['preview_photos' => $o['products'][0], 'preview_titles' => $o['products'][1]]),
                    $this->cta('shop_help', 'Need help choosing?', 'Our team can help you find the right product.', $this->button('Contact us', '/contact')),
                ]),
                $this->page('about', 'About', [
                    $this->hero('about_hero', 'A store built around better choices', $description),
                    $this->text('about_story', 'Our story', 'We created this shop to make good products easier to discover and easier to buy. We work to offer dependable quality, fair value and a straightforward experience.'),
                    $this->text('about_values', 'What matters to us', 'Quality products. Honest information. Secure shopping. Helpful service. Those principles guide every part of the customer experience.'),
                ]),
                $this->page('cart', 'Cart', [
                    $this->section('cart_summary', 'cart', ['heading' => 'Your shopping cart','empty_text' => 'Your cart is currently empty.','checkout_text' => 'Proceed to checkout']),
                    $this->text('cart_help', 'Secure shopping', 'Your order details are handled securely. Review your items before continuing to checkout.'),
                ]),
                $this->page('checkout', 'Checkout', [
                    $this->hero('checkout_hero', 'Complete your order', 'Review your shopping cart and continue to the secure PageCarton checkout.'),
                    $this->cta('checkout_action', 'Ready to check out?', 'Confirm your products in the cart before completing payment.', $this->button('Review my cart', '/cart')),
                ]),
                $this->contactPage('Questions about a product, delivery or an order? Get in touch with our team.', 'Customer care', $this->button('Return to shop', '/shop')),
            ],
        ]);
    }

    // ---------------------------------------------------------------- Blog

    private function journal(): array
    {
        $stories = ['On slowing down', 'Notes from a quiet morning', 'What I learned from a year of letters', 'The case for fewer, better things'];

        return $this->site([
            'name' => 'Quiet Journal',
            'description' => 'Essays and notes on living, working and paying attention.',
            'template' => 'blog',
            'colors' => ['primary' => '#9a3412','secondary' => '#1c1917','background' => '#fffcf7','surface' => '#f6efe4','text' => '#1c1917','muted' => '#6b625a'],
            'fonts' => ['Georgia', 'Georgia'],
            'radius' => 4,
            'navigation' => ['editorial', null],
            'viewer' => ['blog-post'],
            'css' => '.pc-hero{min-height:56vh}.pc-card{box-shadow:none}.site-logo{font-family:Georgia,serif;font-weight:400;font-size:1.6rem}',
            'footer' => [['Read', 'Essays · Notes · Archive'], ['Subscribe', 'One thoughtful letter, every Sunday.']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Writing about the small things that matter', 'A weekly journal of essays, reading notes and reflections on a slower, more intentional life.', $this->button('Read the latest', '/articles')),
                    $this->posts('home_latest', 'Latest stories', 'blog-post', 'list-editorial', 1, 4, ['preview_photos' => ['workspace.jpg', 'coffee.jpg', 'laptop.jpg', 'interior.jpg'], 'preview_titles' => $stories]),
                    $this->text('home_about', 'Hello, and welcome', 'I write about attention, craft and the everyday rituals that make a good life. New essays arrive every Sunday morning.', 'narrow'),
                    $this->cta('home_subscribe', 'Get the Sunday letter', 'One essay a week, straight to your inbox. No noise, unsubscribe any time.', $this->button('Subscribe', '/contact'), 'card'),
                ]),
                $this->page('articles', 'Articles', [
                    $this->hero('articles_hero', 'All articles', 'Every essay and note, newest first.'),
                    $this->posts('articles_list', '', 'blog-post', 'cards-image', 3, 9, ['pagination' => true, 'preview_photos' => ['coffee.jpg', 'workspace.jpg', 'laptop.jpg', 'landscape.jpg'], 'preview_titles' => $stories]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_intro', 'About the journal', 'Quiet Journal began as a notebook habit and grew into a weekly letter read by thousands. It is written slowly, edited carefully and never sponsored.', 'feature', $this->img('portrait-woman'), 'Portrait of the writer'),
                    $this->text('about_topics', 'What I write about', 'Work and creativity. Books worth rereading. Home, food and simple routines. The tools, places and people that help us pay attention.', 'narrow'),
                ]),
                $this->contactPage('Say hello, suggest a topic or ask about reprints.', 'Write to me', $this->button('Read the journal', '/articles')),
            ],
        ]);
    }

    private function wanderlust(): array
    {
        return $this->site([
            'name' => 'Wanderlust',
            'description' => 'Honest travel guides, routes and photographs from the road.',
            'template' => 'blog',
            'colors' => ['primary' => '#0e7490','secondary' => '#0c1f24','background' => '#ffffff','surface' => '#ecfeff','text' => '#0c1f24','muted' => '#55707a'],
            'fonts' => ['Montserrat', 'Inter'],
            'radius' => 10,
            'navigation' => ['minimal', ['text' => 'Start here', 'url' => '/destinations']],
            'viewer' => ['blog-post'],
            'css' => '.pc-hero.pc-image-background{min-height:88vh}',
            'footer' => [['Explore', 'Destinations · Guides · Gallery'], ['Travel better', 'Slow routes, local food and practical tips.']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Go further. Travel slower.', 'Guides, itineraries and stories from mountains, coastlines and the cities in between.', $this->button('Find your next trip', '/destinations'), 'image-background', $this->img('mountains'), 'Mountains above the clouds at sunrise'),
                    $this->posts('home_featured', 'Latest adventures', 'blog-post', 'featured-split', 3, 4, ['style_label' => 'From the blog', 'preview_photos' => ['travel.jpg', 'landscape.jpg', 'mountains.jpg', 'camera.jpg'], 'preview_titles' => ['Ten days on the coast road', 'A green valley you have never heard of', 'Sunrise above the clouds', 'What is in my camera bag']]),
                    $this->posts('home_gallery', 'From the road', 'gallery-item', 'gallery-mosaic', 3, 6, ['preview_photos' => ['landscape.jpg', 'mountains.jpg', 'travel.jpg', 'lifestyle.jpg', 'camera.jpg', 'coffee.jpg'], 'preview_titles' => ['Highlands', 'Above the clouds', 'Planning the route', 'Golden hour', 'Field notes', 'Morning coffee']]),
                    $this->cta('home_cta', 'Plan a trip with our free guides', 'Routes, budgets and the places locals love, in one place.', $this->button('Browse destinations', '/destinations'), 'banner'),
                ]),
                $this->page('destinations', 'Destinations', [
                    $this->hero('destinations_hero', 'Destinations', 'Practical guides for every kind of traveller.', null, 'image-background', $this->img('travel'), 'A map with a camera and notebook'),
                    $this->posts('destinations_list', 'Guides', 'blog-post', 'cards-image', 3, 9, ['pagination' => true, 'preview_photos' => ['landscape.jpg', 'mountains.jpg', 'travel.jpg', 'lifestyle.jpg']]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'Hi, we are the Wanderlust team', 'Two travellers, one camera and a habit of taking the long way round. We write the guides we wished we had: honest, practical and built around slow travel.', 'feature', $this->img('camera'), 'Cameras and printed photographs'),
                ]),
                $this->contactPage('Collaborations, questions about a guide or a destination we should visit?', 'Get in touch', $this->button('Read the guides', '/destinations')),
            ],
        ]);
    }

    private function kitchen(): array
    {
        $recipes = ['Charred vegetable salad', 'The perfect flat white at home', 'Market-day vegetable soup', 'Sunday roast, simplified'];

        return $this->site([
            'name' => 'Kitchen Notes',
            'description' => 'Seasonal recipes, cooking tips and places worth eating.',
            'template' => 'blog',
            'colors' => ['primary' => '#c2410c','secondary' => '#3b1d0e','background' => '#fffaf5','surface' => '#fff1e6','text' => '#2d1a10','muted' => '#7c6252'],
            'fonts' => ['Poppins', 'Inter'],
            'radius' => 14,
            'navigation' => ['pills', null],
            'viewer' => ['blog-post'],
            'css' => '.pc-card{border:0;box-shadow:0 18px 50px #3b1d0e14}',
            'footer' => [['Cook', 'Recipes · Techniques · Reviews'], ['Newsletter', 'A new recipe every Friday.']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Simple food, cooked with care', 'Seasonal recipes you can make on a weeknight, plus the techniques that make them work.', $this->button('Browse recipes', '/recipes'), 'split', $this->img('food'), 'A colourful plated dish'),
                    $this->posts('home_recipes', 'Latest recipes', 'blog-post', 'cards-image', 3, 6, ['preview_photos' => ['food.jpg', 'coffee.jpg', 'grocery.jpg', 'restaurant.jpg'], 'preview_titles' => $recipes]),
                    $this->text('home_tip', 'Cook from the market', 'Start with what looks best that week, keep a few pantry staples and let simple techniques do the rest. Every recipe here is tested at least three times.', 'feature', $this->img('grocery'), 'Fresh vegetables at a market'),
                    $this->posts('home_reviews', 'Places we love', 'blog-post', 'carousel-cards', 3, 6, ['preview_photos' => ['restaurant.jpg', 'coffee.jpg', 'food.jpg'], 'preview_titles' => ['A neighbourhood bistro', 'The best coffee in town', 'Small plates, big flavour']]),
                ]),
                $this->page('recipes', 'Recipes', [
                    $this->hero('recipes_hero', 'Recipes', 'Weeknight dinners, weekend projects and everything in between.'),
                    $this->posts('recipes_list', '', 'blog-post', 'cards-image', 3, 12, ['pagination' => true, 'preview_photos' => ['food.jpg', 'grocery.jpg', 'coffee.jpg', 'restaurant.jpg'], 'preview_titles' => $recipes]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'From my kitchen to yours', 'I am a home cook who believes good food should be simple, seasonal and shared. Kitchen Notes is where I keep the recipes my friends keep asking for.', 'feature', $this->img('coffee'), 'Two coffees on a table'),
                ]),
                $this->contactPage('Recipe questions, collaborations or a restaurant we should try?', 'Say hello', $this->button('Find a recipe', '/recipes')),
            ],
        ]);
    }

    // ---------------------------------------------------------------- Corporate

    private function summit(): array
    {
        return $this->site([
            'name' => 'Summit Consulting',
            'description' => 'Strategy, operations and change for growing organisations.',
            'template' => 'corporate',
            'colors' => ['primary' => '#1d4ed8','secondary' => '#0b1b3a','background' => '#ffffff','surface' => '#f1f5fb','text' => '#0f1b2d','muted' => '#5a6b82'],
            'fonts' => ['Manrope', 'Inter'],
            'radius' => 8,
            'navigation' => ['split', ['text' => 'Book a consultation', 'url' => '/contact']],
            'css' => '.pc-header{box-shadow:0 6px 24px #0b1b3a0d}',
            'footer' => [['Services', 'Strategy · Operations · Transformation'], ['Company', 'About · Team · Careers'], ['Contact', 'hello@example.com · +234 800 000 0000']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Clear strategy. Confident execution.', 'We help leadership teams make better decisions, simplify operations and deliver change that lasts.', $this->button('Talk to an advisor', '/contact'), 'split', $this->img('meeting'), 'A team meeting in a bright office'),
                    $this->posts('home_metrics', '', 'metric', 'metrics-band', 4, 4, ['preview_titles' => ['Clients served', 'Projects delivered', 'Average ROI', 'Years in business']]),
                    $this->posts('home_services', 'How we help', 'service', 'cards-clean', 3, 6, ['style_label' => 'Services', 'preview_titles' => ['Growth strategy', 'Operational excellence', 'Digital transformation']]),
                    $this->text('home_approach', 'An approach built on evidence', 'Every engagement starts with listening and data. We work side by side with your team, share what we learn and leave you with the skills to keep improving.', 'feature', $this->img('presentation'), 'Consultants working together'),
                    $this->posts('home_testimonials', 'What clients say', 'testimonial', 'testimonial-quotes', 3, 3),
                    $this->cta('home_cta', 'Ready to plan your next move?', 'Book a free 30-minute consultation with a senior advisor.', $this->button('Book a consultation', '/contact'), 'banner'),
                ]),
                $this->page('services', 'Services', [
                    $this->hero('services_hero', 'Services', 'Practical support from strategy through to delivery.'),
                    $this->posts('services_list', '', 'service', 'list-editorial', 1, 8, ['preview_titles' => ['Growth strategy', 'Operational excellence', 'Digital transformation', 'Leadership coaching']]),
                    $this->cta('services_cta', 'Not sure where to start?', 'Tell us about your goals and we will suggest the right approach.', $this->button('Contact us', '/contact'), 'split'),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'About Summit', 'Founded by former operators and analysts, Summit works with founders, boards and public institutions across Africa and beyond. We measure success by the results our clients keep.', 'two-column'),
                    $this->posts('about_team', 'Leadership team', 'team-member', 'testimonial-portraits', 4, 4, ['preview_titles' => ['Managing Partner', 'Head of Strategy', 'Head of Operations', 'Principal']]),
                ]),
                $this->contactPage('Tell us about your organisation and what you want to achieve.', 'Our office', $this->button('See our services', '/services')),
            ],
        ]);
    }

    private function apex(): array
    {
        return $this->site([
            'name' => 'Apex Technologies',
            'description' => 'Cloud software that helps teams move faster with less effort.',
            'template' => 'corporate',
            'colors' => ['primary' => '#6366f1','secondary' => '#0f0d2e','background' => '#ffffff','surface' => '#f3f3ff','text' => '#14122e','muted' => '#5f5d7a'],
            'fonts' => ['Montserrat', 'Inter'],
            'radius' => 12,
            'navigation' => ['dark', ['text' => 'Request a demo', 'url' => '/contact']],
            'css' => '.pc-hero.pc-image-background{min-height:84vh}.pc-style-pricing-plans .pc-card:nth-child(2){transform:scale(1.04);box-shadow:0 30px 70px #6366f133}',
            'footer' => [['Product', 'Solutions · Pricing · Security'], ['Company', 'About · Careers · Press'], ['Support', 'Help centre · Status · Contact']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'The platform modern teams run on', 'Automate busywork, connect your tools and see every metric that matters in real time.', $this->button('Request a demo', '/contact'), 'image-background', $this->img('analytics'), 'An analytics dashboard on a laptop'),
                    $this->posts('home_features', 'Built for scale', 'feature', 'cards-image', 3, 3, ['style_label' => 'Platform', 'preview_titles' => ['Real-time analytics', 'Developer-friendly APIs', 'Workflow automation']]),
                    $this->posts('home_metrics', '', 'metric', 'metrics-band', 4, 4, ['preview_titles' => ['Teams onboarded', 'Uptime', 'Integrations', 'Countries']]),
                    $this->posts('home_stories', 'Customer stories', 'testimonial', 'slideshow-quote', 3, 4),
                    $this->cta('home_cta', 'See Apex in action', 'Get a personalised walkthrough with a product specialist.', $this->button('Request a demo', '/contact'), 'card'),
                ]),
                $this->page('solutions', 'Solutions', [
                    $this->hero('solutions_hero', 'Solutions for every team', 'From operations to engineering, Apex adapts to how your organisation works.', null, 'split', $this->img('code'), 'Code on a laptop screen'),
                    $this->posts('solutions_list', '', 'service', 'featured-split', 3, 6, ['preview_titles' => ['Operations', 'Engineering', 'Finance', 'Customer success']]),
                ]),
                $this->page('pricing', 'Pricing', [
                    $this->hero('pricing_hero', 'Simple, transparent pricing', 'Start free. Upgrade when your team is ready.'),
                    $this->posts('pricing_plans', '', 'pricing', 'pricing-plans', 3, 3, ['preview_titles' => ['Starter', 'Growth', 'Enterprise']]),
                    $this->text('pricing_faq', 'Questions about pricing?', 'Every plan includes unlimited projects, SSL and email support. Annual billing saves 20%. Need something custom? Our team will build a plan around you.', 'two-column'),
                ]),
                $this->page('company', 'Company', [
                    $this->text('company_story', 'Our mission', 'We started Apex to give every team the tools that used to belong only to the largest companies. Today we serve thousands of organisations worldwide.', 'feature', $this->img('team'), 'The Apex team at work'),
                    $this->posts('company_team', 'Leadership', 'team-member', 'cards-image', 4, 4),
                ]),
                $this->contactPage('Talk to sales, book a demo or get help from support.', 'Contact sales', $this->button('See pricing', '/pricing')),
            ],
        ]);
    }

    private function atelier(): array
    {
        return $this->site([
            'name' => 'Atelier Architects',
            'description' => 'Architecture and interiors shaped by light, material and place.',
            'template' => 'corporate',
            'colors' => ['primary' => '#44403c','secondary' => '#1c1917','background' => '#fafaf9','surface' => '#f0eeeb','text' => '#1c1917','muted' => '#78716c'],
            'fonts' => ['Georgia', 'Inter'],
            'radius' => 0,
            'navigation' => ['centered', null],
            'css' => '.pc-card{border-radius:0;box-shadow:none}.pc-card-cover,.pc-section-image{border-radius:0}.pc-button{text-transform:uppercase;letter-spacing:.12em;font-size:.8rem}',
            'footer' => [['Studio', 'Projects · Services · Studio'], ['Visit', '12 Marina Road, Lagos · By appointment']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Spaces with a sense of calm', 'An architecture and interiors studio designing homes, workplaces and public buildings.', $this->button('View projects', '/projects'), 'image-background', $this->img('architecture'), 'A modern building facade'),
                    $this->posts('home_projects', 'Selected projects', 'portfolio', 'gallery-mosaic', 3, 6, ['preview_titles' => ['Courtyard House', 'Harbour Offices', 'Garden Pavilion', 'Studio Loft', 'Library Wing', 'Hillside Retreat']]),
                    $this->text('home_philosophy', 'Design that lasts', 'We design from the inside out: how light moves through a room, how materials age and how people actually live and work. The result is architecture that feels quietly right.', 'two-column'),
                    $this->cta('home_cta', 'Start a project', 'Tell us about your site, your brief and your timeline.', $this->button('Arrange a visit', '/contact'), 'split'),
                ]),
                $this->page('projects', 'Projects', [
                    $this->hero('projects_hero', 'Projects', 'Residential, commercial and cultural work from the last decade.'),
                    $this->posts('projects_list', '', 'portfolio', 'cards-overlay', 2, 8, ['pagination' => true]),
                ]),
                $this->page('studio', 'Studio', [
                    $this->text('studio_story', 'The studio', 'A team of architects, interior designers and makers working from a converted warehouse by the water.', 'feature', $this->img('interior'), 'A calm interior with natural light'),
                    $this->posts('studio_services', 'Services', 'service', 'list-editorial', 1, 4, ['preview_photos' => ['architecture.jpg', 'interior.jpg', 'office.jpg'], 'preview_titles' => ['Architecture', 'Interior design', 'Workplace design']]),
                    $this->posts('studio_team', 'People', 'team-member', 'testimonial-portraits', 4, 4),
                ]),
                $this->contactPage('New commissions, collaborations and studio visits.', 'Visit the studio', $this->button('See projects', '/projects')),
            ],
        ]);
    }

    // ---------------------------------------------------------------- Personal

    private function designer(): array
    {
        return $this->site([
            'name' => 'Amara Studio',
            'description' => 'Brand and product designer helping ideas look as good as they are.',
            'template' => 'personal',
            'colors' => ['primary' => '#db2777','secondary' => '#1f1235','background' => '#ffffff','surface' => '#fdf2f8','text' => '#1f1235','muted' => '#6b6280'],
            'fonts' => ['Poppins', 'Inter'],
            'radius' => 999,
            'navigation' => ['pills', ['text' => 'Hire me', 'url' => '/contact']],
            'css' => '.pc-hero.pc-split .pc-section-image{border-radius:2rem}',
            'footer' => [['Work', 'Branding · Product · Illustration'], ['Elsewhere', 'Dribbble · Behance · LinkedIn']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'I design brands people remember', 'Hi, I am Amara, an independent designer creating identities, websites and products for ambitious teams.', $this->button('See my work', '/work'), 'split', $this->img('portrait-woman'), 'Portrait of the designer'),
                    $this->posts('home_work', 'Selected work', 'portfolio', 'cards-overlay', 2, 4, ['preview_photos' => ['interior.jpg', 'fashion.jpg', 'analytics.jpg', 'coffee.jpg'], 'preview_titles' => ['Home goods rebrand', 'Fashion lookbook', 'Fintech dashboard', 'Café identity']]),
                    $this->posts('home_services', 'What I do', 'service', 'cards-clean', 3, 3, ['preview_titles' => ['Brand identity', 'Web design', 'Product design']]),
                    $this->posts('home_kind_words', 'Kind words', 'testimonial', 'slideshow-quote', 3, 3),
                    $this->cta('home_cta', 'Have a project in mind?', 'I take on a few new clients each quarter. Let us talk.', $this->button('Start a conversation', '/contact'), 'card'),
                ]),
                $this->page('work', 'Work', [
                    $this->hero('work_hero', 'Work', 'Case studies in branding, web and product design.'),
                    $this->posts('work_list', '', 'portfolio', 'cards-image', 2, 8, ['pagination' => true, 'preview_photos' => ['interior.jpg', 'fashion.jpg', 'analytics.jpg', 'coffee.jpg']]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'About me', 'I have spent ten years designing for start-ups, agencies and global brands. I care about clear thinking, honest craft and work that makes a measurable difference.', 'feature', $this->img('workspace'), 'A tidy desk with a notebook'),
                    $this->text('about_process', 'How I work', 'Discover, define, design, deliver. Every project includes research, two rounds of concepts and a complete hand-off kit.', 'two-column'),
                ]),
                $this->contactPage('Tell me about your project, timeline and budget.', 'Get in touch', $this->button('See my work', '/work')),
            ],
        ]);
    }

    private function photographer(): array
    {
        return $this->site([
            'name' => 'Lens & Light',
            'description' => 'Landscape, travel and portrait photography.',
            'template' => 'personal',
            'colors' => ['primary' => '#f59e0b','secondary' => '#000000','background' => '#0b0b0c','surface' => '#151517','text' => '#f4f4f5','muted' => '#a1a1aa'],
            'fonts' => ['Montserrat', 'Inter'],
            'radius' => 0,
            'navigation' => ['minimal', null],
            'css' => '.pc-card{background:#151517;border-color:#ffffff14;box-shadow:none}.pc-card h3{color:#f4f4f5}.pc-cta p{color:#d4d4d8}.pc-hero.pc-image-background{min-height:92vh}.pc-nav-minimal.is-open nav{background:#151517}',
            'footer' => [['Portfolio', 'Landscapes · Travel · Portraits'], ['Prints', 'Limited editions available on request.']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Chasing light, one frame at a time', 'Landscape and travel photography from the world\'s quiet corners.', $this->button('View the gallery', '/gallery'), 'image-background', $this->img('landscape'), 'Green hills under soft light'),
                    $this->posts('home_gallery', 'Recent work', 'gallery-item', 'gallery-mosaic', 3, 6),
                    $this->posts('home_series', 'Series', 'portfolio', 'slideshow-cinematic', 3, 4, ['preview_photos' => ['mountains.jpg', 'travel.jpg', 'lifestyle.jpg', 'landscape.jpg'], 'preview_titles' => ['Above the clouds', 'Field notes', 'Golden hour', 'Green valleys']]),
                    $this->cta('home_cta', 'Commissions and prints', 'Available for editorial, brand and travel assignments worldwide.', $this->button('Get in touch', '/contact')),
                ]),
                $this->page('gallery', 'Gallery', [
                    $this->posts('gallery_all', 'Gallery', 'gallery-item', 'gallery-mosaic', 3, 12, ['pagination' => true]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'Behind the camera', 'I am a photographer drawn to wide spaces and patient light. My work has appeared in travel magazines, galleries and brand campaigns.', 'feature', $this->img('camera'), 'Cameras and printed photographs'),
                ]),
                $this->contactPage('Commissions, licensing and print enquiries.', 'Contact', $this->button('View the gallery', '/gallery')),
            ],
        ]);
    }

    private function developer(): array
    {
        return $this->site([
            'name' => 'Developer Profile',
            'description' => 'Full-stack engineer building fast, reliable web products.',
            'template' => 'personal',
            'colors' => ['primary' => '#059669','secondary' => '#0b1220','background' => '#ffffff','surface' => '#f0fdf8','text' => '#0b1220','muted' => '#566275'],
            'fonts' => ['Manrope', 'Inter'],
            'radius' => 8,
            'navigation' => ['classic', ['text' => 'Hire me', 'url' => '/contact']],
            'viewer' => ['blog-post'],
            'css' => '.site-logo{font-family:ui-monospace,Menlo,monospace}',
            'footer' => [['Find me', 'GitHub · LinkedIn · Email'], ['Availability', 'Open to freelance and full-time roles.']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'I build software people enjoy using', 'Full-stack engineer with eight years of experience in web platforms, APIs and developer tools.', $this->button('See projects', '/projects'), 'split', $this->img('portrait-man'), 'Portrait of the developer'),
                    $this->posts('home_projects', 'Featured projects', 'portfolio', 'cards-image', 3, 3, ['preview_photos' => ['code.jpg', 'analytics.jpg', 'laptop.jpg'], 'preview_titles' => ['Open-source CLI', 'Analytics platform', 'Mobile banking API']]),
                    $this->text('home_skills', 'What I work with', 'TypeScript, PHP, Go and Python. React and Preact on the front end; PostgreSQL, Redis and cloud infrastructure behind it. I care about tests, accessibility and clear documentation.', 'two-column'),
                    $this->posts('home_writing', 'Writing', 'blog-post', 'list-editorial', 1, 3, ['preview_photos' => ['code.jpg', 'workspace.jpg', 'laptop.jpg'], 'preview_titles' => ['Shipping faster with smaller pull requests', 'What I learned maintaining an open-source library', 'A practical guide to API versioning']]),
                    $this->cta('home_cta', 'Let us build something', 'Available for freelance projects and full-time roles.', $this->button('Get in touch', '/contact'), 'split'),
                ]),
                $this->page('projects', 'Projects', [
                    $this->hero('projects_hero', 'Projects', 'Products, libraries and experiments.'),
                    $this->posts('projects_list', '', 'portfolio', 'list-editorial', 1, 8, ['preview_photos' => ['code.jpg', 'analytics.jpg', 'laptop.jpg', 'workspace.jpg']]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_experience', 'Experience', 'Senior engineer at a payments company, lead developer at a digital agency and contributor to several open-source projects. I enjoy mentoring and working closely with designers.', 'two-column'),
                    $this->text('about_story', 'Beyond the code', 'When I am not programming I am usually reading, cycling or teaching the next cohort at a local coding school.', 'feature', $this->img('workspace'), 'A desk with a laptop and coffee'),
                ]),
                $this->page('blog', 'Blog', [
                    $this->posts('blog_list', 'Blog', 'blog-post', 'cards-image', 3, 9, ['pagination' => true, 'preview_photos' => ['code.jpg', 'laptop.jpg', 'workspace.jpg']]),
                ]),
                $this->contactPage('Projects, roles or just a question about my work.', 'Contact', $this->button('See projects', '/projects')),
            ],
        ]);
    }

    // ---------------------------------------------------------------- Landing

    private function launch(): array
    {
        return $this->site([
            'name' => 'Aura Sound',
            'description' => 'Wireless headphones with studio sound and all-day comfort.',
            'template' => 'landing',
            'colors' => ['primary' => '#f97316','secondary' => '#111111','background' => '#ffffff','surface' => '#fff7ed','text' => '#111111','muted' => '#6b6b6b'],
            'fonts' => ['Poppins', 'Inter'],
            'radius' => 999,
            'navigation' => ['split', ['text' => 'Pre-order', 'url' => '/pre-order']],
            'css' => '.pc-hero.pc-split .pc-section-image{background:#fde68a}',
            'footer' => [['Aura Sound', 'Free delivery · 30-day returns · 2-year warranty']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Sound that moves with you', 'Aura One headphones: adaptive noise cancelling, 40-hour battery and studio-tuned sound.', $this->button('Pre-order now', '/pre-order'), 'split', $this->img('headphones'), 'Headphones on a yellow background'),
                    $this->posts('home_features', 'Why Aura One', 'feature', 'cards-clean', 3, 3, ['preview_titles' => ['40-hour battery', 'Adaptive noise cancelling', 'All-day comfort']]),
                    $this->text('home_detail', 'Designed down to the last detail', 'Memory-foam cushions, a lightweight aluminium frame and controls you can use without looking. Pair once and switch between devices instantly.', 'feature', $this->img('watch'), 'A smart watch on a light background'),
                    $this->posts('home_reviews', 'Early reviews', 'testimonial', 'testimonial-quotes', 3, 3),
                    $this->cta('home_cta', 'Launch price ends soon', 'Pre-order today and save 20%. Ships next month.', $this->button('Reserve yours', '/pre-order'), 'banner'),
                ]),
                $this->page('pre-order', 'Pre-order', [
                    $this->hero('preorder_hero', 'Reserve your Aura One', 'Choose your colour and pre-order with free delivery.'),
                    $this->posts('preorder_options', 'Choose a bundle', 'pricing', 'pricing-plans', 3, 3, ['preview_titles' => ['Aura One', 'Aura One + case', 'Aura One duo']]),
                    $this->text('preorder_terms', 'Pre-order details', 'You will not be charged until your order ships. Cancel any time before dispatch for a full refund.', 'narrow'),
                ]),
                $this->contactPage('Questions about the launch, delivery or wholesale?', 'Support', $this->button('Pre-order now', '/pre-order')),
            ],
        ]);
    }

    private function saas(): array
    {
        return $this->site([
            'name' => 'Flowly',
            'description' => 'Analytics and reporting your whole team can understand.',
            'template' => 'landing',
            'colors' => ['primary' => '#7c3aed','secondary' => '#1e1b4b','background' => '#ffffff','surface' => '#f5f3ff','text' => '#1e1b4b','muted' => '#625f86'],
            'fonts' => ['Manrope', 'Inter'],
            'radius' => 10,
            'navigation' => ['split', ['text' => 'Start free trial', 'url' => '/pricing']],
            'css' => '.pc-hero{background:radial-gradient(circle at 80% 20%,#ddd6fe,transparent 45%),linear-gradient(180deg,#f5f3ff,#ffffff)}.pc-style-pricing-plans .pc-card:nth-child(2){border-top-color:#1e1b4b}',
            'footer' => [['Product', 'Features · Pricing · Integrations'], ['Company', 'About · Blog · Careers'], ['Legal', 'Privacy · Terms']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Know your numbers in minutes, not weeks', 'Flowly connects your data, builds the reports and tells your team what changed and why.', $this->button('Start your free trial', '/pricing'), 'split', $this->img('analytics'), 'An analytics dashboard'),
                    $this->posts('home_metrics', '', 'metric', 'metrics-band', 4, 4, ['preview_titles' => ['Hours saved each week', 'Data sources', 'Customer rating', 'Teams']]),
                    $this->posts('home_features', 'Everything you need to report with confidence', 'feature', 'cards-image', 3, 6, ['style_label' => 'Features', 'preview_titles' => ['One-click dashboards', 'Plain-language insights', 'Scheduled reports']]),
                    $this->text('home_how', 'Set up in an afternoon', 'Connect your tools, pick a template and invite your team. No SQL required, and your data never leaves your region.', 'feature', $this->img('laptop'), 'Typing on a laptop'),
                    $this->posts('home_testimonials', 'Loved by data-driven teams', 'testimonial', 'testimonial-portraits', 3, 3),
                    $this->cta('home_cta', 'Try Flowly free for 14 days', 'No credit card required. Cancel any time.', $this->button('Start free trial', '/pricing'), 'card'),
                ]),
                $this->page('pricing', 'Pricing', [
                    $this->hero('pricing_hero', 'Plans that grow with you', 'Every plan includes unlimited dashboards and a 14-day free trial.'),
                    $this->posts('pricing_plans', '', 'pricing', 'pricing-plans', 3, 3, ['preview_titles' => ['Starter', 'Team', 'Business']]),
                    $this->text('pricing_faq', 'Frequently asked questions', 'Can I change plans later? Yes, at any time. Do you offer discounts for non-profits? Yes, 50% off every plan. Is my data secure? Flowly is encrypted in transit and at rest.', 'two-column'),
                ]),
                $this->contactPage('Talk to our team about a demo, security review or custom plan.', 'Contact sales', $this->button('See pricing', '/pricing')),
            ],
        ]);
    }

    private function restaurant(): array
    {
        return $this->site([
            'name' => 'Table & Co',
            'description' => 'A neighbourhood kitchen serving seasonal plates and natural wine.',
            'template' => 'landing',
            'colors' => ['primary' => '#b45309','secondary' => '#1c1410','background' => '#fffbf5','surface' => '#f7ede0','text' => '#1c1410','muted' => '#6f5f52'],
            'fonts' => ['Georgia', 'Inter'],
            'radius' => 4,
            'navigation' => ['brand', ['text' => 'Book a table', 'url' => '/reservations']],
            'css' => '.pc-hero.pc-image-background{min-height:86vh}.pc-price{color:var(--pc-primary)}',
            'footer' => [['Opening hours', 'Tue–Sun · 12pm–11pm'], ['Find us', '24 Admiralty Way, Lekki · +234 800 000 0000']],
            'pages' => [
                $this->page('home', 'Home', [
                    $this->hero('home_hero', 'Seasonal plates, shared tables', 'A relaxed neighbourhood restaurant with a menu that changes with the market.', $this->button('Book a table', '/reservations'), 'image-background', $this->img('restaurant'), 'A warmly lit restaurant dining room'),
                    $this->posts('home_menu', 'From the menu', 'product', 'carousel-cards', 3, 6, ['style_label' => 'This week', 'preview_photos' => ['food.jpg', 'grocery.jpg', 'coffee.jpg', 'restaurant.jpg'], 'preview_titles' => ['Grilled market vegetables', 'Garden salad', 'House coffee', 'Chef\'s tasting menu']]),
                    $this->text('home_story', 'Cooking with the seasons', 'Our chefs shop the market every morning and write the menu around what they find. Expect bright flavours, generous portions and a short list of natural wines.', 'feature', $this->img('food'), 'A plated seasonal dish'),
                    $this->posts('home_reviews', 'Guests say', 'testimonial', 'testimonial-quotes', 3, 3),
                    $this->cta('home_cta', 'Celebrating something?', 'Private dining for up to 24 guests. Ask about set menus.', $this->button('Plan an event', '/reservations'), 'banner'),
                ]),
                $this->page('menu', 'Menu', [
                    $this->hero('menu_hero', 'Menu', 'Small plates to share, generous mains and simple desserts.'),
                    $this->posts('menu_items', '', 'product', 'product-minimal', 3, 12, ['preview_photos' => ['food.jpg', 'grocery.jpg', 'coffee.jpg', 'restaurant.jpg'], 'preview_titles' => ['Grilled market vegetables', 'Garden salad', 'House coffee', 'Chef\'s tasting menu']]),
                ]),
                $this->page('reservations', 'Reservations', [
                    $this->hero('reservations_hero', 'Reserve a table', 'Book up to four weeks ahead. For groups larger than eight, please call us.', $this->button('Call +234 800 000 0000', 'tel:+2348000000000'), 'split', $this->img('coffee'), 'Coffee served at the bar'),
                    $this->text('reservations_info', 'Good to know', 'We hold tables for 15 minutes. Walk-ins are welcome at the bar. Please tell us about allergies when you book.', 'two-column'),
                ]),
            ],
        ]);
    }

    // ---------------------------------------------------------------- Building blocks

    /**
     * Builds a complete theme definition.
     *
     * @param array<string,mixed> $o
     * @return array<string,mixed>
     */
    private function site(array $o): array
    {
        [$preset, $button] = $o['navigation'];
        $links = $o['links'] ?? array_map(fn(array $page) => [$page['title'], $page['path']], $o['pages']);
        $settings = [
            'footer' => ['text' => '© ' . $o['name'] . '. All rights reserved.', 'columns' => array_map(fn(array $column) => ['title' => $column[0], 'content' => $column[1]], $o['footer'])],
        ];
        if (!empty($o['ecommerce'])) {
            $settings = ['ecommerce' => ['enabled' => true, 'currency' => 'NGN']] + $settings;
        }
        if (!empty($o['viewer'])) {
            $settings['post_viewer'] = true;
            $settings['post_viewer_types'] = $o['viewer'];
        }
        $definition = [
            'theme' => ['name' => 'ready-made-' . $o['template'], 'version' => 1, 'engine_version' => '1.0.0', 'template' => $o['template']],
            'site' => ['name' => $o['name'], 'description' => $o['description'], 'language' => 'en', 'locale' => 'en-NG'],
            'settings' => $settings,
            'design' => [
                'colors' => $o['colors'],
                'typography' => ['heading' => $o['fonts'][0], 'body' => $o['fonts'][1]],
                'layout' => ['max_width' => 1180, 'section_spacing' => 88],
                'buttons' => ['radius' => min(40, (int) $o['radius']), 'padding_y' => 14, 'padding_x' => 24],
                'navigation' => NavigationStyle::preset($preset, $button),
                'custom_css' => $o['css'],
            ],
            'navigation' => array_map(fn(array $link) => ['label' => $link[0], 'path' => $link[1]], $links),
            'assets' => [],
            'content' => [],
            'pages' => $o['pages'],
        ];
        // Every demo picture a section uses becomes an asset record, so exports include it.
        preg_match_all('/asset:demo-([a-z-]+)/', (string) json_encode($definition['pages']), $matches);
        foreach (array_unique($matches[1]) as $name) {
            $definition['assets']['demo-' . $name] = DemoImages::record($name . '.jpg');
        }
        ksort($definition['assets']);

        return $definition;
    }

    private function img(string $name): string
    {
        if (!DemoImages::has($name . '.jpg')) {
            throw new \LogicException("Template uses a missing demo picture: {$name}");
        }

        return 'asset:demo-' . $name;
    }

    /** @return array{text:string,url:string} */
    private function button(string $text, string $url): array
    {
        return ['text' => $text, 'url' => $url];
    }

    /** @param list<array<string,mixed>> $sections */
    private function page(string $id, string $title, array $sections): array
    {
        return ['id' => $id, 'path' => $id === 'home' ? '/' : '/' . $id, 'title' => $title, 'description' => '', 'settings' => [], 'sections' => $sections];
    }

    /** @param array<string,mixed> $props */
    private function section(string $id, string $type, array $props, ?string $variant = null): array
    {
        return array_filter(['id' => $id, 'type' => $type, 'variant' => $variant, 'props' => $props, 'children' => []], fn($value) => $value !== null);
    }

    /** @param array{text:string,url:string}|null $button */
    private function hero(string $id, string $heading, string $description, ?array $button = null, string $variant = 'centered', ?string $image = null, string $alt = ''): array
    {
        $props = ['heading' => $heading, 'description' => $description];
        if ($button !== null) {
            $props['button'] = $button;
        }
        if ($image !== null) {
            $props['image'] = $image;
            $props['image_alt'] = $alt;
        }

        return $this->section($id, 'hero', $props, $variant);
    }

    private function text(string $id, string $heading, string $content, ?string $variant = null, ?string $image = null, string $alt = ''): array
    {
        $props = ['heading' => $heading, 'content' => $content];
        if ($image !== null) {
            $props['image'] = $image;
            $props['image_alt'] = $alt;
        }

        return $this->section($id, 'text', $props, $variant);
    }

    /** @param array{text:string,url:string} $button */
    private function cta(string $id, string $heading, string $text, array $button, ?string $variant = null): array
    {
        return $this->section($id, 'cta', ['heading' => $heading, 'text' => $text, 'button' => $button], $variant);
    }

    /** @param array<string,mixed> $extra */
    private function posts(string $id, string $heading, string $postType, string $style, int $columns, int $pageSize, array $extra = []): array
    {
        return $this->section($id, 'collection', ['heading' => $heading, 'post_type' => $postType, 'style' => $style, 'columns' => $columns, 'page_size' => $pageSize] + $extra);
    }

    /** @param array{text:string,url:string} $button */
    private function contactPage(string $intro, string $detailsHeading, array $button): array
    {
        return $this->page('contact', 'Contact', [
            $this->hero('contact_hero', 'Get in touch', $intro),
            $this->text('contact_details', $detailsHeading, 'Email hello@example.com or call +234 800 000 0000. We reply Monday to Saturday, 9am–6pm.'),
            $this->cta('contact_cta', 'Prefer to keep browsing?', 'There is plenty more to explore.', $button),
        ]);
    }
}
