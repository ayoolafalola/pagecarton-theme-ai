import type { Operation, Page, ThemeState } from './types';

/** Starting props for each section type added from the gallery. */
export const SECTION_DEFAULTS: Record<string, Record<string, unknown>> = {
  hero: {
    heading: 'A compelling headline',
    description: 'Introduce this page with a clear and confident message.',
    button: { text: 'Get started', url: '/contact' },
  },
  text: { heading: 'About this section', content: 'Add useful information for your visitors here.' },
  cta: {
    heading: 'Ready to take the next step?',
    text: 'Get in touch and let us help you move forward.',
    button: { text: 'Contact us', url: '/contact' },
  },
  collection: {
    heading: 'Explore our latest',
    post_type: 'service',
    columns: 3,
    pagination: true,
    page_size: 6,
    category: [],
    style: 'cards-clean',
    style_label: '',
    content_label: '',
    autoplay: true,
    interval: 5000,
  },
  'category-list': {
    heading: 'Browse Categories',
    columns: 3,
    page_size: 6,
    show_image: true,
    image_width: 600,
    image_height: 400,
  },
  'product-grid': {
    heading: 'Shop Products',
    columns: 3,
    page_size: 12,
    show_image: true,
    show_price: true,
    button_text: 'View product',
    image_width: 600,
    image_height: 700,
    display: 'grid',
    autoplay: true,
    interval: 5000,
  },
  cart: {
    heading: 'Your Cart',
    empty_text: 'Your cart is empty.',
    checkout_text: 'Proceed to checkout',
    continue_url: '/shop',
    show_checkout: false,
  },
  html: { html: '<div class="custom-content"><h2>Custom HTML</h2><p>Edit the source to build your content.</p></div>' },
  'contact-form': {
    heading: 'Send us a message',
    description: 'We reply within one working day.',
    email: 'hello@example.com',
    phone: '',
    hours: '',
    button_text: 'Send message',
  },
  search: { heading: '', placeholder: 'Search products', button_text: 'Search' },
  faq: {
    heading: 'Frequently asked questions',
    description: 'Quick answers to the questions we hear most.',
    open_first: true,
    items: [
      { title: 'How long does delivery take?', text: 'Most orders arrive within 2–4 working days.' },
      {
        title: 'Can I change or cancel my order?',
        text: 'Yes. Contact us within 24 hours and we will update it for you.',
      },
      {
        title: 'How do I get in touch?',
        text: 'Email hello@example.com or use the contact page. We reply within one working day.',
      },
    ],
  },
};

/** Ready-to-use sections whose items are written in the theme (not PageCarton posts). */
export const SECTION_PRESETS: Record<string, Record<string, unknown>> = {
  metrics: {
    heading: 'Results that speak for themselves',
    post_type: 'metric',
    style: 'metrics-band',
    columns: 4,
    items: [
      { meta: '12,000+', title: 'Happy customers' },
      { meta: '98%', title: 'Would recommend us' },
      { meta: '15', title: 'Years of experience' },
      { meta: '24/7', title: 'Friendly support' },
    ],
  },
  testimonials: {
    heading: 'What our customers say',
    post_type: 'testimonial',
    style: 'carousel-cards',
    columns: 3,
    autoplay: true,
    interval: 6000,
    items: [
      {
        text: 'Clear communication, great results and real care for the details.',
        name: 'Amaka Obi',
        meta: 'Founder, Bloom Studio',
        rating: 5,
      },
      {
        text: 'They understood exactly what we needed and delivered ahead of schedule.',
        name: 'Tunde Bello',
        meta: 'Operations lead',
        rating: 5,
      },
      {
        text: 'Friendly, fast and genuinely helpful. I recommend them to everyone.',
        name: 'Grace Eze',
        meta: 'Small business owner',
        rating: 5,
      },
      {
        text: 'The best decision we made this year. Our customers noticed the difference.',
        name: 'David Okafor',
        meta: 'Marketing director',
        rating: 4,
      },
    ],
  },
  pricing: {
    heading: 'Simple, transparent pricing',
    post_type: 'pricing',
    style: 'pricing-plans',
    columns: 3,
    items: [
      {
        title: 'Starter',
        meta: '₦15,000/mo',
        text: 'For individuals getting started.',
        features: 'Core features\nEmail support\n1 project',
        button_text: 'Choose Starter',
        button_url: '/contact',
      },
      {
        title: 'Growth',
        meta: '₦45,000/mo',
        text: 'For growing teams.',
        features: 'Everything in Starter\nPriority support\n10 projects',
        featured: true,
        button_text: 'Choose Growth',
        button_url: '/contact',
      },
      {
        title: 'Scale',
        meta: '₦120,000/mo',
        text: 'For established businesses.',
        features: 'Everything in Growth\nDedicated manager\nUnlimited projects',
        button_text: 'Talk to sales',
        button_url: '/contact',
      },
    ],
  },
  features: {
    heading: 'Why people choose us',
    post_type: 'feature',
    style: 'cards-clean',
    columns: 3,
    items: [
      { title: 'Fast', text: 'Get results quickly without cutting corners.' },
      { title: 'Reliable', text: 'Dependable service you can count on, every time.' },
      { title: 'Supportive', text: 'Real people ready to help whenever you need it.' },
    ],
  },
};

