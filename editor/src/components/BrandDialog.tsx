import { useState } from 'preact/hooks';
import { applyOperations, dialog, reportError, theme, uploadAsset } from '../store';
import type { Operation } from '../types';
import { Dialog } from './Dialog';

type Column = { title: string; content: string };

/** Logo, favicon, and footer text and columns. Navigation has its own dialog. */
export function BrandDialog() {
  const current = theme.value!;
  const [footerText, setFooterText] = useState<string>(current.settings?.footer?.text ?? '');
  const [columns, setColumns] = useState<Column[]>(structuredClone(current.settings?.footer?.columns ?? []));
  const [logo, setLogo] = useState<File | null>(null);
  const [favicon, setFavicon] = useState<File | null>(null);
  const [busy, setBusy] = useState(false);
  const close = () => (dialog.value = null);

  const save = async () => {
    setBusy(true);
    try {
      const operations: Operation[] = [];
      if (logo) operations.push({ op: 'update', target: 'design.brand.logo', value: await uploadAsset(logo, 'Logo') });
      if (favicon)
        operations.push({ op: 'update', target: 'design.brand.favicon', value: await uploadAsset(favicon, 'Favicon') });
      operations.push(
        { op: 'update', target: 'settings.footer.text', value: footerText },
        { op: 'update', target: 'settings.footer.columns', value: columns.filter((column) => column.title.trim()) },
      );
      if (await applyOperations(operations, 'Updated brand and footer')) close();
    } catch (error) {
      reportError(error);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Dialog
      title="Brand & footer"
      wide
      onClose={close}
      footer={
        <>
          <button class="ghost" onClick={close}>
            Cancel
          </button>
          <button class="primary" disabled={busy} onClick={save}>
            {busy ? 'Saving…' : 'Save'}
          </button>
        </>
      }
    >
      <div class="grid-2">
        <div class="field">
          <label for="brand-logo">Logo</label>
          <input
            id="brand-logo"
            type="file"
            accept="image/*"
            onChange={(event) => setLogo(event.currentTarget.files?.[0] ?? null)}
          />
        </div>
        <div class="field">
          <label for="brand-favicon">Favicon</label>
          <input
            id="brand-favicon"
            type="file"
            accept="image/*"
            onChange={(event) => setFavicon(event.currentTarget.files?.[0] ?? null)}
          />
        </div>
      </div>
      <p class="hint">
        Links and the header design are in{' '}
        <button class="link" onClick={() => (dialog.value = 'navigation')}>
          Navigation
        </button>
        .
      </p>
      <fieldset class="field group">
        <legend>Footer</legend>
        <label for="footer-text">Footer text</label>
        <input id="footer-text" value={footerText} onInput={(event) => setFooterText(event.currentTarget.value)} />
        {columns.map((column, index) => (
          <div class="row-editor" key={index}>
            <input
              aria-label="Column title"
              placeholder="Title"
              value={column.title}
              onInput={(event) =>
                setColumns(
                  columns.map((other, i) => (i === index ? { ...other, title: event.currentTarget.value } : other)),
                )
              }
            />
            <input
              aria-label="Column text"
              placeholder="Text"
              value={column.content}
              onInput={(event) =>
                setColumns(
                  columns.map((other, i) => (i === index ? { ...other, content: event.currentTarget.value } : other)),
                )
              }
            />
            <button
              class="icon"
              aria-label="Remove column"
              onClick={() => setColumns(columns.filter((_, i) => i !== index))}
            >
              ×
            </button>
          </div>
        ))}
        <button class="ghost small" onClick={() => setColumns([...columns, { title: '', content: '' }])}>
          + Add footer column
        </button>
      </fieldset>
    </Dialog>
  );
}
