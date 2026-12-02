import { useState } from 'preact/hooks';
import { AssetField, DraftText } from './FieldInput';

type Item = Record<string, unknown>;
interface ItemField {
  key: string;
  label: string;
  kind?: 'text' | 'textarea' | 'image' | 'rating' | 'boolean';
  placeholder?: string;
}

const BUTTON: ItemField[] = [
  { key: 'button_text', label: 'Button text', placeholder: 'Leave blank for no button' },
  { key: 'button_url', label: 'Button link', placeholder: '/contact' },
];

/** The fields each kind of item offers, by collection content type. */
const ITEM_FIELDS: Record<string, ItemField[]> = {
  faq: [
    { key: 'title', label: 'Question' },
    { key: 'text', label: 'Answer', kind: 'textarea' },
  ],
  metric: [
    { key: 'meta', label: 'Number', placeholder: '120+, 98% or ₦2.5m' },
    { key: 'title', label: 'Label', placeholder: 'Projects delivered' },
    { key: 'text', label: 'Detail (optional)' },
  ],
  testimonial: [
    { key: 'text', label: 'Quote', kind: 'textarea' },
    { key: 'name', label: 'Name' },
    { key: 'meta', label: 'Role or company' },
    { key: 'rating', label: 'Stars', kind: 'rating' },
    { key: 'image', label: 'Photo', kind: 'image' },
  ],
  pricing: [
    { key: 'title', label: 'Plan name' },
    { key: 'meta', label: 'Price', placeholder: '₦45,000/mo' },
    { key: 'text', label: 'Short description' },
    { key: 'features', label: 'Features (one per line)', kind: 'textarea' },
    { key: 'badge', label: 'Badge', placeholder: 'Most popular' },
    { key: 'featured', label: 'Highlight this plan', kind: 'boolean' },
    ...BUTTON,
  ],
  'team-member': [
    { key: 'image', label: 'Photo', kind: 'image' },
    { key: 'title', label: 'Name' },
    { key: 'meta', label: 'Role' },
    { key: 'text', label: 'Short bio', kind: 'textarea' },
  ],
  product: [
    { key: 'image', label: 'Image', kind: 'image' },
    { key: 'title', label: 'Name' },
    { key: 'meta', label: 'Price', placeholder: '₦25,000' },
    { key: 'text', label: 'Description', kind: 'textarea' },
    { key: 'badge', label: 'Badge', placeholder: 'New' },
    ...BUTTON,
  ],
  default: [
    { key: 'image', label: 'Image', kind: 'image' },
    { key: 'badge', label: 'Label (optional)' },
    { key: 'title', label: 'Title' },
    { key: 'text', label: 'Text', kind: 'textarea' },
    ...BUTTON,
  ],
};

const NEW_ITEM: Record<string, Item> = {
  faq: { title: 'A new question?', text: 'The answer.' },
  metric: { meta: '100+', title: 'New metric' },
  testimonial: { text: 'A few words from a happy customer.', name: 'Customer name', meta: 'Role', rating: 5 },
  pricing: {
    title: 'New plan',
    meta: '₦0/mo',
    features: 'First feature\nSecond feature',
    button_text: 'Choose plan',
    button_url: '/contact',
  },
  default: { title: 'New item', text: 'Describe this item.' },
};

const summary = (item: Item, index: number) =>
  String(item.title || item.name || item.meta || item.text || `Item ${index + 1}`).slice(0, 60);