/** Gallery entries: one type can appear several times with a different starting presentation. */
export const GALLERY: { type: string; title: string; variant: string; preset?: string }[] = [
  { type: 'hero', title: 'Hero', variant: '' },
  { type: 'text', title: 'Text', variant: '' },
  { type: 'cta', title: 'Call to action', variant: '' },
  { type: 'collection', title: 'Metrics', variant: 'cards', preset: 'metrics' },
  { type: 'collection', title: 'Testimonials', variant: 'carousel', preset: 'testimonials' },
  { type: 'collection', title: 'Pricing plans', variant: 'cards', preset: 'pricing' },
  { type: 'collection', title: 'Feature cards', variant: 'cards', preset: 'features' },
  { type: 'faq', title: 'FAQ', variant: '' },
  { type: 'contact-form', title: 'Contact form', variant: '' },
  { type: 'search', title: 'Search box', variant: '' },
  { type: 'collection', title: 'Post cards', variant: 'cards' },
  { type: 'collection', title: 'Post carousel', variant: 'carousel' },
  { type: 'collection', title: 'Post slideshow', variant: 'slideshow' },
  { type: 'category-list', title: 'Category list', variant: '' },
  { type: 'product-grid', title: 'Product grid', variant: 'grid' },
  { type: 'product-grid', title: 'Product carousel', variant: 'carousel' },
  { type: 'product-grid', title: 'Product slideshow', variant: 'slideshow' },
  { type: 'cart', title: 'Shopping cart', variant: '' },
  { type: 'html', title: 'Custom HTML', variant: '' },
];

export const COLLECTION_STYLE_FOR_DISPLAY: Record<string, string> = {
  cards: 'cards-clean',
  carousel: 'carousel-cards',
  slideshow: 'slideshow-hero',
};

export function storePageOperations(theme: ThemeState): Operation[] {
  const pages: Page[] = [
    {
      id: 'shop',
      path: '/shop',
      title: 'Shop',
      sections: [
        {
          id: 'shop_hero',
          type: 'hero',
          variant: 'centered',
          props: { heading: 'Shop Our Products', description: 'Discover products selected for you.' },
          children: [],
        },
        {
          id: 'shop_search',
          type: 'search',
          props: { placeholder: 'Search products', button_text: 'Search' },
          children: [],
        },
        {
          id: 'shop_products',
          type: 'product-grid',
          props: {
            heading: 'Featured Products',
            columns: 3,
            page_size: 12,
            show_image: true,
            show_price: true,
            button_text: 'View product',
          },
          children: [],
        },
      ],
    },
    {
      id: 'cart',
      path: '/cart',
      title: 'Cart',
      sections: [
        {
          id: 'cart_summary',
          type: 'cart',
          props: {
            heading: 'Your Shopping Cart',
            empty_text: 'Your cart is empty.',
            checkout_text: 'Proceed to checkout',
            continue_url: '/shop',
          },
          children: [],
        },
      ],
    },
    {
      id: 'checkout',
      path: '/checkout',
      title: 'Checkout',
      sections: [
        {
          id: 'checkout_summary',
          type: 'cart',
          props: {
            heading: 'Checkout',
            empty_text: 'Your cart is empty, so there is nothing to check out yet.',
            checkout_text: 'Enter delivery details',
            continue_url: '/shop',
            show_checkout: true,
          },
          children: [],
        },
      ],
    },
  ];
  const operations: Operation[] = pages
    .filter((item) => !theme.pages.some((existing) => existing.path === item.path))
    .map((item) => ({ op: 'add', target: `pages.${item.id}`, value: { ...item, description: '', settings: {} } }));
  operations.push(
    { op: 'update', target: 'settings.ecommerce.enabled', value: true },
    { op: 'update', target: 'settings.ecommerce.currency', value: theme.settings?.ecommerce?.currency ?? 'NGN' },
    { op: 'update', target: 'settings.post_viewer', value: true },
    { op: 'update', target: 'settings.post_viewer_types', value: ['product'] },
  );
  return operations;
}

export function titleCase(value: string): string {
  return value
    .replace(/[-_]+/g, ' ')
    .replace(/\b\w/g, (letter) => letter.toUpperCase())
    .trim();
}

/** A blank multi-page theme with a hero and a text section on each page. */
export function blankTheme(themeName: string, siteName: string, description: string, pageTitles: string[]): ThemeState {
  const titles = pageTitles.length ? [...pageTitles] : ['Home'];
  if (!titles.some((title) => title.toLowerCase() === 'home')) titles.unshift('Home');
  const used = new Set<string>();
  const pages = titles.map((title) => {
    let id =
      title.toLowerCase() === 'home'
        ? 'home'
        : title
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '') || 'page';
    for (let n = 2, base = id; used.has(id); n++) id = `${base}-${n}`;
    used.add(id);
    const home = id === 'home';
    return {
      id,
      path: home ? '/' : `/${id}`,
      title,
      description: '',
      settings: {},
      sections: [
        {
          id: `${id}_hero_01`,
          type: 'hero',
          props: {
            heading: home ? `Welcome to ${siteName}` : title,
            description: home ? description : `Learn more about ${title.toLowerCase()}.`,
            button: { text: 'Contact us', url: '/contact' },
          },
          children: [],
        },
        {
          id: `${id}_text_01`,
          type: 'text',
          props: { heading: `About ${title}`, content: description || `Add your ${title.toLowerCase()} content here.` },
          children: [],
        },
      ],
    };
  });
  return {
    theme: { name: themeName, version: 1, engine_version: '1.0.0' },
    site: { name: siteName, description, language: 'en', locale: 'en-NG' },
    settings: {},
    design: {
      colors: {
        primary: '#2563eb',
        secondary: '#0f172a',
        background: '#ffffff',
        surface: '#f8fafc',
        text: '#172033',
        muted: '#64748b',
      },
      typography: { heading: 'Inter', body: 'Inter' },
    },
    navigation: pages.map((item) => ({ label: item.title, path: item.path })),
    assets: {},
    content: {},
    pages,
  };
}
