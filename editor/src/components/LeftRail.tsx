import { useState } from 'preact/hooks';
import {
  applyOperations,
  components,
  dialog,
  moveSectionAfter,
  page,
  pageId,
  selectedId,
  theme,
  toast,
} from '../store';
import { storePageOperations } from '../templates';

export function LeftRail() {
  const [dragging, setDragging] = useState('');
  const [over, setOver] = useState('');
  const current = page.value;
  if (!current) return null;
  const sections = current.sections;
  const drop = (targetIndex: number) => {
    const after = targetIndex === 0 ? '__first__' : sections[targetIndex - 1].id;
    if (dragging && after !== dragging) void moveSectionAfter(dragging, after);
    setDragging('');
    setOver('');
  };
  return (
    <aside class="left-rail" aria-label="Page structure">
      <div class="rail-header">
        <h3>{current.title}</h3>
        <span class="muted small">{current.path}</span>
      </div>
      <ol class="section-list">
        {sections.map((section, index) => (
          <li
            key={section.id}
            draggable
            class={`${section.id === selectedId.value ? 'selected' : ''} ${over === section.id ? 'drop-target' : ''} ${dragging === section.id ? 'dragging' : ''}`}
            onDragStart={(event) => {
              setDragging(section.id);
              event.dataTransfer?.setData('text/plain', section.id);
            }}
            onDragOver={(event) => {
              event.preventDefault();
              setOver(section.id);
            }}
            onDragLeave={() => setOver('')}
            onDrop={(event) => {
              event.preventDefault();
              const from = sections.findIndex((item) => item.id === dragging);
              drop(from < index ? index + 1 : index);
            }}
            onDragEnd={() => {
              setDragging('');
              setOver('');
            }}
          >
            <button
              class="section-item"
              onClick={() => (selectedId.value = section.id)}
              aria-pressed={section.id === selectedId.value}
            >
              <span class="grip" aria-hidden="true">
                ⋮⋮
              </span>
              <span class="section-name">
                <strong>{components.value[section.type]?.label ?? section.type}</strong>
                <span>{String(section.props.heading ?? '') || section.id}</span>
              </span>
            </button>
          </li>
        ))}
      </ol>
      <button class="primary block" onClick={() => (dialog.value = 'sections')}>
        + Add section
      </button>
      <details class="rail-more">
        <summary>Pages</summary>
        <AddPage />
        <button
          class="ghost block"
          onClick={async () => {
            const operations = storePageOperations(theme.value!);
            if (await applyOperations(operations, 'Added store pages')) toast('Added Shop, Cart and Checkout pages.');
          }}
        >
          Add shop, cart & checkout pages
        </button>
      </details>
    </aside>
  );
}

function AddPage() {
  const [title, setTitle] = useState('');
  return (
    <form
      class="inline-form"
      onSubmit={async (event) => {
        event.preventDefault();
        const name = title.trim();
        if (!name) return;
        const id =
          name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '') || 'page';
        const ok = await applyOperations(
          [
            {
              op: 'add',
              target: `pages.${id}`,
              value: {
                id,
                path: `/${id}`,
                title: name,
                description: '',
                settings: {},
                sections: [
                  {
                    id: `${id}_hero`,
                    type: 'hero',
                    variant: 'centered',
                    props: { heading: name, description: `Learn more about ${name.toLowerCase()}.` },
                    children: [],
                  },
                ],
              },
            },
          ],
          `Added the ${name} page`,
        );
        if (ok) {
          setTitle('');
          pageId.value = id;
        }
      }}
    >
      <input
        aria-label="New page title"
        placeholder="New page title"
        value={title}
        onInput={(event) => setTitle(event.currentTarget.value)}
      />
      <button class="ghost">Add</button>
    </form>
  );
}
