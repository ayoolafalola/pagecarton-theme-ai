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
  cart: { heading: 'Your Cart', empty_text: 'Your cart is empty.', checkout_text: 'Proceed to checkout' },
  html: { html: '<div class="custom-content"><h2>Custom HTML</h2><p>Edit the source to build your content.</p></div>' },
};

/** Gallery entries: one type can appear several times with a different starting presentation. */
export const GALLERY = [
  { type: 'hero', title: 'Hero', variant: '' },
  { type: 'text', title: 'Text', variant: '' },
  { type: 'cta', title: 'Call to action', variant: '' },
  { type: 'collection', title: 'Post cards', variant: 'cards' },
  { type: 'collection', title: 'Post carousel', variant: 'carousel' },
  { type: 'collection', title: 'Post slideshow', variant: 'slideshow' },
  { type: 'category-list', title: 'Category list', variant: '' },
  { type: 'product-grid', title: 'Product grid', variant: 'grid' },
  { type: 'product-grid', title: 'Product carousel', variant: 'carousel' },
  { type: 'product-grid', title: 'Product slideshow', variant: 'slideshow' },
  { type: 'cart', title: 'Shopping cart', variant: '' },
  { type: 'html', title: 'Custom HTML', variant: '' },
] as const;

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
          id: 'checkout_intro',
          type: 'hero',
          variant: 'centered',
          props: { heading: 'Complete Your Order', description: 'Review your cart and continue to secure checkout.' },
          children: [],
        },
        {
          id: 'checkout_cta',
          type: 'cta',
          props: {
            heading: 'Ready to complete your purchase?',
            text: 'Continue to the PageCarton checkout process.',
            button: { text: 'Checkout', url: '/cart' },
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
