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
            'categories' => [['fashion.jpg', 'headphones.jpg', 'interior.jpg'], ['Fashion', 'Electronics', 'Home & living']],
            'featured_style' => 'carousel-peek',
            'products' => [['watch.jpg', 'headphones.jpg', 'fashion.jpg', 'interior.jpg'], ['Everyday smart watch', 'Studio headphones', 'Linen shirt edit', 'Living room set']],
            'promos' => ['slideshow-split', [
                ['watch', 'New season tech', 'Smart watches, earbuds and chargers that make every day easier. Up to 25% off this week.', 'Shop tech deals', '/shop'],
                ['interior', 'Refresh your home', 'Soft furnishings, lighting and storage picked for modern living.', 'Shop home', '/shop'],
                ['fashion', 'The wardrobe edit', 'Easy layers and everyday basics in fresh new colours.', 'Shop clothing', '/shop'],
            ]],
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
            'categories' => [['fashion.jpg', 'interior.jpg', 'watch.jpg'], ['Clothing', 'Home objects', 'Accessories']],
            'featured_style' => 'slideshow-cinematic',
            'products' => [['fashion.jpg', 'interior.jpg', 'watch.jpg', 'lifestyle.jpg'], ['The linen edit', 'Home objects', 'Quiet luxury watch', 'Weekend essentials']],
            'promos' => ['slideshow-fade', [
                ['lifestyle', 'The weekend edit', 'Relaxed tailoring and soft knits for slow mornings and long lunches.', 'Explore the edit', '/shop'],
                ['interior', 'Objects for the home', 'Hand-finished ceramics, linen and lighting from independent makers.', 'Discover home', '/shop'],
                ['watch', 'Quiet luxury', 'Understated accessories designed to be worn for decades.', 'Shop accessories', '/shop'],
            ]],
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
            'categories' => [['headphones.jpg', 'watch.jpg', 'fashion.jpg'], ['Audio', 'Wearables', 'Streetwear']],
            'featured_style' => 'carousel-coverflow',
            'products' => [['headphones.jpg', 'watch.jpg', 'fashion.jpg', 'shop.jpg'], ['Noise-cancelling headphones', 'Fitness watch', 'Streetwear drop', 'Mystery bundle']],
            'promos' => ['slideshow-hero', [
                ['headphones', 'Drop 07 is live', 'Noise-cancelling headphones at launch pricing. When they are gone, they are gone.', 'Shop the drop', '/shop'],
                ['watch', 'Train smarter', 'Fitness watches with 10-day battery life. Save 30% this weekend only.', 'Grab the deal', '/shop'],
                ['fashion', 'Streetwear restock', 'The hoodies everyone asked for are back in every size.', 'Shop streetwear', '/shop'],
            ]],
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
            'categories' => [['grocery.jpg', 'food.jpg', 'coffee.jpg'], ['Fruit & vegetables', 'Ready meals', 'Coffee & tea']],
            'featured_style' => 'carousel-cards',
            'products' => [['grocery.jpg', 'food.jpg', 'coffee.jpg', 'restaurant.jpg'], ['Weekly vegetable box', 'Ready-to-cook meal kit', 'Single-origin coffee', 'Family dinner bundle']],
            'promos' => ['slideshow-split', [
                ['grocery', 'This week\'s harvest', 'Sweet tomatoes, crisp greens and the first mangoes of the season, straight from the farm.', 'Fill your basket', '/shop'],
                ['food', 'Dinner, sorted', 'Meal kits with everything measured out. Ready in 25 minutes.', 'Browse meal kits', '/shop'],
                ['coffee', 'Fresh roast Fridays', 'Single-origin beans roasted every Friday and delivered the same weekend.', 'Shop coffee', '/shop'],
            ]],
            'css' => '.pc-card{border-radius:1.25rem}.pc-section-icon{border-radius:999px}',
        ]);
    }

    /** @param array<string,mixed> $o */
    private function store(array $o): array
    {
        $description = $o['description'];
        $hero = $this->section('home_hero', 'hero', $o['hero'] + ['secondary_button' => $this->button('Today\'s deals', '#home_promos')], $o['hero_variant']);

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
            'links' => [['Home', '/'], ['Shop', '/shop'], ['About', '/about'], ['Contact', '/contact']],
            'footer' => [['Shop', 'Products · New arrivals · Cart'], ['Help', 'Contact · Delivery · Returns'], ['Secure checkout', 'Safe payments powered by PageCarton']],
            'pages' => [
                $this->page('home', 'Home', [
                    $hero,
                    $this->section('home_categories', 'category-list', ['heading' => 'Shop by category','columns' => 3,'page_size' => 6,'show_image' => true,'image_width' => 600,'image_height' => 400,'preview_photos' => $o['categories'][0],'preview_titles' => $o['categories'][1]]),
                    $this->cards('home_perks', '', 'feature', 'cards-clean', 4, [
                        ['Free delivery', 'On every order over ₦50,000, anywhere in Nigeria.'],
                        ['Secure checkout', 'Pay safely by card, transfer or on delivery.'],
                        ['Easy returns', 'Changed your mind? Return within 30 days.'],
                        ['Real support', 'Friendly help by chat, phone or email, seven days a week.'],
                    ]),
                    $this->posts('home_products', 'Featured products', 'product', $o['featured_style'], 3, 6, ['autoplay' => true, 'interval' => 4500, 'preview_photos' => $o['products'][0], 'preview_titles' => $o['products'][1]]),
                    $this->slides('home_promos', $o['promos'][0], $o['promos'][1]),
                    $this->section('home_story', 'text', $o['story'], $o['story_variant'] ?? null),
                    $this->metrics('home_metrics', [['25,000+', 'Orders delivered'], ['4.8/5', 'Average rating'], ['48h', 'Typical delivery'], ['30-day', 'Free returns']]),
                    $this->quotes('home_reviews', 'Loved by our customers', 'carousel-cards', [
                        ['Ordered on Monday, delivered on Tuesday, and the quality is even better than the photos.', 'Chioma A.', 'Verified buyer', 5, 'portrait-woman'],
                        ['Checkout was quick and I could track my parcel the whole way. Will definitely shop again.', 'Ibrahim S.', 'Verified buyer', 5, 'portrait-man'],
                        ['I needed to swap a size and the return was completely painless. Great service.', 'Funke O.', 'Verified buyer', 5],
                        ['Fair prices, honest descriptions and fast replies to my questions.', 'Emeka N.', 'Verified buyer', 4],
                    ]),
                    $this->cta('home_cta', 'Find your next favourite', 'Browse the full collection and discover something made for you.', $this->button('Explore all products', '/shop'), null, $this->button('Talk to us', '/contact')),
                ]),
                $this->page('shop', 'Shop', [
                    $this->hero('shop_hero', 'Shop the collection', 'Browse new arrivals, customer favourites and products chosen for quality.'),
                    $this->section('shop_search', 'search', ['placeholder' => 'Search products', 'button_text' => 'Search']),
                    $this->posts('shop_products', 'All products', 'product', 'product-shop', 4, 16, ['preview_photos' => $o['products'][0], 'preview_titles' => $o['products'][1]]),
                    $this->cta('shop_help', 'Need help choosing?', 'Our team can help you find the right product.', $this->button('Contact us', '/contact')),
                ]),
                $this->page('about', 'About', [
                    $this->hero('about_hero', 'A store built around better choices', $description),
                    $this->text('about_story', 'Our story', 'We created this shop to make good products easier to discover and easier to buy. We work to offer dependable quality, fair value and a straightforward experience.'),
                    $this->cards('about_values', 'What matters to us', 'feature', 'cards-clean', 4, [
                        ['Quality first', 'Every product is checked before it is listed.'],
                        ['Honest information', 'Clear photos, real sizes and no hidden costs.'],
                        ['Secure shopping', 'Encrypted checkout and trusted payment partners.'],
                        ['Helpful service', 'People who answer quickly and actually help.'],
                    ]),
                    $this->metrics('about_metrics', [['2019', 'Founded'], ['25,000+', 'Happy customers'], ['36', 'States we deliver to'], ['4.8/5', 'Average rating']]),
                ]),
                $this->page('cart', 'Cart', [
                    $this->section('cart_summary', 'cart', ['heading' => 'Your shopping cart','empty_text' => 'Your cart is currently empty.','checkout_text' => 'Proceed to checkout','continue_url' => '/shop']),
                    $this->text('cart_help', 'Secure shopping', 'Your order details are handled securely. Review your items before continuing to checkout.'),
                ]),
                $this->page('checkout', 'Checkout', [
                    $this->section('checkout_summary', 'cart', ['heading' => 'Checkout','empty_text' => 'Your cart is empty, so there is nothing to check out yet.','checkout_text' => 'Enter delivery details','continue_url' => '/shop','show_checkout' => true]),
                ]),
                $this->contactPage('Questions about a product, delivery or an order? Get in touch with our team.', 'Customer care', $this->button('Return to shop', '/shop'), [
                    ['How long does delivery take?', 'Orders in Lagos and Abuja arrive within 48 hours. Everywhere else usually takes 2–4 working days.'],
                    ['What payment methods can I use?', 'Debit and credit cards, bank transfer and, in selected cities, payment on delivery.'],
                    ['Can I return an item?', 'Yes. Return any unused item within 30 days for a full refund or exchange.'],
                    ['How do I track my order?', 'You will receive a tracking link by email and SMS as soon as your order ships.'],
                ]),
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
                    $this->hero('home_hero', 'Writing about the small things that matter', 'A weekly journal of essays, reading notes and reflections on a slower, more intentional life.', $this->button('Read the latest', '/articles'), 'centered', null, '', $this->button('Get the Sunday letter', '#home_subscribe')),
                    $this->posts('home_latest', 'Latest stories', 'blog-post', 'list-editorial', 1, 4, ['preview_photos' => ['workspace.jpg', 'coffee.jpg', 'laptop.jpg', 'interior.jpg'], 'preview_titles' => $stories]),
                    $this->text('home_about', 'Hello, and welcome', 'I write about attention, craft and the everyday rituals that make a good life. New essays arrive every Sunday morning.', 'narrow'),
                    $this->metrics('home_numbers', [['12,400', 'Newsletter readers'], ['260+', 'Essays published'], ['6', 'Years of Sundays']]),
                    $this->quotes('home_readers', 'From readers', 'slideshow-quote', [
                        ['The one email I open with a cup of tea and actually read to the end.', 'Ngozi E.', 'Reader since 2021', 5, 'portrait-woman'],
                        ['Thoughtful, unhurried writing that has genuinely changed how I spend my mornings.', 'Daniel K.', 'Subscriber', 5, 'portrait-man'],
                        ['Every essay leaves me with one small idea I keep thinking about all week.', 'Adaeze M.', 'Subscriber', 5],
                    ], 1),
                    $this->cta('home_subscribe', 'Get the Sunday letter', 'One essay a week, straight to your inbox. No noise, unsubscribe any time.', $this->button('Subscribe', '/contact'), 'card'),
                ]),
                $this->page('articles', 'Articles', [
                    $this->hero('articles_hero', 'All articles', 'Every essay and note, newest first.'),
                    $this->posts('articles_list', '', 'blog-post', 'cards-image', 3, 9, ['pagination' => true, 'preview_photos' => ['coffee.jpg', 'workspace.jpg', 'laptop.jpg', 'landscape.jpg'], 'preview_titles' => $stories]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_intro', 'About the journal', 'Quiet Journal began as a notebook habit and grew into a weekly letter read by thousands. It is written slowly, edited carefully and never sponsored.', 'feature', $this->img('portrait-woman'), 'Portrait of the writer'),
                    $this->cards('about_topics', 'What I write about', 'feature', 'cards-clean', 2, [
                        ['Work and creativity', 'How to do deep, careful work in a distracted world.'],
                        ['Books worth rereading', 'Notes on the books that keep giving.'],
                        ['Home and routines', 'Food, rest and the small rituals that hold a week together.'],
                        ['Paying attention', 'The tools, places and people that help us notice more.'],
                    ]),
                ]),
                $this->contactPage('Say hello, suggest a topic or ask about reprints.', 'Write to me', $this->button('Read the journal', '/articles'), [
                    ['How often do you publish?', 'A new essay every Sunday, plus shorter notes once or twice a month.'],
                    ['Can I republish an essay?', 'Yes, with credit and a link back. Write to me first for print or paid publications.'],
                    ['Do you accept sponsorships?', 'No. The journal is reader-supported and always will be.'],
                ]),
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
                    $this->slides('home_destinations', 'slideshow-cinematic', [
                        ['mountains', 'Above the clouds', 'A five-day hike to the best sunrise of our lives, with every stop, cost and tip.', 'Read the route', '/destinations'],
                        ['landscape', 'The quiet valley', 'Green hills, farm stays and almost no tourists. Here is how to get there.', 'Plan the trip', '/destinations'],
                        ['travel', 'Ten days on the coast road', 'Beaches, seafood shacks and the small towns between them.', 'See the itinerary', '/destinations'],
                    ], 'Featured journeys'),
                    $this->posts('home_featured', 'Latest adventures', 'blog-post', 'featured-split', 3, 4, ['style_label' => 'From the blog', 'preview_photos' => ['travel.jpg', 'landscape.jpg', 'mountains.jpg', 'camera.jpg'], 'preview_titles' => ['Ten days on the coast road', 'A green valley you have never heard of', 'Sunrise above the clouds', 'What is in my camera bag']]),
                    $this->posts('home_gallery', 'From the road', 'gallery-item', 'gallery-mosaic', 3, 6, ['preview_photos' => ['landscape.jpg', 'mountains.jpg', 'travel.jpg', 'lifestyle.jpg', 'camera.jpg', 'coffee.jpg'], 'preview_titles' => ['Highlands', 'Above the clouds', 'Planning the route', 'Golden hour', 'Field notes', 'Morning coffee']]),
                    $this->quotes('home_readers', 'Readers on the road', 'carousel-centered', [
                        ['We followed the coast road guide to the letter. Every stop was a highlight.', 'Kemi & Dayo', 'Honeymooners', 5, 'portrait-woman'],
                        ['Honest budgets and real tips, not just pretty pictures. My go-to travel site.', 'Ahmed B.', 'Solo traveller', 5, 'portrait-man'],
                        ['The valley guide led us to the most peaceful week of our lives.', 'The Okoro family', 'Family trip', 5],
                    ]),
                    $this->metrics('home_stats', [['42', 'Countries explored'], ['180+', 'Free guides'], ['95k', 'Monthly readers'], ['1', 'Very tired camera']]),
                    $this->cta('home_cta', 'Plan a trip with our free guides', 'Routes, budgets and the places locals love, in one place.', $this->button('Browse destinations', '/destinations'), 'banner', $this->button('Ask us anything', '/contact')),
                ]),
                $this->page('destinations', 'Destinations', [
                    $this->hero('destinations_hero', 'Destinations', 'Practical guides for every kind of traveller.', null, 'image-background', $this->img('travel'), 'A map with a camera and notebook'),
                    $this->posts('destinations_list', 'Guides', 'blog-post', 'cards-image', 3, 9, ['pagination' => true, 'preview_photos' => ['landscape.jpg', 'mountains.jpg', 'travel.jpg', 'lifestyle.jpg']]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'Hi, we are the Wanderlust team', 'Two travellers, one camera and a habit of taking the long way round. We write the guides we wished we had: honest, practical and built around slow travel.', 'feature', $this->img('camera'), 'Cameras and printed photographs'),
                ]),
                $this->contactPage('Collaborations, questions about a guide or a destination we should visit?', 'Get in touch', $this->button('Read the guides', '/destinations'), [
                    ['Do you work with tourism boards and brands?', 'Yes, when the trip fits our readers. We always disclose partnerships.'],
                    ['Can you plan my trip for me?', 'We do not offer bookings, but every guide includes routes, budgets and where to stay.'],
                    ['Can I use your photos?', 'Get in touch for licensing. Most images are available for editorial use.'],
                ]),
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
                    $this->hero('home_hero', 'Simple food, cooked with care', 'Seasonal recipes you can make on a weeknight, plus the techniques that make them work.', $this->button('Browse recipes', '/recipes'), 'split', $this->img('food'), 'A colourful plated dish', $this->button('About me', '/about')),
                    $this->metrics('home_stats', [['350+', 'Tested recipes'], ['30 min', 'Average weeknight dinner'], ['4.9★', 'Reader rating']]),
                    $this->posts('home_recipes', 'Latest recipes', 'blog-post', 'cards-image', 3, 6, ['preview_photos' => ['food.jpg', 'coffee.jpg', 'grocery.jpg', 'restaurant.jpg'], 'preview_titles' => $recipes]),
                    $this->text('home_tip', 'Cook from the market', 'Start with what looks best that week, keep a few pantry staples and let simple techniques do the rest. Every recipe here is tested at least three times.', 'feature', $this->img('grocery'), 'Fresh vegetables at a market'),
                    $this->posts('home_reviews', 'Places we love', 'blog-post', 'carousel-cards', 3, 6, ['preview_photos' => ['restaurant.jpg', 'coffee.jpg', 'food.jpg'], 'preview_titles' => ['A neighbourhood bistro', 'The best coffee in town', 'Small plates, big flavour']]),
                    $this->quotes('home_cooks', 'Cooked by readers', 'testimonial-quotes', [
                        ['The market soup is now on repeat in our house. The kids ask for it every week.', 'Bisi A.', 'Home cook, Ibadan', 5],
                        ['Clear steps, honest timings and it actually tastes like the photo.', 'Kunle F.', 'Weeknight cook', 5],
                        ['I finally made a flat white I am proud of. Thank you for the milk tips!', 'Sarah J.', 'Coffee lover', 5],
                    ]),
                    $this->cta('home_newsletter', 'A new recipe every Friday', 'Join 20,000 home cooks and get the weekend recipe in your inbox.', $this->button('Subscribe free', '/contact'), 'card'),
                ]),
                $this->page('recipes', 'Recipes', [
                    $this->hero('recipes_hero', 'Recipes', 'Weeknight dinners, weekend projects and everything in between.'),
                    $this->posts('recipes_list', '', 'blog-post', 'cards-image', 3, 12, ['pagination' => true, 'preview_photos' => ['food.jpg', 'grocery.jpg', 'coffee.jpg', 'restaurant.jpg'], 'preview_titles' => $recipes]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'From my kitchen to yours', 'I am a home cook who believes good food should be simple, seasonal and shared. Kitchen Notes is where I keep the recipes my friends keep asking for.', 'feature', $this->img('coffee'), 'Two coffees on a table'),
                ]),
                $this->contactPage('Recipe questions, collaborations or a restaurant we should try?', 'Say hello', $this->button('Find a recipe', '/recipes'), [
                    ['Are the recipes tested?', 'Every recipe is cooked at least three times in a normal home kitchen before it is published.'],
                    ['Can I swap ingredients?', 'Most recipes list easy swaps. If one does not, send me a message and I will help.'],
                    ['Do you review restaurants for free?', 'Yes. Reviews are never paid for and I always pay for my meal.'],
                ]),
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
                    $this->hero('home_hero', 'Clear strategy. Confident execution.', 'We help leadership teams make better decisions, simplify operations and deliver change that lasts.', $this->button('Talk to an advisor', '/contact'), 'split', $this->img('meeting'), 'A team meeting in a bright office', $this->button('Our services', '/services')),
                    $this->metrics('home_metrics', [['140+', 'Clients served'], ['320', 'Projects delivered'], ['3.4x', 'Average ROI'], ['15', 'Years in business']]),
                    $this->cards('home_services', 'How we help', 'service', 'cards-clean', 3, [
                        ['Growth strategy', 'Find the markets, products and pricing that will move your business forward.', null, 'Learn more', '/services'],
                        ['Operational excellence', 'Simplify processes, cut waste and give your teams time back.', null, 'Learn more', '/services'],
                        ['Digital transformation', 'Choose the right systems and roll them out without the chaos.', null, 'Learn more', '/services'],
                    ], ['style_label' => 'Services']),
                    $this->text('home_approach', 'An approach built on evidence', 'Every engagement starts with listening and data. We work side by side with your team, share what we learn and leave you with the skills to keep improving.', 'feature', $this->img('presentation'), 'Consultants working together'),
                    $this->quotes('home_testimonials', 'What clients say', 'carousel-cards', [
                        ['Summit gave our board a plan we could actually execute. Revenue is up 38% in eighteen months.', 'Kemi Adebayo', 'CEO, Harbour Foods', 5, 'portrait-woman'],
                        ['Practical, honest and fast. They worked alongside our team instead of handing us a slide deck.', 'Chinedu Eze', 'COO, Brightpath Logistics', 5, 'portrait-man'],
                        ['The operations review paid for itself within a quarter.', 'Halima Yusuf', 'Finance Director, Crestline', 5],
                        ['Clear thinking and calm delivery during a difficult transformation.', 'Michael Ojo', 'Founder, Tallyfy Africa', 5],
                    ]),
                    $this->cta('home_cta', 'Ready to plan your next move?', 'Book a free 30-minute consultation with a senior advisor.', $this->button('Book a consultation', '/contact'), 'banner', $this->button('See our work', '/services')),
                ]),
                $this->page('services', 'Services', [
                    $this->hero('services_hero', 'Services', 'Practical support from strategy through to delivery.'),
                    $this->cards('services_list', '', 'service', 'list-editorial', 1, [
                        ['Growth strategy', 'Market sizing, competitive positioning, pricing and a 12-month growth roadmap your team can own.', 'analytics', 'Discuss growth', '/contact'],
                        ['Operational excellence', 'Process mapping, cost reviews and the routines that keep a growing organisation running smoothly.', 'office', 'Discuss operations', '/contact'],
                        ['Digital transformation', 'Systems selection, vendor management and change programmes that people actually adopt.', 'code', 'Discuss technology', '/contact'],
                        ['Leadership coaching', 'One-to-one and team coaching for founders and senior leaders through periods of change.', 'presentation', 'Discuss coaching', '/contact'],
                    ]),
                    $this->faq('services_faq', 'Questions clients ask', 'How we work, what it costs and what to expect.', [
                        ['How long is a typical engagement?', 'Most projects run for 6–12 weeks. Coaching and advisory retainers are monthly.'],
                        ['How do you price your work?', 'Fixed fees agreed before we start, based on scope rather than hours.'],
                        ['Do you work outside Nigeria?', 'Yes. We work across Africa, the UK and Europe, in person and remotely.'],
                        ['What happens after the project?', 'You keep every model, template and playbook, and we check in at 30 and 90 days.'],
                    ]),
                    $this->cta('services_cta', 'Not sure where to start?', 'Tell us about your goals and we will suggest the right approach.', $this->button('Contact us', '/contact'), 'split'),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'About Summit', 'Founded by former operators and analysts, Summit works with founders, boards and public institutions across Africa and beyond. We measure success by the results our clients keep.', 'two-column'),
                    $this->metrics('about_metrics', [['2010', 'Founded'], ['45', 'Consultants'], ['12', 'Countries'], ['92%', 'Clients who return']]),
                    $this->cards('about_team', 'Leadership team', 'team-member', 'testimonial-portraits', 4, [
                        ['Adaora Nwosu', 'Twenty years advising boards on growth and turnaround.', 'portrait-woman', null, null, 'Managing Partner'],
                        ['Femi Adeyemi', 'Former COO who now helps teams run leaner, calmer operations.', 'portrait-man', null, null, 'Head of Operations'],
                        ['Zainab Bello', 'Leads market research, pricing and new-market strategy.', 'portrait-woman', null, null, 'Head of Strategy'],
                        ['Tobi Lawal', 'Turns strategy into roadmaps, systems and shipped software.', 'portrait-man', null, null, 'Digital Principal'],
                    ]),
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
                    $this->hero('home_hero', 'The platform modern teams run on', 'Automate busywork, connect your tools and see every metric that matters in real time.', $this->button('Request a demo', '/contact'), 'image-background', $this->img('analytics'), 'An analytics dashboard on a laptop', $this->button('See pricing', '/pricing')),
                    $this->cards('home_features', 'Built for scale', 'feature', 'cards-image', 3, [
                        ['Real-time analytics', 'Live dashboards for every team, refreshed every few seconds.', 'analytics', 'Explore analytics', '/solutions'],
                        ['Developer-friendly APIs', 'Well-documented REST and webhook APIs with SDKs for every major language.', 'code', 'Read the docs', '/solutions'],
                        ['Workflow automation', 'Replace repetitive tasks with rules that run themselves.', 'laptop', 'See automations', '/solutions'],
                    ], ['style_label' => 'Platform']),
                    $this->metrics('home_metrics', [['8,500+', 'Teams onboarded'], ['99.99%', 'Uptime'], ['250+', 'Integrations'], ['60', 'Countries']]),
                    $this->quotes('home_stories', 'Customer stories', 'slideshow-quote', [
                        ['Apex replaced four tools and a weekly spreadsheet ritual. Our ops team got a day a week back.', 'Ifeoma Chukwu', 'VP Operations, Lumen Finance', 5, 'portrait-woman'],
                        ['The API is a joy to work with. We shipped our integration in two days.', 'Samuel Okoro', 'CTO, RouteHub', 5, 'portrait-man'],
                        ['Finally, one place where leadership and engineers look at the same numbers.', 'Aisha Mohammed', 'Head of Data, Greenleaf', 5],
                    ], 1),
                    $this->cta('home_cta', 'See Apex in action', 'Get a personalised walkthrough with a product specialist.', $this->button('Request a demo', '/contact'), 'card', $this->button('Start free', '/pricing')),
                ]),
                $this->page('solutions', 'Solutions', [
                    $this->hero('solutions_hero', 'Solutions for every team', 'From operations to engineering, Apex adapts to how your organisation works.', null, 'split', $this->img('code'), 'Code on a laptop screen'),
                    $this->cards('solutions_list', '', 'service', 'featured-split', 3, [
                        ['Operations', 'Automate approvals, hand-offs and reporting so work flows without chasing.', 'office', 'Talk to sales', '/contact'],
                        ['Engineering', 'Deploy metrics, incident tracking and APIs for every service.', 'code', 'Read the docs', '/contact'],
                        ['Finance', 'Real-time spend, forecasts and month-end reports in one click.', 'analytics', 'See a demo', '/contact'],
                        ['Customer success', 'Health scores and renewal alerts before customers churn.', 'meeting', 'See a demo', '/contact'],
                    ]),
                ]),
                $this->page('pricing', 'Pricing', [
                    $this->hero('pricing_hero', 'Simple, transparent pricing', 'Start free. Upgrade when your team is ready.'),
                    $this->plans('pricing_plans', '', [
                        ['Starter', 'Free', 'For small teams trying Apex.', ['Up to 5 users', '3 dashboards', 'Community support'], 'Start free', '/contact'],
                        ['Growth', '₦85,000/mo', 'For growing teams that need automation.', ['Up to 50 users', 'Unlimited dashboards', 'Workflow automation', 'Priority support'], 'Start 14-day trial', '/contact', true],
                        ['Enterprise', 'Custom', 'For organisations with advanced needs.', ['Unlimited users', 'SSO and audit logs', 'Dedicated success manager', '99.99% SLA'], 'Talk to sales', '/contact'],
                    ]),
                    $this->faq('pricing_faq', 'Questions about pricing?', 'Everything you need to know before you choose a plan.', [
                        ['Is there a free trial?', 'Yes. Every paid plan starts with a 14-day free trial. No card required.'],
                        ['Can I change plans later?', 'Upgrade or downgrade at any time; we adjust the bill to the day.'],
                        ['Do you offer annual billing?', 'Yes. Paying yearly saves 20% on every plan.'],
                        ['Is my data secure?', 'Data is encrypted in transit and at rest, and we are SOC 2 Type II audited.'],
                    ]),
                ]),
                $this->page('company', 'Company', [
                    $this->text('company_story', 'Our mission', 'We started Apex to give every team the tools that used to belong only to the largest companies. Today we serve thousands of organisations worldwide.', 'feature', $this->img('team'), 'The Apex team at work'),
                    $this->metrics('company_metrics', [['2016', 'Founded'], ['220', 'Employees'], ['4', 'Offices'], ['60', 'Countries served']]),
                    $this->cards('company_team', 'Leadership', 'team-member', 'cards-image', 4, [
                        ['Ngozi Okeke', 'Co-founder who previously led product at two scale-ups.', 'portrait-woman', null, null, 'CEO'],
                        ['Ade Balogun', 'Built the first version of Apex in a spare bedroom.', 'portrait-man', null, null, 'CTO'],
                        ['Rukky Ali', 'Grew customer success from five to five hundred accounts.', 'portrait-woman', null, null, 'Chief Customer Officer'],
                        ['Paul Etim', 'Runs finance, legal and people.', 'portrait-man', null, null, 'COO'],
                    ]),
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
                    $this->hero('home_hero', 'Spaces with a sense of calm', 'An architecture and interiors studio designing homes, workplaces and public buildings.', $this->button('View projects', '/projects'), 'image-background', $this->img('architecture'), 'A modern building facade', $this->button('Meet the studio', '/studio')),
                    $this->posts('home_projects', 'Selected projects', 'portfolio', 'gallery-mosaic', 3, 6, ['preview_titles' => ['Courtyard House', 'Harbour Offices', 'Garden Pavilion', 'Studio Loft', 'Library Wing', 'Hillside Retreat']]),
                    $this->text('home_philosophy', 'Design that lasts', 'We design from the inside out: how light moves through a room, how materials age and how people actually live and work. The result is architecture that feels quietly right.', 'two-column'),
                    $this->metrics('home_metrics', [['85', 'Completed buildings'], ['14', 'Design awards'], ['18', 'Years of practice']]),
                    $this->quotes('home_clients', 'Clients', 'carousel-minimal', [
                        ['They listened for months before drawing a line, and it shows in every room of our home.', 'The Adeyemi family', 'Courtyard House', 5],
                        ['Our staff say the new office is the best place they have ever worked.', 'Lola Martins', 'Director, Harbour Offices', 5],
                        ['Calm, precise and generous with ideas. The pavilion has become the heart of the garden.', 'Kola Benson', 'Garden Pavilion', 5],
                    ]),
                    $this->cta('home_cta', 'Start a project', 'Tell us about your site, your brief and your timeline.', $this->button('Arrange a visit', '/contact'), 'split'),
                ]),
                $this->page('projects', 'Projects', [
                    $this->hero('projects_hero', 'Projects', 'Residential, commercial and cultural work from the last decade.'),
                    $this->posts('projects_list', '', 'portfolio', 'cards-overlay', 2, 8, ['pagination' => true]),
                ]),
                $this->page('studio', 'Studio', [
                    $this->text('studio_story', 'The studio', 'A team of architects, interior designers and makers working from a converted warehouse by the water.', 'feature', $this->img('interior'), 'A calm interior with natural light'),
                    $this->cards('studio_services', 'Services', 'service', 'list-editorial', 1, [
                        ['Architecture', 'New homes, extensions and public buildings, from feasibility study to handover.', 'architecture', 'Start a project', '/contact'],
                        ['Interior design', 'Layouts, joinery, lighting and furniture that make a space feel complete.', 'interior', 'Start a project', '/contact'],
                        ['Workplace design', 'Offices people want to come back to, planned around how teams really work.', 'office', 'Start a project', '/contact'],
                    ]),
                    $this->cards('studio_team', 'People', 'team-member', 'testimonial-portraits', 4, [
                        ['Ife Coker', 'Founding director and lead architect.', 'portrait-woman', null, null, 'Director'],
                        ['Daniel Ross', 'Leads residential and cultural projects.', 'portrait-man', null, null, 'Associate'],
                        ['Amina Sule', 'Heads the interiors team.', 'portrait-woman', null, null, 'Interior lead'],
                        ['Joe Akin', 'Runs the model and materials workshop.', 'portrait-man', null, null, 'Workshop lead'],
                    ]),
                ]),
                $this->contactPage('New commissions, collaborations and studio visits.', 'Visit the studio', $this->button('See projects', '/projects'), [
                    ['What size of project do you take on?', 'From single rooms to buildings of 10,000 m². Every project gets a director\'s attention.'],
                    ['How do fees work?', 'We agree a fixed fee for each stage, so you always know what comes next.'],
                    ['Can we visit the studio?', 'Yes, by appointment. We love showing models and material samples.'],
                ]),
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
                    $this->hero('home_hero', 'I design brands people remember', 'Hi, I am Amara, an independent designer creating identities, websites and products for ambitious teams.', $this->button('See my work', '/work'), 'split', $this->img('portrait-woman'), 'Portrait of the designer', $this->button('Ways to work together', '#home_packages')),
                    $this->metrics('home_numbers', [['60+', 'Brands launched'], ['10', 'Years designing'], ['9', 'Design awards'], ['100%', 'Remote-friendly']]),
                    $this->posts('home_work', 'Selected work', 'portfolio', 'cards-overlay', 2, 4, ['preview_photos' => ['interior.jpg', 'fashion.jpg', 'analytics.jpg', 'coffee.jpg'], 'preview_titles' => ['Home goods rebrand', 'Fashion lookbook', 'Fintech dashboard', 'Café identity']]),
                    $this->cards('home_services', 'What I do', 'service', 'cards-clean', 3, [
                        ['Brand identity', 'Logos, type, colour and the guidelines that keep them consistent.', null, 'See branding work', '/work'],
                        ['Web design', 'Fast, accessible websites that explain what you do in seconds.', null, 'See web work', '/work'],
                        ['Product design', 'Interfaces for apps and dashboards, tested with real users.', null, 'See product work', '/work'],
                    ]),
                    $this->plans('home_packages', 'Ways to work together', [
                        ['Brand sprint', '₦650,000', 'A focused two-week identity sprint.', ['Logo and wordmark', 'Colour and type system', 'Mini brand guide'], 'Book a sprint', '/contact'],
                        ['Brand + website', '₦1.8m', 'Everything you need to launch.', ['Full identity', 'Five-page website', 'Launch assets', 'Two rounds of revisions'], 'Start a project', '/contact', true],
                        ['Design partner', '₦450,000/mo', 'Ongoing design support.', ['Two days a week', 'Product and marketing design', 'Cancel any time'], 'Ask about availability', '/contact'],
                    ]),
                    $this->quotes('home_kind_words', 'Kind words', 'slideshow-quote', [
                        ['Amara understood our brand better than we did and gave us an identity we are proud to show.', 'Tomi Ade', 'Founder, Kora Kitchen', 5, 'portrait-man'],
                        ['Our new website doubled enquiries in the first month. A brilliant collaborator.', 'Lara Udo', 'Marketing lead, Loop Studio', 5, 'portrait-woman'],
                        ['Fast, thoughtful and great at explaining design decisions to our whole team.', 'Ben Okafor', 'CEO, Fieldwork', 5],
                    ], 1),
                    $this->cta('home_cta', 'Have a project in mind?', 'I take on a few new clients each quarter. Let us talk.', $this->button('Start a conversation', '/contact'), 'card', $this->button('See my work', '/work')),
                ]),
                $this->page('work', 'Work', [
                    $this->hero('work_hero', 'Work', 'Case studies in branding, web and product design.'),
                    $this->posts('work_list', '', 'portfolio', 'cards-image', 2, 8, ['pagination' => true, 'preview_photos' => ['interior.jpg', 'fashion.jpg', 'analytics.jpg', 'coffee.jpg']]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'About me', 'I have spent ten years designing for start-ups, agencies and global brands. I care about clear thinking, honest craft and work that makes a measurable difference.', 'feature', $this->img('workspace'), 'A tidy desk with a notebook'),
                    $this->cards('about_process', 'How I work', 'feature', 'cards-clean', 4, [
                        ['1. Discover', 'Interviews, research and a clear brief.'],
                        ['2. Define', 'Strategy, positioning and the creative direction.'],
                        ['3. Design', 'Two rounds of concepts, refined together.'],
                        ['4. Deliver', 'A complete hand-off kit and launch support.'],
                    ]),
                ]),
                $this->contactPage('Tell me about your project, timeline and budget.', 'Get in touch', $this->button('See my work', '/work'), [
                    ['How soon can you start?', 'I usually book four to six weeks ahead. Ask me about smaller, urgent jobs.'],
                    ['Do you work with start-ups?', 'Yes. Around half my clients are early-stage teams.'],
                    ['What do I receive at the end?', 'All source files, exports in every format you need and a short guide to using them.'],
                ]),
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
                    $this->hero('home_hero', 'Chasing light, one frame at a time', 'Landscape and travel photography from the world\'s quiet corners.', $this->button('View the gallery', '/gallery'), 'image-background', $this->img('landscape'), 'Green hills under soft light', $this->button('Book a shoot', '/contact')),
                    $this->posts('home_gallery', 'Recent work', 'gallery-item', 'gallery-mosaic', 3, 6),
                    $this->slides('home_series', 'slideshow-cinematic', [
                        ['mountains', 'Above the clouds', 'Twelve sunrises on three continents, printed as a limited edition of 50.', 'View the series', '/gallery'],
                        ['travel', 'Field notes', 'Maps, journals and the small moments between destinations.', 'View the series', '/gallery'],
                        ['lifestyle', 'Golden hour', 'Portraits made in the last light of the day.', 'View the series', '/gallery'],
                    ], 'Series'),
                    $this->metrics('home_numbers', [['30', 'Countries photographed'], ['18', 'Exhibitions'], ['250+', 'Prints in private collections']]),
                    $this->cards('home_services', 'Commissions', 'service', 'cards-clean', 3, [
                        ['Editorial', 'Travel and feature stories for magazines and publishers.', null, 'Enquire', '/contact'],
                        ['Brand campaigns', 'Location shoots for tourism, hospitality and outdoor brands.', null, 'Enquire', '/contact'],
                        ['Fine-art prints', 'Museum-quality prints, signed and numbered.', null, 'Order a print', '/contact'],
                    ]),
                    $this->quotes('home_clients', 'Clients say', 'carousel-minimal', [
                        ['The images from our campaign are still the most-shared posts we have ever published.', 'Nneka O.', 'Brand manager, Coastline Hotels', 5],
                        ['A rare eye for quiet, honest light. Every frame told the story.', 'James P.', 'Editor, Wayfarer Magazine', 5],
                        ['The print hangs in our living room and stops every guest in their tracks.', 'Yemi & Tola', 'Print collectors', 5],
                    ]),
                    $this->cta('home_cta', 'Commissions and prints', 'Available for editorial, brand and travel assignments worldwide.', $this->button('Get in touch', '/contact'), null, $this->button('View the gallery', '/gallery')),
                ]),
                $this->page('gallery', 'Gallery', [
                    $this->posts('gallery_all', 'Gallery', 'gallery-item', 'gallery-mosaic', 3, 12, ['pagination' => true]),
                ]),
                $this->page('about', 'About', [
                    $this->text('about_story', 'Behind the camera', 'I am a photographer drawn to wide spaces and patient light. My work has appeared in travel magazines, galleries and brand campaigns.', 'feature', $this->img('camera'), 'Cameras and printed photographs'),
                ]),
                $this->contactPage('Commissions, licensing and print enquiries.', 'Contact', $this->button('View the gallery', '/gallery'), [
                    ['Do you travel for shoots?', 'Yes, worldwide. Travel costs are quoted separately and agreed up front.'],
                    ['Can I license an existing photo?', 'Most images are available for editorial and commercial licensing.'],
                    ['How are prints made?', 'On archival cotton rag paper, signed and numbered, and shipped flat in a protective case.'],
                ]),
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
                    $this->hero('home_hero', 'I build software people enjoy using', 'Full-stack engineer with eight years of experience in web platforms, APIs and developer tools.', $this->button('See projects', '/projects'), 'split', $this->img('portrait-man'), 'Portrait of the developer', $this->button('About me', '/about')),
                    $this->metrics('home_numbers', [['8', 'Years shipping'], ['40+', 'Projects delivered'], ['12k', 'GitHub stars'], ['99.9%', 'Uptime on my services']]),
                    $this->cards('home_projects', 'Featured projects', 'portfolio', 'cards-image', 3, [
                        ['Open-source CLI', 'A deployment tool used by 3,000 teams. Go, 12k stars.', 'code', 'View case study', '/projects'],
                        ['Analytics platform', 'Real-time dashboards processing 2 billion events a month.', 'analytics', 'View case study', '/projects'],
                        ['Mobile banking API', 'A secure payments API serving 400,000 customers.', 'laptop', 'View case study', '/projects'],
                    ]),
                    $this->cards('home_skills', 'What I work with', 'feature', 'cards-clean', 3, [
                        ['Front end', 'TypeScript, React and Preact, accessible design systems.'],
                        ['Back end', 'PHP, Go and Python services, PostgreSQL and Redis.'],
                        ['Infrastructure', 'Docker, CI/CD, cloud hosting and observability.'],
                    ]),
                    $this->quotes('home_references', 'References', 'carousel-cards', [
                        ['One of the most reliable engineers I have managed. Writes code other people enjoy maintaining.', 'Grace Akande', 'Engineering Manager, PayLink', 5, 'portrait-woman'],
                        ['Shipped our MVP in six weeks and set us up with tests and docs we still rely on.', 'Obi Nnaji', 'Founder, Stackly', 5],
                        ['Great communicator who explains trade-offs clearly to non-technical people.', 'Helen Bassey', 'Product lead, Medix', 5],
                    ]),
                    $this->posts('home_writing', 'Writing', 'blog-post', 'list-editorial', 1, 3, ['preview_photos' => ['code.jpg', 'workspace.jpg', 'laptop.jpg'], 'preview_titles' => ['Shipping faster with smaller pull requests', 'What I learned maintaining an open-source library', 'A practical guide to API versioning']]),
                    $this->cta('home_cta', 'Let us build something', 'Available for freelance projects and full-time roles.', $this->button('Get in touch', '/contact'), 'split'),
                ]),
                $this->page('projects', 'Projects', [
                    $this->hero('projects_hero', 'Projects', 'Products, libraries and experiments.'),
                    $this->posts('projects_list', '', 'portfolio', 'list-editorial', 1, 8, ['preview_photos' => ['code.jpg', 'analytics.jpg', 'laptop.jpg', 'workspace.jpg']]),
                ]),
                $this->page('about', 'About', [
                    $this->cards('about_experience', 'Experience', 'service', 'list-editorial', 1, [
                        ['Senior Software Engineer', 'Payments platform team: API design, reliability and mentoring four engineers.', null, null, null, 'PayLink · 2021–present'],
                        ['Lead Developer', 'Led a team of six building web and mobile products for 30+ clients.', null, null, null, 'Northwind Digital · 2018–2021'],
                        ['Software Developer', 'Built internal tools and the company\'s first public API.', null, null, null, 'Brightline · 2016–2018'],
                    ]),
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
                    $this->hero('home_hero', 'Sound that moves with you', 'Aura One headphones: adaptive noise cancelling, 40-hour battery and studio-tuned sound.', $this->button('Pre-order now', '/pre-order'), 'split', $this->img('headphones'), 'Headphones on a yellow background', $this->button('See features', '#home_features')),
                    $this->metrics('home_specs', [['40h', 'Battery life'], ['−35dB', 'Noise cancelling'], ['250g', 'Featherlight'], ['10 min', 'Charge = 5 hours']]),
                    $this->cards('home_features', 'Why Aura One', 'feature', 'cards-clean', 3, [
                        ['40-hour battery', 'A full week of commutes on one charge, with fast charging when you need it.'],
                        ['Adaptive noise cancelling', 'Automatically tunes to planes, trains and open offices.'],
                        ['All-day comfort', 'Memory-foam cushions and a featherlight frame you forget you are wearing.'],
                    ]),
                    $this->text('home_detail', 'Designed down to the last detail', 'Memory-foam cushions, a lightweight aluminium frame and controls you can use without looking. Pair once and switch between devices instantly.', 'feature', $this->img('watch'), 'A smart watch on a light background'),
                    $this->slides('home_moments', 'slideshow-split', [
                        ['headphones', 'Made for the commute', 'Silence the train, keep the music. Adaptive noise cancelling adjusts every second.', 'Pre-order now', '/pre-order'],
                        ['lifestyle', 'Made for weekends', 'Featherlight, foldable and ready for every trip.', 'Choose a bundle', '/pre-order'],
                        ['workspace', 'Made for focus', 'Clear calls and deep focus at your desk, with 40 hours of battery.', 'See the bundles', '/pre-order'],
                    ], 'Aura One in your day'),
                    $this->quotes('home_reviews', 'Early reviews', 'testimonial-quotes', [
                        ['The noise cancelling is the best I have tried at any price. Battery life is ridiculous.', 'Tech Weekly', 'Editor\'s choice', 5],
                        ['Comfortable enough for a twelve-hour flight. I forgot I was wearing them.', 'Ada N.', 'Beta tester', 5],
                        ['Rich, detailed sound with real bass. Easily my new daily headphones.', 'Musa K.', 'Music producer', 5],
                    ]),
                    $this->cta('home_cta', 'Launch price ends soon', 'Pre-order today and save 20%. Ships next month.', $this->button('Reserve yours', '/pre-order'), 'banner', $this->button('Ask a question', '/contact')),
                ]),
                $this->page('pre-order', 'Pre-order', [
                    $this->hero('preorder_hero', 'Reserve your Aura One', 'Choose your colour and pre-order with free delivery.'),
                    $this->plans('preorder_options', 'Choose a bundle', [
                        ['Aura One', '₦149,000', 'The headphones and a USB-C cable.', ['Free delivery', '2-year warranty', '30-day returns'], 'Pre-order', '/contact'],
                        ['Aura One + case', '₦169,000', 'Add the hard travel case and flight adapter.', ['Everything in Aura One', 'Hard travel case', 'Flight adapter'], 'Pre-order bundle', '/contact', true],
                        ['Aura One duo', '₦279,000', 'Two pairs for you and someone you like.', ['Two headphones', 'Two cases', 'Save ₦59,000'], 'Pre-order duo', '/contact'],
                    ]),
                    $this->faq('preorder_terms', 'Pre-order details', 'Everything about payment, delivery and returns.', [
                        ['When will I be charged?', 'Not until your order ships. You will get an email the day before.'],
                        ['When does it ship?', 'Pre-orders ship from the first week of next month, in the order they were placed.'],
                        ['Can I cancel?', 'Yes, any time before dispatch, for a full refund.'],
                        ['Which colours are available?', 'Midnight, Sand and Sunset orange. Choose at checkout.'],
                    ]),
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
                    $this->hero('home_hero', 'Know your numbers in minutes, not weeks', 'Flowly connects your data, builds the reports and tells your team what changed and why.', $this->button('Start your free trial', '/pricing'), 'split', $this->img('analytics'), 'An analytics dashboard', $this->button('How it works', '#home_how')),
                    $this->metrics('home_metrics', [['9 hrs', 'Saved each week'], ['120+', 'Data sources'], ['4.9/5', 'Customer rating'], ['3,200', 'Teams']]),
                    $this->cards('home_features', 'Everything you need to report with confidence', 'feature', 'cards-image', 3, [
                        ['One-click dashboards', 'Pick a template and your dashboard builds itself from live data.', 'analytics'],
                        ['Plain-language insights', 'Flowly explains what changed and why, in words anyone can read.', 'laptop'],
                        ['Scheduled reports', 'Send the right numbers to the right people every Monday at 9.', 'workspace'],
                    ], ['style_label' => 'Features']),
                    $this->text('home_how', 'Set up in an afternoon', 'Connect your tools, pick a template and invite your team. No SQL required, and your data never leaves your region.', 'feature', $this->img('laptop'), 'Typing on a laptop'),
                    $this->quotes('home_testimonials', 'Loved by data-driven teams', 'carousel-centered', [
                        ['Our Monday report used to take a day. Now it lands in everyone\'s inbox before they log on.', 'Efe Ogun', 'Head of Growth, Cartly', 5, 'portrait-woman'],
                        ['The plain-language insights are a game changer for our non-technical managers.', 'Yusuf Ali', 'COO, Medplus Labs', 5, 'portrait-man'],
                        ['Set up in an afternoon, exactly as promised. Support has been superb.', 'Joy Eke', 'Founder, Hatch', 5],
                    ]),
                    $this->cta('home_cta', 'Try Flowly free for 14 days', 'No credit card required. Cancel any time.', $this->button('Start free trial', '/pricing'), 'card', $this->button('Book a demo', '/contact')),
                ]),
                $this->page('pricing', 'Pricing', [
                    $this->hero('pricing_hero', 'Plans that grow with you', 'Every plan includes unlimited dashboards and a 14-day free trial.'),
                    $this->plans('pricing_plans', '', [
                        ['Starter', '₦25,000/mo', 'For founders and small teams.', ['3 users', '5 data sources', 'Weekly reports'], 'Start free trial', '/contact'],
                        ['Team', '₦75,000/mo', 'For teams that report every day.', ['15 users', 'Unlimited data sources', 'Plain-language insights', 'Slack and email alerts'], 'Start free trial', '/contact', true],
                        ['Business', '₦190,000/mo', 'For larger organisations.', ['Unlimited users', 'SSO and permissions', 'Dedicated onboarding', 'Priority support'], 'Talk to sales', '/contact'],
                    ]),
                    $this->faq('pricing_faq', 'Frequently asked questions', 'Still deciding? These answers usually help.', [
                        ['Can I change plans later?', 'Yes, at any time. Changes apply from your next billing day.'],
                        ['Do you offer discounts for non-profits?', 'Yes, 50% off every plan for registered charities and schools.'],
                        ['Is my data secure?', 'Flowly encrypts data in transit and at rest, and your data stays in your chosen region.'],
                        ['What happens after the trial?', 'Pick a plan to continue. If you do nothing, your account simply pauses.'],
                    ]),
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
                    $this->hero('home_hero', 'Seasonal plates, shared tables', 'A relaxed neighbourhood restaurant with a menu that changes with the market.', $this->button('Book a table', '/reservations'), 'image-background', $this->img('restaurant'), 'A warmly lit restaurant dining room', $this->button('View the menu', '/menu')),
                    $this->posts('home_menu', 'From the menu', 'product', 'carousel-cards', 3, 6, ['style_label' => 'This week', 'preview_photos' => ['food.jpg', 'grocery.jpg', 'coffee.jpg', 'restaurant.jpg'], 'preview_titles' => ['Grilled market vegetables', 'Garden salad', 'House coffee', 'Chef\'s tasting menu']]),
                    $this->text('home_story', 'Cooking with the seasons', 'Our chefs shop the market every morning and write the menu around what they find. Expect bright flavours, generous portions and a short list of natural wines.', 'feature', $this->img('food'), 'A plated seasonal dish'),
                    $this->metrics('home_stats', [['4.8★', 'Google rating'], ['60', 'Seats'], ['12', 'Natural wines by the glass']]),
                    $this->quotes('home_reviews', 'Guests say', 'testimonial-quotes', [
                        ['The best grilled vegetables in Lagos, and the staff remember your name.', 'Folake A.', 'Regular since 2022', 5],
                        ['We booked the private room for a birthday and every detail was perfect.', 'Chuka M.', 'Private dining guest', 5],
                        ['Relaxed, generous and seriously good food. A real neighbourhood gem.', 'Food & Table Guide', 'Review', 5],
                    ]),
                    $this->cta('home_cta', 'Celebrating something?', 'Private dining for up to 24 guests. Ask about set menus.', $this->button('Plan an event', '/reservations'), 'banner', $this->button('Call us', 'tel:+2348000000000')),
                ]),
                $this->page('menu', 'Menu', [
                    $this->hero('menu_hero', 'Menu', 'Small plates to share, generous mains and simple desserts.'),
                    $this->posts('menu_items', '', 'product', 'product-minimal', 3, 12, ['preview_photos' => ['food.jpg', 'grocery.jpg', 'coffee.jpg', 'restaurant.jpg'], 'preview_titles' => ['Grilled market vegetables', 'Garden salad', 'House coffee', 'Chef\'s tasting menu']]),
                ]),
                $this->page('reservations', 'Reservations', [
                    $this->hero('reservations_hero', 'Reserve a table', 'Book up to four weeks ahead. For groups larger than eight, please call us.', $this->button('Call +234 800 000 0000', 'tel:+2348000000000'), 'split', $this->img('coffee'), 'Coffee served at the bar'),
                    $this->faq('reservations_info', 'Good to know', 'Before you visit.', [
                        ['How long do you hold a table?', 'We hold tables for 15 minutes after your booking time.'],
                        ['Do you accept walk-ins?', 'Yes, at the bar and on the terrace, first come first served.'],
                        ['Can you cater for allergies?', 'Absolutely. Tell us when you book and our chefs will adapt your dishes.'],
                        ['Is there parking?', 'Free parking for guests behind the restaurant after 6pm.'],
                    ]),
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

    /**
     * @param array{text:string,url:string}|null $button
     * @param array{text:string,url:string}|null $second a second, outlined button
     */
    private function hero(string $id, string $heading, string $description, ?array $button = null, string $variant = 'centered', ?string $image = null, string $alt = '', ?array $second = null): array
    {
        $props = ['heading' => $heading, 'description' => $description];
        if ($button !== null) {
            $props['button'] = $button;
        }
        if ($second !== null) {
            $props['secondary_button'] = $second;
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

    /**
     * @param array{text:string,url:string} $button
     * @param array{text:string,url:string}|null $second
     */
    private function cta(string $id, string $heading, string $text, array $button, ?string $variant = null, ?array $second = null): array
    {
        return $this->section($id, 'cta', ['heading' => $heading, 'text' => $text, 'button' => $button] + ($second !== null ? ['secondary_button' => $second] : []), $variant);
    }

    /**
     * A collection whose items are written in the theme (shown as they are in every export).
     *
     * @param list<array<string,mixed>> $items
     * @param array<string,mixed> $extra
     */
    private function items(string $id, string $heading, string $postType, string $style, int $columns, array $items, array $extra = []): array
    {
        return $this->section($id, 'collection', ['heading' => $heading, 'post_type' => $postType, 'style' => $style, 'columns' => $columns, 'items' => $items] + $extra);
    }

    /** @param list<array{0:string,1:string,2?:string}> $rows number, label and an optional detail */
    private function metrics(string $id, array $rows, string $heading = '', string $style = 'metrics-band'): array
    {
        return $this->items($id, $heading, 'metric', $style, min(4, count($rows)), array_map(fn(array $row) => array_filter(['meta' => $row[0], 'title' => $row[1], 'text' => $row[2] ?? '']), $rows));
    }

    /**
     * Testimonials with star ratings.
     *
     * @param list<array{0:string,1:string,2:string,3?:int,4?:string}> $rows quote, name, role, stars and a photo name
     */
    private function quotes(string $id, string $heading, string $style, array $rows, int $columns = 3): array
    {
        $items = array_map(fn(array $row) => array_filter(['text' => $row[0], 'name' => $row[1], 'meta' => $row[2], 'rating' => $row[3] ?? 5, 'image' => isset($row[4]) ? $this->img($row[4]) : null]), $rows);

        return $this->items($id, $heading, 'testimonial', $style, $columns, $items, ['autoplay' => true, 'interval' => 6500]);
    }

    /**
     * Pricing plans; the plan marked featured is highlighted.
     *
     * @param list<array{0:string,1:string,2:string,3:list<string>,4:string,5:string,6?:bool}> $rows name, price, summary, features, button, link, featured
     */
    private function plans(string $id, string $heading, array $rows): array
    {
        $items = array_map(fn(array $row) => array_filter(['title' => $row[0], 'meta' => $row[1], 'text' => $row[2], 'features' => implode("\n", $row[3]), 'button_text' => $row[4], 'button_url' => $row[5], 'featured' => $row[6] ?? false]), $rows);

        return $this->items($id, $heading, 'pricing', 'pricing-plans', min(4, count($rows)), $items);
    }

    /**
     * Cards written in the theme: services, features, team members, projects.
     *
     * @param list<array{0:string,1:string,2?:string|null,3?:string|null,4?:string|null,5?:string|null}> $rows title, text, photo name, button, link, meta
     * @param array<string,mixed> $extra
     */
    private function cards(string $id, string $heading, string $postType, string $style, int $columns, array $rows, array $extra = []): array
    {
        $items = array_map(fn(array $row) => array_filter(['title' => $row[0], 'text' => $row[1], 'image' => isset($row[2]) ? $this->img($row[2]) : null, 'button_text' => $row[3] ?? null, 'button_url' => $row[4] ?? null, 'meta' => $row[5] ?? null]), $rows);

        return $this->items($id, $heading, $postType, $style, $columns, $items, $extra);
    }

    /**
     * A slideshow with a button on every slide.
     *
     * @param list<array{0:string,1:string,2:string,3:string,4:string}> $rows photo name, title, text, button, link
     */
    private function slides(string $id, string $style, array $rows, string $heading = ''): array
    {
        $items = array_map(fn(array $row) => ['image' => $this->img($row[0]), 'title' => $row[1], 'text' => $row[2], 'button_text' => $row[3], 'button_url' => $row[4]], $rows);

        return $this->items($id, $heading, 'slideshow', $style, 1, $items, ['autoplay' => true, 'interval' => 6000]);
    }

    /** @param list<array{0:string,1:string}> $rows question and answer */
    private function faq(string $id, string $heading, string $description, array $rows, ?string $variant = 'two-column'): array
    {
        return $this->section($id, 'faq', ['heading' => $heading, 'description' => $description, 'open_first' => true, 'items' => array_map(fn(array $row) => ['title' => $row[0], 'text' => $row[1]], $rows)], $variant);
    }

    /** @param array<string,mixed> $extra */
    private function posts(string $id, string $heading, string $postType, string $style, int $columns, int $pageSize, array $extra = []): array
    {
        return $this->section($id, 'collection', ['heading' => $heading, 'post_type' => $postType, 'style' => $style, 'columns' => $columns, 'page_size' => $pageSize] + $extra);
    }

    /**
     * @param array{text:string,url:string} $button
     * @param list<array{0:string,1:string}> $questions
     */
    private function contactPage(string $intro, string $detailsHeading, array $button, array $questions = []): array
    {
        return $this->page('contact', 'Contact', array_values(array_filter([
            $this->hero('contact_hero', 'Get in touch', $intro, $this->button('Email us', 'mailto:hello@example.com'), 'centered', null, '', $this->button('Call +234 800 000 0000', 'tel:+2348000000000')),
            $this->section('contact_form', 'contact-form', ['heading' => $detailsHeading, 'description' => 'Send a message and we will reply within one working day.', 'email' => 'hello@example.com', 'phone' => '+234 800 000 0000', 'hours' => 'Monday to Saturday, 9am–6pm', 'button_text' => 'Send message']),
            $questions !== [] ? $this->faq('contact_faq', 'Frequently asked questions', 'Quick answers before you get in touch.', $questions) : null,
            $this->cta('contact_cta', 'Prefer to keep browsing?', 'There is plenty more to explore.', $button),
        ])));
    }
}
