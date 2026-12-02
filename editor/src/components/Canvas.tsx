import { useEffect, useRef } from 'preact/hooks';
import { urls } from '../api';
import {
  canvasKey,
  canvasSource,
  dialog,
  device,
  duplicateSection,
  moveSection,
  page,
  pageId,
  previewMode,
  queueEdit,
  removeSection,
  selectPage,
  selectedId,
  theme,
  themeId,
} from '../store';

/** Text the canvas lets people edit in place, per section type: CSS selector → prop. */
const INLINE_FIELDS: Record<string, [string, string][]> = {
  hero: [
    ['h1', 'heading'],
    ['.pc-hero-content > p', 'description'],
  ],
  text: [['h2', 'heading']],
  cta: [
    ['h2', 'heading'],
    ['p', 'text'],
  ],
  collection: [['h2', 'heading']],
  'category-list': [['h2', 'heading']],
  'product-grid': [['h2', 'heading']],
  cart: [['h2', 'heading']],
  'contact-form': [
    ['.pc-contact-intro h2', 'heading'],
    ['.pc-contact-intro > p', 'description'],
  ],
  search: [['h2', 'heading']],
  faq: [
    ['.pc-faq-intro h2', 'heading'],
    ['.pc-faq-intro p', 'description'],
  ],
};

const EDITOR_CSS = `
[data-pc-id]{position:relative;cursor:pointer;transition:outline-color .15s}
[data-pc-id]:hover{outline:2px solid #8b5cf6;outline-offset:-2px}
[data-pc-id].pc-selected{outline:3px solid #6d28d9;outline-offset:-3px}
[data-pc-editable]{cursor:text;border-radius:4px}
[data-pc-editable]:hover{background:rgba(139,92,246,.08)}
[data-pc-editable]:focus{outline:2px dashed #6d28d9;outline-offset:4px;background:rgba(139,92,246,.06)}
.pc-tools{position:absolute;z-index:9999;top:8px;right:8px;display:none;gap:4px;padding:4px;background:#111827;border-radius:8px;box-shadow:0 8px 24px #0004;font:12px system-ui}
.pc-tools button{border:0;border-radius:5px;background:#374151;color:#fff;padding:6px 8px;font:inherit;cursor:pointer}
.pc-tools button:hover{background:#6d28d9}
[data-pc-id]:hover>.pc-tools,[data-pc-id].pc-selected>.pc-tools{display:flex}
.pc-header{cursor:pointer}
.pc-header:hover{outline:2px solid #8b5cf6;outline-offset:-2px}`;

export function Canvas() {
  const frame = useRef<HTMLIFrameElement>(null);
  const source = canvasSource.value;
  const src =
    source.kind === 'url'
      ? source.url
      : `${urls.preview(themeId.value, pageId.value, previewMode.value)}?v=${canvasKey.value}`;
  const editable = source.kind === 'theme' && previewMode.value === 'editor';

  useEffect(() => {
    const doc = frame.current?.contentDocument;
    doc
      ?.querySelectorAll('[data-pc-id]')
      .forEach((node) => node.classList.toggle('pc-selected', (node as HTMLElement).dataset.pcId === selectedId.value));
    doc?.querySelector('.pc-selected')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }, [selectedId.value]);

  const onLoad = () => {
    const doc = frame.current?.contentDocument;
    if (!doc) return;
    // Internal links switch the page being edited instead of navigating the frame.
    doc.querySelectorAll<HTMLAnchorElement>('a[href]').forEach((link) =>
      link.addEventListener('click', (event) => {
        const href = link.getAttribute('href') ?? '';
        const target = theme.value?.pages.find(
          (item) => item.path === href || `${item.id}.html` === href || (href === 'index.html' && item.path === '/'),
        );
        event.preventDefault();
        if (target) selectPage(target.id);
      }),
    );
    // Contact and search forms are for visitors: sending one from the canvas would leave the editor.
    doc.querySelectorAll('form').forEach((form) => form.addEventListener('submit', (event) => event.preventDefault()));
    if (!editable) return;
    const style = doc.createElement('style');
    style.textContent = EDITOR_CSS;
    doc.head.append(style);
    // Clicking the header (outside its links and menu button) opens the navigation settings.
    doc.querySelector('.pc-header')?.addEventListener('click', (event) => {
      if ((event.target as HTMLElement).closest('a, button')) return;
      dialog.value = 'navigation';
    });
    doc.querySelectorAll<HTMLElement>('[data-pc-id]').forEach((node) => {
      const id = node.dataset.pcId ?? '';
      const section = page.value?.sections.find((item) => item.id === id);
      if (!section) return;
      node.classList.toggle('pc-selected', id === selectedId.value);
      node.addEventListener('click', (event) => {
        if ((event.target as HTMLElement).closest('[data-pc-editable], .pc-tools')) return;
        event.preventDefault();
        selectedId.value = id;
      });
      addToolbar(doc, node, id);
      for (const [selector, key] of INLINE_FIELDS[section.type] ?? []) {
        const element = node.querySelector<HTMLElement>(selector);
        const value = section.props[key];
        // Only text that matches the stored value exactly is editable, so formatting is never lost.
        if (
          !element ||
          typeof value !== 'string' ||
          element.textContent?.trim() !== value.trim() ||
          value.includes('\n')
        )
          continue;
        element.dataset.pcEditable = key;
        element.contentEditable = 'plaintext-only';
        element.spellcheck = true;
        element.title = `Edit ${key}`;
        element.addEventListener('focus', () => (selectedId.value = id));
        element.addEventListener('keydown', (event) => {
          if (event.key === 'Enter') {
            event.preventDefault();
            element.blur();
          }
          if (event.key === 'Escape') {
            element.textContent = value;
            element.blur();
          }
        });
        element.addEventListener('blur', () => {
          const text = (element.textContent ?? '').trim();
          if (text !== value.trim())
            queueEdit({ op: 'update', target: `${pageId.value}.${id}.props.${key}`, value: text });
        });
      }
    });
  };

  return (
    <main class={`canvas ${device.value}`} aria-label="Preview">
      {source.kind === 'url' && (
        <div class="banner info">
          {source.label}
          <button class="ghost small" onClick={() => (canvasSource.value = { kind: 'theme' })}>
            Back to the current version
          </button>
        </div>
      )}
      <iframe ref={frame} key={src} src={src} title="Theme preview" onLoad={onLoad} />
    </main>
  );
}

function addToolbar(doc: Document, node: HTMLElement, id: string): void {
  const tools = doc.createElement('div');
  tools.className = 'pc-tools';
  const actions: [string, string, () => void][] = [
    ['↑', 'Move up', () => void moveSection(id, 'up')],
    ['↓', 'Move down', () => void moveSection(id, 'down')],
    ['Duplicate', 'Duplicate', () => void duplicateSection(id)],
    ['Delete', 'Delete', () => void removeSection(id)],
  ];
  for (const [label, title, run] of actions) {
    const button = doc.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.title = title;
    button.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      run();
    });
    tools.append(button);
  }
  node.prepend(tools);
}
