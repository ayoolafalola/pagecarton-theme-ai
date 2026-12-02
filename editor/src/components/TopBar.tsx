import { useState } from 'preact/hooks';
import { api, urls } from '../api';
import {
  canvasSource,
  device,
  dialog,
  openTheme,
  pageId,
  panels,
  previewMode,
  redo,
  reportError,
  saveState,
  selectPage,
  session,
  theme,
  themeId,
  themes,
  togglePanel,
  undo,
  version,
} from '../store';

const SAVE_LABELS = { idle: '', saving: 'Saving…', saved: 'All changes saved', error: 'Not saved' } as const;

export function TopBar() {
  const [menu, setMenu] = useState<'' | 'export' | 'more'>('');
  const current = theme.value;
  const toggle = (name: 'export' | 'more') => setMenu(menu === name ? '' : name);
  return (
    <header class="topbar">
      <div class="brand">Theme Studio</div>
      <select
        aria-label="Theme"
        value={themeId.value}
        onChange={(event) => openTheme(event.currentTarget.value).catch(reportError)}
      >
        {!themeId.value && <option value="">Select a theme</option>}
        {themes.value.map((item) => (
          <option key={item.id} value={item.id}>
            {item.site_name || item.name}
          </option>
        ))}
      </select>
      <button class="ghost" onClick={() => (dialog.value = 'create')}>
        + New
      </button>
      {current && (
        <>
          <button
            class={`icon panel-toggle ${panels.value.left ? 'active' : ''}`}
            title="Show or hide the pages & sections panel (⌘[)"
            aria-label="Pages and sections panel"
            aria-pressed={panels.value.left}
            onClick={() => togglePanel('left')}
          >
            ◧
          </button>
          <nav class="page-tabs" aria-label="Pages">
            {current.pages.map((item) => (
              <button
                key={item.id}
                class={item.id === pageId.value ? 'active' : ''}
                aria-current={item.id === pageId.value ? 'page' : undefined}
                onClick={() => selectPage(item.id)}
              >
                {item.title}
              </button>
            ))}
          </nav>
          <div class="spacer" />
          <span class={`save-state ${saveState.value}`} aria-live="polite">
            {SAVE_LABELS[saveState.value]}
          </span>
          <div class="segmented" role="group" aria-label="Device">
            {(['desktop', 'tablet', 'phone'] as const).map((item) => (
              <button
                key={item}
                class={device.value === item ? 'active' : ''}
                aria-pressed={device.value === item}
                onClick={() => (device.value = item)}
              >
                {item[0].toUpperCase() + item.slice(1)}
              </button>
            ))}
          </div>
          <button
            class={`ghost ${previewMode.value === 'html' ? 'active' : ''}`}
            aria-pressed={previewMode.value === 'html'}
            title="Preview the standalone HTML5 export"
            onClick={() => {
              previewMode.value = previewMode.value === 'html' ? 'editor' : 'html';
              canvasSource.value = { kind: 'theme' };
            }}
          >
            HTML5 view
          </button>
          <button
            class={`icon panel-toggle ${panels.value.right ? 'active' : ''}`}
            title="Show or hide the properties & AI panel (⌘])"
            aria-label="Properties and AI panel"
            aria-pressed={panels.value.right}
            onClick={() => togglePanel('right')}
          >
            ◨
          </button>
          <button class="icon" title="Undo (⌘Z)" aria-label="Undo" onClick={() => void undo()}>
            ↶
          </button>
          <button class="icon" title="Redo (⇧⌘Z)" aria-label="Redo" onClick={() => void redo()}>
            ↷
          </button>
          <button class="ghost" onClick={() => (dialog.value = 'timeline')}>
            Version {version.value}
          </button>
          <div class="menu-wrap">
            <button
              class="primary"
              aria-haspopup="menu"
              aria-expanded={menu === 'export'}
              onClick={() => toggle('export')}
            >
              Export
            </button>
            {menu === 'export' && (
              <div class="menu" role="menu" onClick={() => setMenu('')}>
                <a role="menuitem" href={urls.export(themeId.value)}>
                  PageCarton theme (.zip)
                </a>
                <a role="menuitem" href={urls.htmlExport(themeId.value)}>
                  Standalone HTML5 site (.zip)
                </a>
              </div>
            )}
          </div>
        </>
      )}
      <div class="menu-wrap">
        <button
          class="icon"
          aria-label="More"
          aria-haspopup="menu"
          aria-expanded={menu === 'more'}
          onClick={() => toggle('more')}
        >
          ⋯
        </button>
        {menu === 'more' && (
          <div class="menu right" role="menu" onClick={() => setMenu('')}>
            {current && (
              <button role="menuitem" onClick={() => (dialog.value = 'navigation')}>
                Navigation & header
              </button>
            )}
            {current && (
              <button role="menuitem" onClick={() => (dialog.value = 'brand')}>
                Brand & footer
              </button>
            )}
            <button role="menuitem" onClick={() => (dialog.value = 'logs')}>
              AI request log
            </button>
            <button role="menuitem" onClick={() => (dialog.value = 'palette')}>
              Command palette <kbd>⌘K</kbd>
            </button>
            {session.value?.password_required && (
              <button role="menuitem" onClick={() => api.logout().then(() => location.reload())}>
                Log out
              </button>
            )}
            {current && (
              <button role="menuitem" class="danger" onClick={() => (dialog.value = 'delete')}>
                Delete this theme…
              </button>
            )}
          </div>
        )}
      </div>
    </header>
  );
}
