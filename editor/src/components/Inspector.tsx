import { useState } from 'preact/hooks';
import {
  components,
  duplicateSection,
  moveSection,
  pageId,
  queueEdit,
  removeSection,
  selected,
  selectedId,
} from '../store';
import type { FieldSpec, Section } from '../types';
import { FieldInput } from './FieldInput';
import { SiteDesign } from './SiteDesign';

function read(section: Section, key: string): unknown {
  if (key === '@variant') return section.variant ?? '';
  return key
    .split('.')
    .reduce<unknown>(
      (value, part) => (value && typeof value === 'object' ? (value as Record<string, unknown>)[part] : undefined),
      section.props,
    );
}

function target(section: Section, key: string): string {
  return key === '@variant' ? `${pageId.value}.${section.id}.variant` : `${pageId.value}.${section.id}.props.${key}`;
}

/** Right panel: the selected section's fields (Content / Style), or the site design when nothing is selected. */
export function Inspector() {
  const [tab, setTab] = useState<'content' | 'style'>('content');
  const section = selected.value;
  if (!section) return <SiteDesign />;
  const spec = components.value[section.type];
  const fields = (spec?.fields ?? []).filter((field: FieldSpec) => field.group === tab);
  return (
    <section class="inspector" aria-label={`${spec?.label ?? section.type} settings`}>
      <header class="panel-header">
        <div>
          <h3>{spec?.label ?? section.type}</h3>
          <span class="muted small">{section.id}</span>
        </div>
        <button class="icon" aria-label="Close section settings" onClick={() => (selectedId.value = '')}>
          ×
        </button>
      </header>
      <div class="tabs" role="tablist">
        {(['content', 'style'] as const).map((name) => (
          <button
            key={name}
            role="tab"
            aria-selected={tab === name}
            class={tab === name ? 'active' : ''}
            onClick={() => setTab(name)}
          >
            {name === 'content' ? 'Content' : 'Style'}
          </button>
        ))}
      </div>
      <div class="fields" key={`${section.id}-${tab}`}>
        {fields.map((field) => (
          <FieldInput
            key={field.key}
            field={field}
            value={read(section, field.key)}
            postType={section.type === 'collection' ? String(section.props.post_type ?? '') : section.type}
            onChange={(value) => queueEdit({ op: 'update', target: target(section, field.key), value })}
          />
        ))}
      </div>
      <footer class="section-actions">
        <button class="ghost small" onClick={() => void moveSection(section.id, 'up')}>
          Move up
        </button>
        <button class="ghost small" onClick={() => void moveSection(section.id, 'down')}>
          Move down
        </button>
        <button class="ghost small" onClick={() => void duplicateSection(section.id)}>
          Duplicate
        </button>
        <button class="ghost small danger" onClick={() => void removeSection(section.id)}>
          Delete
        </button>
      </footer>
    </section>
  );
}
