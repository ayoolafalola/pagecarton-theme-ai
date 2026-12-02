import { useEffect, useMemo, useState } from 'preact/hooks';
import { api } from '../api';
import { applyOperations, dialog, pageId, reportError, theme, themeId } from '../store';
import type { NavigationCatalog, NavigationPreset, NavigationSettings, NavItem, Operation } from '../types';
import { Dialog } from './Dialog';

let catalogRequest: Promise<NavigationCatalog> | null = null;

/** Header design (presets, layout, colors, link style, button, mobile menu) and the navigation links. */
export function NavigationDialog() {
  const current = theme.value!;
  const [catalog, setCatalog] = useState<NavigationCatalog | null>(null);
  const [style, setStyle] = useState<NavigationSettings | null>(null);
  const [links, setLinks] = useState<NavItem[]>(structuredClone(current.navigation));
  const [dynamicMenu, setDynamicMenu] = useState<boolean>(current.settings?.navigation?.dynamic_menu ?? true);
  const [menuName, setMenuName] = useState<string>(current.settings?.navigation?.menu_name ?? '');
  const [preview, setPreview] = useState('');
  const [busy, setBusy] = useState(false);
  const close = () => (dialog.value = null);

  useEffect(() => {
    catalogRequest ??= api.navigationStyles();
    catalogRequest.then(
      (data) => {
        setCatalog(data);
        const stored = (current.design?.navigation ?? {}) as Partial<NavigationSettings>;
        setStyle({ ...data.defaults, ...stored, cta: { ...data.defaults.cta, ...(stored.cta ?? {}) } });
      },
      (error) => {
        catalogRequest = null;
        reportError(error);
      },
    );
  }, []);

  const operations = useMemo<Operation[]>(
    () =>
      style
        ? [
            { op: 'update', target: 'design.navigation', value: style },
            { op: 'update', target: 'navigation.all', value: links.filter((item) => item.label.trim()) },
          ]
        : [],
    [style, links],
  );

  // Live preview of the current page with these settings, refreshed shortly after each change.
  useEffect(() => {
    if (!style) return;
    const timer = setTimeout(() => {
      api.designPreview(themeId.value, operations, pageId.value).then(
        // A srcdoc frame resolves site-relative image paths against this base.
        (html) => setPreview(html.replace('<head>', `<head><base href="${location.origin}/">`)),
        () => undefined,
      );
    }, 250);
    return () => clearTimeout(timer);
  }, [operations]);

  const choosePreset = (preset: NavigationPreset) =>
    setStyle((previous) => ({
      preset: preset.id,
      layout: preset.layout,
      background: preset.background,
      link_style: preset.link_style,
      sticky: preset.sticky,
      mobile: preset.mobile,
      // A button the user already set is kept; otherwise take the preset's suggestion.
      cta: previous?.cta.text.trim() ? previous.cta : (preset.cta ?? { text: '', url: '' }),
    }));
  const set = (patch: Partial<NavigationSettings>) =>
    setStyle((previous) => (previous ? { ...previous, ...patch, preset: '' } : previous));

  const save = async () => {
    setBusy(true);
    try {
      const all: Operation[] = [
        ...operations,
        { op: 'update', target: 'settings.navigation.dynamic_menu', value: dynamicMenu },
        { op: 'update', target: 'settings.navigation.menu_name', value: menuName.trim() },
      ];
      if (await applyOperations(all, 'Updated navigation')) close();
    } finally {
      setBusy(false);
    }
  };

  const pagePaths = current.pages.map((item) => item.path);
  return (
    <Dialog
      title="Navigation"
      wide
      onClose={close}
      footer={
        <>
          <button class="ghost" onClick={close}>
            Cancel
          </button>
          <button class="primary" disabled={busy || !style} onClick={save}>
            {busy ? 'Saving…' : 'Save'}
          </button>
        </>
      }
    >
      {!catalog || !style ? (
        <p class="muted">Loading navigation styles…</p>
      ) : (
        <>
          <div class="nav-preview">
            {preview ? (
              <iframe title="Navigation preview" srcDoc={preview} tabIndex={-1} />
            ) : (
              <p class="muted">Preparing preview…</p>
            )}
          </div>
          <fieldset class="field group">
            <legend>Presets</legend>
            <div class="nav-presets" role="radiogroup" aria-label="Navigation presets">
              {catalog.presets.map((preset) => (
                <button
                  key={preset.id}
                  role="radio"
                  aria-checked={style.preset === preset.id}
                  class={`nav-preset ${style.preset === preset.id ? 'active' : ''}`}
                  onClick={() => choosePreset(preset)}
                >
                  <span
                    class={`nav-thumb layout-${preset.layout} bg-${preset.background} links-${preset.link_style}`}
                    aria-hidden="true"
                  >
                    <b class="logo" />
                    <span class="links">
                      <i />
                      <i />
                      <i />
                    </span>
                    {preset.cta && <b class="cta" />}
                    <span class="burger">
                      <i />
                      <i />
                      <i />
                    </span>
                  </span>
                  <strong>{preset.name}</strong>
                  <span>{preset.description}</span>
                </button>
              ))}
            </div>
          </fieldset>
          <div class="grid-2">
            <Choice
              id="nav-layout"
              label="Layout"
              value={style.layout}
              options={catalog.layouts}
              onChange={(layout) => set({ layout })}
            />
            <Choice
              id="nav-background"
              label="Background"
              value={style.background}
              options={catalog.backgrounds}
              onChange={(background) => set({ background })}
            />
            <Choice
              id="nav-links"
              label="Link style"
              value={style.link_style}
              options={catalog.link_styles}
              onChange={(link_style) => set({ link_style })}
            />
            <Choice
              id="nav-mobile"
              label="On phones"
              value={style.mobile}
              options={catalog.mobile}
              onChange={(mobile) => set({ mobile })}
            />
          </div>
          <div class="field checkbox">
            <input
              id="nav-sticky"
              type="checkbox"
              checked={style.sticky}
              onChange={(event) => set({ sticky: event.currentTarget.checked })}
            />
            <label for="nav-sticky">Keep the header visible while scrolling</label>
          </div>
          <fieldset class="field group">
            <legend>Header button</legend>
            <div class="grid-2">
              <div class="field">
                <label for="nav-cta-text">Text</label>
                <input
                  id="nav-cta-text"
                  placeholder="Leave blank for no button"
                  value={style.cta.text}
                  onInput={(event) => set({ cta: { ...style.cta, text: event.currentTarget.value } })}
                />
              </div>
              <div class="field">
                <label for="nav-cta-url">Link</label>
                <input
                  id="nav-cta-url"
                  placeholder="/contact"
                  list="page-paths"
                  value={style.cta.url}
                  onInput={(event) => set({ cta: { ...style.cta, url: event.currentTarget.value } })}
                />
              </div>
            </div>
          </fieldset>
        </>
      )}
      <fieldset class="field group">
        <legend>Links</legend>
        <datalist id="page-paths">
          {pagePaths.map((path) => (
            <option key={path} value={path} />
          ))}
        </datalist>
        {links.map((item, index) => (
          <div class="row-editor" key={index}>
            <input
              aria-label="Link label"
              placeholder="Label"
              value={item.label}
              onInput={(event) =>
                setLinks(
                  links.map((other, i) => (i === index ? { ...other, label: event.currentTarget.value } : other)),
                )
              }
            />
            <input
              aria-label="Link path"
              placeholder="/about"
              list="page-paths"
              value={item.path}
              onInput={(event) =>
                setLinks(links.map((other, i) => (i === index ? { ...other, path: event.currentTarget.value } : other)))
              }
            />
            <button
              class="icon"
              aria-label="Move link up"
              disabled={index === 0}
              onClick={() => setLinks(swap(links, index, index - 1))}
            >
              ↑
            </button>
            <button class="icon" aria-label="Remove link" onClick={() => setLinks(links.filter((_, i) => i !== index))}>
              ×
            </button>
          </div>
        ))}
        <button class="ghost small" onClick={() => setLinks([...links, { label: '', path: '' }])}>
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
    </Dialog>
  );
}

function Choice(props: {
  id: string;
  label: string;
  value: string;
  options: { value: string; label: string }[];
  onChange: (value: string) => void;
}) {
  return (
    <div class="field">
      <label for={props.id}>{props.label}</label>
      <select id={props.id} value={props.value} onChange={(event) => props.onChange(event.currentTarget.value)}>
        {props.options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </div>
  );
}

function swap<T>(items: T[], a: number, b: number): T[] {
  const copy = [...items];
  [copy[a], copy[b]] = [copy[b], copy[a]];
  return copy;
}
