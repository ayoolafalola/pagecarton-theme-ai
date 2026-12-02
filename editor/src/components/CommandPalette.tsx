import { useMemo, useState } from 'preact/hooks';
import { urls } from '../api';
import {
  device,
  dialog,
  openTheme,
  previewMode,
  redo,
  reportError,
  selectPage,
  theme,
  themeId,
  themes,
  togglePanel,
  undo,
} from '../store';

interface Command {
  label: string;
  hint?: string;
  run: () => void;
}

/** ⌘K: jump to any page, theme or action by typing. */
export function CommandPalette() {
  const [query, setQuery] = useState('');
  const [active, setActive] = useState(0);
  const commands = useMemo<Command[]>(() => {
    const list: Command[] = [
      { label: 'New theme…', run: () => (dialog.value = 'create') },
      { label: 'AI request log', run: () => (dialog.value = 'logs') },
    ];
    if (theme.value) {
      list.push(
        { label: 'Add section…', run: () => (dialog.value = 'sections') },
        { label: 'Undo', hint: '⌘Z', run: () => void undo() },
        { label: 'Redo', hint: '⇧⌘Z', run: () => void redo() },
        { label: 'Version history', run: () => (dialog.value = 'timeline') },
        { label: 'Show or hide the left panel', hint: '⌘[', run: () => togglePanel('left') },
        { label: 'Show or hide the right panel', hint: '⌘]', run: () => togglePanel('right') },
        { label: 'Focus on the canvas (hide both panels)', hint: '⌘\\', run: () => togglePanel('both') },
        { label: 'Navigation & header', run: () => (dialog.value = 'navigation') },
        { label: 'Brand & footer', run: () => (dialog.value = 'brand') },
        {
          label: 'Toggle HTML5 view',
          run: () => (previewMode.value = previewMode.value === 'html' ? 'editor' : 'html'),
        },
        { label: 'Preview on phone', run: () => (device.value = 'phone') },
        { label: 'Preview on tablet', run: () => (device.value = 'tablet') },
        { label: 'Preview on desktop', run: () => (device.value = 'desktop') },
        { label: 'Export PageCarton theme', run: () => window.location.assign(urls.export(themeId.value)) },
        { label: 'Export HTML5 site', run: () => window.location.assign(urls.htmlExport(themeId.value)) },
        ...theme.value.pages.map((item) => ({ label: `Go to page: ${item.title}`, run: () => selectPage(item.id) })),
      );
    }
    list.push(
      ...themes.value
        .filter((item) => item.id !== themeId.value)
        .map((item) => ({
          label: `Open theme: ${item.site_name || item.name}`,
          run: () => void openTheme(item.id).catch(reportError),
        })),
    );
    return list;
  }, []);
  const needle = query.trim().toLowerCase();
  const matches = commands.filter((command) => command.label.toLowerCase().includes(needle));
  const run = (command?: Command) => {
    if (!command) return;
    dialog.value = null;
    command.run();
  };
  return (
    <div
      class="backdrop palette-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && (dialog.value = null)}
    >
      <div class="palette" role="dialog" aria-modal="true" aria-label="Command palette">
        <input
          autofocus
          role="combobox"
          aria-expanded="true"
          aria-controls="palette-list"
          aria-activedescendant={`command-${active}`}
          placeholder="Type a command or page name…"
          value={query}
          onInput={(event) => {
            setQuery(event.currentTarget.value);
            setActive(0);
          }}
          onKeyDown={(event) => {
            if (event.key === 'ArrowDown') setActive(Math.min(active + 1, matches.length - 1));
            else if (event.key === 'ArrowUp') setActive(Math.max(active - 1, 0));
            else if (event.key === 'Enter') run(matches[active]);
            else if (event.key === 'Escape') dialog.value = null;
            else return;
            event.preventDefault();
          }}
        />
        <ul id="palette-list" role="listbox">
          {matches.map((command, index) => (
            <li
              key={command.label}
              id={`command-${index}`}
              role="option"
              aria-selected={index === active}
              class={index === active ? 'active' : ''}
              onMouseEnter={() => setActive(index)}
              onClick={() => run(command)}
            >
              {command.label}
              {command.hint && <kbd>{command.hint}</kbd>}
            </li>
          ))}
          {matches.length === 0 && <li class="muted">No matching commands</li>}
        </ul>
      </div>
    </div>
  );
}
