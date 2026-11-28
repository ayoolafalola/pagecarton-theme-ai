import { useState } from 'preact/hooks';
import { applyOperations, dialog, reportError, theme, uploadAsset } from '../store';
import type { NavItem, Operation } from '../types';
import { Dialog } from './Dialog';

type Column = { title: string; content: string };

/** Logo, favicon, navigation links, the PageCarton menu, and footer text and columns. */
export function BrandDialog() {
  const current = theme.value!;
  const [nav, setNav] = useState<NavItem[]>(structuredClone(current.navigation));
  const [dynamicMenu, setDynamicMenu] = useState<boolean>(current.settings?.navigation?.dynamic_menu ?? true);
  const [menuName, setMenuName] = useState<string>(current.settings?.navigation?.menu_name ?? '');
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
        { op: 'update', target: 'navigation.all', value: nav.filter((item) => item.label.trim()) },
        { op: 'update', target: 'settings.navigation.dynamic_menu', value: dynamicMenu },
        { op: 'update', target: 'settings.navigation.menu_name', value: menuName.trim() },
        { op: 'update', target: 'settings.footer.text', value: footerText },
        { op: 'update', target: 'settings.footer.columns', value: columns.filter((column) => column.title.trim()) },
      );
      if (await applyOperations(operations, 'Updated brand, menus and footer')) close();
    } catch (error) {
      reportError(error);
    } finally {
      setBusy(false);
    }
  };

  const pagePaths = current.pages.map((item) => item.path);
  return (
    <Dialog
      title="Brand, menus & footer"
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
      <fieldset class="field group">
        <legend>Navigation links</legend>
        <datalist id="page-paths">
          {pagePaths.map((path) => (
            <option key={path} value={path} />
          ))}
        </datalist>
        {nav.map((item, index) => (
          <div class="row-editor" key={index}>
            <input
              aria-label="Link label"
              placeholder="Label"
              value={item.label}
              onInput={(event) =>
                setNav(nav.map((other, i) => (i === index ? { ...other, label: event.currentTarget.value } : other)))
              }
            />
            <input
              aria-label="Link path"
              placeholder="/about"
              list="page-paths"
              value={item.path}
              onInput={(event) =>
                setNav(nav.map((other, i) => (i === index ? { ...other, path: event.currentTarget.value } : other)))
              }
            />
            <button
              class="icon"
              aria-label="Move link up"
              disabled={index === 0}
              onClick={() => setNav(swap(nav, index, index - 1))}
            >
              ↑
            </button>
            <button class="icon" aria-label="Remove link" onClick={() => setNav(nav.filter((_, i) => i !== index))}>
              ×
            </button>
          </div>
        ))}
        <button class="ghost small" onClick={() => setNav([...nav, { label: '', path: '' }])}>
          + Add link
        </button>
        <div class="field checkbox">
          <input
            id="dynamic-menu"
            type="checkbox"
            checked={dynamicMenu}
            onChange={(event) => setDynamicMenu(event.currentTarget.checked)}
          />
          <label for="dynamic-menu">Let PageCarton administrators add more menu links</label>
        </div>
        {dynamicMenu && (
          <div class="field">
            <label for="menu-name">PageCarton menu name (optional)</label>
            <input
              id="menu-name"
              placeholder="Leave blank for the default menu"
              value={menuName}
              onInput={(event) => setMenuName(event.currentTarget.value)}
            />
          </div>
        )}
      </fieldset>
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

function swap<T>(items: T[], a: number, b: number): T[] {
  const copy = [...items];
  [copy[a], copy[b]] = [copy[b], copy[a]];
  return copy;
}