/** Editor for items written in the theme: a reorderable list, each opening into its own fields. */
export function ItemsField(props: {
  id: string;
  value: unknown;
  postType: string;
  onChange: (value: unknown) => void;
}) {
  const items: Item[] = Array.isArray(props.value) ? (props.value as Item[]) : [];
  const [open, setOpen] = useState(-1);
  const faq = props.postType === 'faq';
  const fields = ITEM_FIELDS[props.postType] ?? ITEM_FIELDS.default;
  const blank = () => structuredClone(NEW_ITEM[props.postType] ?? NEW_ITEM.default);
  const change = (next: Item[]) => props.onChange(next);
  const update = (index: number, patch: Item) =>
    change(items.map((item, other) => (other === index ? { ...item, ...patch } : item)));

  if (!items.length && !faq) {
    return (
      <div class="field items-field">
        <span class="field-label">Items</span>
        <p class="hint">
          This section lists PageCarton posts, so site administrators manage them in PageCarton. The preview shows
          sample content.
        </p>
        <button
          class="ghost small"
          onClick={() => {
            change([blank()]);
            setOpen(0);
          }}
        >
          Write the items here instead
        </button>
      </div>
    );
  }

  return (
    <fieldset class="field group items-field">
      <legend>{faq ? 'Questions' : 'Items'}</legend>
      {items.map((item, index) => (
        <div class={`item-row ${open === index ? 'open' : ''}`} key={index}>
          <div class="item-head">
            <button
              class="item-toggle"
              aria-expanded={open === index}
              onClick={() => setOpen(open === index ? -1 : index)}
            >
              <span aria-hidden="true">{open === index ? '▾' : '▸'}</span> {summary(item, index)}
            </button>
            <button
              class="icon"
              aria-label={`Move item ${index + 1} up`}
              disabled={index === 0}
              onClick={() => {
                const copy = [...items];
                [copy[index - 1], copy[index]] = [copy[index], copy[index - 1]];
                change(copy);
                setOpen(open === index ? index - 1 : open);
              }}
            >
              ↑
            </button>
            <button
              class="icon"
              aria-label={`Duplicate item ${index + 1}`}
              onClick={() => change([...items.slice(0, index + 1), structuredClone(item), ...items.slice(index + 1)])}
            >
              ⧉
            </button>
            <button
              class="icon"
              aria-label={`Remove item ${index + 1}`}
              onClick={() => {
                change(items.filter((_, other) => other !== index));
                setOpen(-1);
              }}
            >
              ×
            </button>
          </div>
          {open === index && (
            <div class="item-fields">
              {fields.map((field) => (
                <ItemInput
                  key={field.key}
                  id={`${props.id}-${index}-${field.key}`}
                  field={field}
                  value={item[field.key]}
                  onChange={(value) => update(index, { [field.key]: value })}
                />
              ))}
            </div>
          )}
        </div>
      ))}
      <button
        class="ghost small"
        onClick={() => {
          change([...items, blank()]);
          setOpen(items.length);
        }}
      >
        + Add {faq ? 'question' : 'item'}
      </button>
      {!faq && (
        <button
          class="link small"
          onClick={() => {
            if (confirm('Remove these items and show PageCarton posts instead?')) change([]);
          }}
        >
          Show PageCarton posts instead
        </button>
      )}
    </fieldset>
  );
}

function ItemInput(props: { id: string; field: ItemField; value: unknown; onChange: (value: unknown) => void }) {
  const { id, field, value, onChange } = props;
  const label = <label for={id}>{field.label}</label>;
  switch (field.kind) {
    case 'image':
      return <AssetField id={id} label={label} value={String(value ?? '')} onChange={onChange} />;
    case 'boolean':
      return (
        <div class="field checkbox">
          <input
            id={id}
            type="checkbox"
            checked={Boolean(value)}
            onChange={(event) => onChange(event.currentTarget.checked)}
          />
          {label}
        </div>
      );
    case 'rating':
      return (
        <div class="field">
          {label}
          <select id={id} value={String(value ?? 0)} onChange={(event) => onChange(Number(event.currentTarget.value))}>
            <option value="0">No stars</option>
            {[1, 2, 3, 4, 5].map((stars) => (
              <option key={stars} value={stars}>
                {'★'.repeat(stars)} ({stars})
              </option>
            ))}
          </select>
        </div>
      );
    default:
      return (
        <div class="field">
          {label}
          <DraftText
            id={id}
            multiline={field.kind === 'textarea'}
            value={Array.isArray(value) ? value.join('\n') : String(value ?? '')}
            placeholder={field.placeholder}
            onCommit={onChange}
          />
        </div>
      );
  }
}
