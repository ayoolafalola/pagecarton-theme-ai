import { useEffect, useState } from 'preact/hooks';
import { api } from '../api';
import { assetPreviewUrl, postTypes, reportError, styleCatalog, theme, uploadAsset, addDemoPicture } from '../store';
import type { DemoImage, FieldSpec } from '../types';
import { ItemsField } from './ItemsField';

interface Props {
  field: FieldSpec;
  value: unknown;
  onChange: (value: unknown) => void;
  /** Collection content type, used to recommend presentation styles. */
  postType?: string;
}

/** One inspector field, chosen by the field's type from the component catalog. */
export function FieldInput({ field, value: stored, onChange, postType }: Props) {
  const value = stored === undefined || stored === null || stored === '' ? (field.default ?? stored) : stored;
  const id = `field-${field.key.replace(/[^a-z0-9]+/gi, '-')}`;
  const label = (
    <label for={id}>
      {field.label}
      {field.required && <span class="required"> *</span>}
    </label>
  );
  switch (field.type) {
    case 'textarea':
      return (
        <div class="field">
          {label}
          <DraftText id={id} multiline value={String(value ?? '')} onCommit={onChange} />
        </div>
      );
    case 'code':
      return (
        <div class="field">
          {label}
          <DraftText id={id} multiline code value={String(value ?? '')} onCommit={onChange} />
          <p class="hint">Scripts, frames, forms and event handlers are removed when the page is rendered.</p>
        </div>
      );
    case 'number':
      return (
        <div class="field">
          {label}
          <input
            id={id}
            type="number"
            min={field.min}
            max={field.max}
            step={field.step ?? 1}
            value={value === undefined || value === null ? '' : String(value)}
            onChange={(event) => onChange(event.currentTarget.value === '' ? null : Number(event.currentTarget.value))}
          />
        </div>
      );
    case 'boolean':
      return (
        <div class="field checkbox">
          <input
            id={id}
            type="checkbox"
            checked={Boolean(value)}
            onChange={(event) => onChange(event.currentTarget.checked)}
          />
          <label for={id}>{field.label}</label>
        </div>
      );
    case 'select': {
      const options =
        field.key === 'post_type'
          ? Object.entries(postTypes.value).map(([key, text]) => ({ value: key, label: text }))
          : (field.options ?? []);
      return (
        <div class="field">
          {label}
          <select id={id} value={String(value ?? '')} onChange={(event) => onChange(event.currentTarget.value)}>
            {!options.some((option) => option.value === String(value ?? '')) && (
              <option value={String(value ?? '')}>{String(value ?? '') || '—'}</option>
            )}
            {options.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        </div>
      );
    }
    case 'collection-style': {
      const recommended = styleCatalog.value.recommended[postType ?? ''] ?? [];
      const byId = Object.fromEntries(styleCatalog.value.styles.map((style) => [style.id, style]));
      return (
        <div class="field">
          {label}
          <select id={id} value={String(value ?? '')} onChange={(event) => onChange(event.currentTarget.value)}>
            <optgroup label="Recommended">
              {recommended
                .filter((styleId) => byId[styleId])
                .map((styleId) => (
                  <option key={styleId} value={styleId}>
                    {byId[styleId].label}
                  </option>
                ))}
            </optgroup>
            <optgroup label="All styles">
              {styleCatalog.value.styles
                .filter((style) => !recommended.includes(style.id))
                .map((style) => (
                  <option key={style.id} value={style.id}>
                    {style.label}
                  </option>
                ))}
            </optgroup>
          </select>
        </div>
      );
    }
    case 'color':
      return (
        <div class="field color">
          {label}
          <div class="color-row">
            <input
              id={id}
              type="color"
              value={/^#[0-9a-f]{6}$/i.test(String(value ?? '')) ? String(value) : '#ffffff'}
              onChange={(event) => onChange(event.currentTarget.value)}
            />
            {value ? (
              <button class="link small" onClick={() => onChange('')}>
                Clear
              </button>
            ) : (
              <span class="hint">None</span>
            )}
          </div>
        </div>
      );
    case 'items':
      return <ItemsField id={id} value={value} postType={postType ?? ''} onChange={onChange} />;
    case 'asset':
      return <AssetField id={id} label={label} value={String(value ?? '')} onChange={onChange} />;
    case 'button': {
      const button = (value && typeof value === 'object' ? value : {}) as { text?: string; url?: string };
      return (
        <fieldset class="field group">
          <legend>{field.label}</legend>
          <label for={`${id}-text`}>Text</label>
          <DraftText id={`${id}-text`} value={button.text ?? ''} onCommit={(text) => onChange({ ...button, text })} />
          <label for={`${id}-url`}>Link</label>
          <DraftText
            id={`${id}-url`}
            value={button.url ?? ''}
            placeholder="/contact"
            onCommit={(url) => onChange({ ...button, url })}
          />
        </fieldset>
      );
    }
    default:
      return (
        <div class="field">
          {label}
          <DraftText id={id} value={String(value ?? '')} placeholder={field.placeholder} onCommit={onChange} />
        </div>
      );
  }
}

/** A text input that reports its value while typing (debounced by the store) and keeps focus across re-renders. */
export function DraftText(props: {
  id: string;
  value: string;
  onCommit: (value: string) => void;
  multiline?: boolean;
  code?: boolean;
  placeholder?: string;
}) {
  const [draft, setDraft] = useState(props.value);
  const [focused, setFocused] = useState(false);
  useEffect(() => {
    if (!focused) setDraft(props.value);
  }, [props.value, focused]);
  const common = {
    id: props.id,
    value: draft,
    placeholder: props.placeholder,
    onFocus: () => setFocused(true),
    onBlur: () => setFocused(false),
    onInput: (event: Event) => {
      const next = (event.currentTarget as HTMLInputElement).value;
      setDraft(next);
      props.onCommit(next);
    },
  };
  return props.multiline ? (
    <textarea rows={props.code ? 10 : 4} class={props.code ? 'code' : ''} spellcheck={!props.code} {...common} />
  ) : (
    <input {...common} />
  );
}

export function AssetField({
  id,
  label,
  value,
  onChange,
}: {
  id: string;
  label: preact.JSX.Element;
  value: string;
  onChange: (value: unknown) => void;
}) {
  const [busy, setBusy] = useState(false);
  const [picking, setPicking] = useState(false);
  const assets = Object.entries(theme.value?.assets ?? {}).filter(([, asset]) => asset.type !== 'font');
  return (
    <div class="field">
      {label}
      <div class="asset-grid" role="radiogroup" aria-labelledby={id}>
        <button
          class={`asset-tile none ${value === '' ? 'active' : ''}`}
          role="radio"
          aria-checked={value === ''}
          onClick={() => onChange('')}
        >
          None
        </button>
        {assets.map(([assetId, asset]) => {
          const url = assetPreviewUrl(asset);
          return (
            <button
              key={assetId}
              class={`asset-tile ${value === `asset:${assetId}` ? 'active' : ''}`}
              role="radio"
              aria-checked={value === `asset:${assetId}`}
              title={asset.alt || assetId}
              onClick={() => onChange(`asset:${assetId}`)}
            >
              {url ? <img src={url} alt={asset.alt || assetId} /> : <span>{asset.alt || assetId}</span>}
            </button>
          );
        })}
        <button
          class={`asset-tile upload ${picking ? 'active' : ''}`}
          aria-expanded={picking}
          onClick={() => setPicking(!picking)}
        >
          Demo pictures
        </button>
        <label class={`asset-tile upload ${busy ? 'busy' : ''}`}>
          {busy ? 'Uploading…' : '+ Upload'}
          <input
            id={id}
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml"
            hidden
            onChange={async (event) => {
              const file = event.currentTarget.files?.[0];
              if (!file) return;
              setBusy(true);
              try {
                onChange(await uploadAsset(file, file.name.replace(/\.[^.]+$/, '')));
              } catch (error) {
                reportError(error);
              } finally {
                setBusy(false);
              }
            }}
          />
        </label>
      </div>
      {picking && (
        <DemoPicker
          onPick={async (picture) => {
            const reference = await addDemoPicture(picture);
            if (reference) {
              onChange(reference);
              setPicking(false);
            }
          }}
        />
      )}
    </div>
  );
}

let demoLibrary: Promise<DemoImage[]> | null = null;

/** The bundled demo photo library, filterable by topic. */
function DemoPicker({ onPick }: { onPick: (picture: DemoImage) => void }) {
  const [pictures, setPictures] = useState<DemoImage[]>([]);
  const [tag, setTag] = useState('');
  useEffect(() => {
    demoLibrary ??= api.demoImages().then((data) => data.images);
    demoLibrary.then(setPictures, (error) => {
      demoLibrary = null;
      reportError(error);
    });
  }, []);
  const tags = [...new Set(pictures.flatMap((picture) => picture.tags))].sort();
  const shown = tag ? pictures.filter((picture) => picture.tags.includes(tag)) : pictures;
  return (
    <div class="demo-picker" role="group" aria-label="Demo pictures">
      <select aria-label="Topic" value={tag} onChange={(event) => setTag(event.currentTarget.value)}>
        <option value="">All topics</option>
        {tags.map((item) => (
          <option key={item} value={item}>
            {item}
          </option>
        ))}
      </select>
      <div class="asset-grid">
        {shown.map((picture) => (
          <button
            key={picture.file}
            class="asset-tile"
            title={picture.label}
            aria-label={`Use demo picture: ${picture.label}`}
            onClick={() => onPick(picture)}
          >
            <img src={picture.url} alt="" loading="lazy" />
          </button>
        ))}
      </div>
      <p class="hint">Free stock photos bundled with the studio. Exports include only the pictures you use.</p>
    </div>
  );
}
