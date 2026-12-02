import { useMemo, useState } from 'preact/hooks';
import {
  applyOperations,
  components,
  dialog,
  nextSectionId,
  page,
  pageId,
  postTypes,
  selectedId,
  styleCatalog,
} from '../store';
import { COLLECTION_STYLE_FOR_DISPLAY, GALLERY, SECTION_DEFAULTS, SECTION_PRESETS } from '../templates';
import { Dialog } from './Dialog';

const GLYPHS: Record<string, string> = {
  hero: '▭',
  text: '¶',
  cta: '➜',
  collection: '▦',
  'category-list': '☰',
  'product-grid': '▤',
  cart: '🛒',
  html: '</>',
  faq: '?',
  'contact-form': '✉',
  search: '⌕',
};

/** Searchable section gallery: pick a type, where it goes and a heading. */
export function SectionGallery() {
  const sections = page.value?.sections ?? [];
  const [query, setQuery] = useState('');
  const [choice, setChoice] = useState(0);
  const [after, setAfter] = useState(selectedId.value || sections.at(-1)?.id || '__first__');
  const [heading, setHeading] = useState('');
  const [postType, setPostType] = useState('service');
  const [busy, setBusy] = useState(false);
  const entries = useMemo(() => {
    const needle = query.trim().toLowerCase();
    const all = GALLERY.map((entry, index) => ({
      ...entry,
      index,
      description: components.value[entry.type]?.description ?? '',
    }));
    if (!needle) return all;
    // Titles first; descriptions only when no title matches, so "slideshow" finds the slideshows.
    const byTitle = all.filter((entry) => entry.title.toLowerCase().includes(needle));
    return byTitle.length
      ? byTitle
      : all.filter((entry) => `${entry.title} ${entry.description}`.toLowerCase().includes(needle));
  }, [query]);
  const entry = GALLERY[choice];
  const close = () => (dialog.value = null);

  const add = async () => {
    setBusy(true);
    const props = structuredClone(SECTION_DEFAULTS[entry.type] ?? {});
    if (heading.trim()) props.heading = heading.trim();
    if (entry.preset) {
      Object.assign(props, structuredClone(SECTION_PRESETS[entry.preset]));
      if (heading.trim()) props.heading = heading.trim();
    } else if (entry.type === 'collection') {
      props.post_type = postType;
      const preferred = COLLECTION_STYLE_FOR_DISPLAY[entry.variant] ?? 'cards-clean';
      props.style =
        entry.variant === 'cards' ? (styleCatalog.value.recommended[postType]?.[0] ?? preferred) : preferred;
    }
    if (entry.type === 'product-grid') props.display = entry.variant || 'grid';
    const id = nextSectionId(entry.type);
    const ok = await applyOperations(
      [
        {
          op: 'add',
          target: `${pageId.value}.sections`,
          after,
          value: { id, type: entry.type, variant: null, props, children: [] },
        },
      ],
      `Added a ${entry.title.toLowerCase()} section`,
    );
    setBusy(false);
    if (ok) {
      selectedId.value = id;
      close();
    }
  };

  return (
    <Dialog
      title={`Add a section to ${page.value?.title ?? 'this page'}`}
      wide
      onClose={close}
      footer={
        <>
          <button class="ghost" onClick={close}>
            Cancel
          </button>
          <button class="primary" disabled={busy} onClick={add}>
            {busy ? 'Adding…' : `Add ${entry.title.toLowerCase()}`}
          </button>
        </>
      }
    >
      <input
        type="search"
        aria-label="Search sections"
        placeholder="Search sections…"
        value={query}
        onInput={(event) => setQuery(event.currentTarget.value)}
      />
      <div class="gallery" role="listbox" aria-label="Section types">
        {entries.map((item) => (
          <button
            key={item.index}
            role="option"
            aria-selected={choice === item.index}
            class={`gallery-card ${choice === item.index ? 'active' : ''}`}
            onClick={() => setChoice(item.index)}
            onDblClick={add}
          >
            <span class={`thumb thumb-${item.type} ${item.variant}`} aria-hidden="true">
              {GLYPHS[item.type] ?? '□'}
            </span>
            <strong>{item.title}</strong>
            <span>{item.description}</span>
          </button>
        ))}
        {entries.length === 0 && <p class="muted">No sections match “{query}”.</p>}
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="gallery-after">Position</label>
          <select id="gallery-after" value={after} onChange={(event) => setAfter(event.currentTarget.value)}>
            <option value="__first__">At the top of the page</option>
            {sections.map((section, index) => (
              <option key={section.id} value={section.id}>
                After {String(section.props.heading || components.value[section.type]?.label || section.type)} (
                {index + 1})
              </option>
            ))}
          </select>
        </div>
        {entry.type !== 'html' && (
          <div class="field">
            <label for="gallery-heading">Heading (optional)</label>
            <input
              id="gallery-heading"
              placeholder={String(
                (entry.preset ? SECTION_PRESETS[entry.preset] : SECTION_DEFAULTS[entry.type])?.heading ?? '',
              )}
              value={heading}
              onInput={(event) => setHeading(event.currentTarget.value)}
            />
          </div>
        )}
        {entry.type === 'collection' && !entry.preset && (
          <div class="field">
            <label for="gallery-post-type">Content type</label>
            <select
              id="gallery-post-type"
              value={postType}
              onChange={(event) => setPostType(event.currentTarget.value)}
            >
              {Object.entries(postTypes.value).map(([value, label]) => (
                <option key={value} value={value}>
                  {label}
                </option>
              ))}
            </select>
          </div>
        )}
      </div>
    </Dialog>
  );
}
