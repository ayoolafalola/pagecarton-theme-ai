import { useEffect, useState } from 'preact/hooks';
import { api, urls } from '../api';
import { canvasSource, dialog, flushEdits, pageId, reportError, setTheme, themeId, toast, version } from '../store';
import type { HistoryEntry } from '../types';
import { Dialog } from './Dialog';

const SOURCES: Record<string, string> = {
  create: 'Created',
  template: 'Template',
  ai: 'AI',
  user: 'You',
  restore: 'Restore',
  import: 'Imported',
};

function describe(entry: HistoryEntry): string {
  const meta = entry.meta ?? {};
  if (meta.source === 'restore') return `Restored version ${meta.restored_version}`;
  if (meta.source === 'ai' && meta.instruction) return `“${String(meta.instruction).split('\n')[0]}”`;
  if (meta.summary) return String(meta.summary);
  if (entry.version === 1) return 'First version';
  const count = entry.operations?.length ?? 0;
  return `${count} change${count === 1 ? '' : 's'}`;
}

/** Every version newest first, with who or what made it; view any version or restore it. */
export function Timeline() {
  const [history, setHistory] = useState<HistoryEntry[] | null>(null);
  useEffect(() => {
    api.history(themeId.value).then((data) => setHistory([...data.history].reverse()), reportError);
  }, [version.value]);
  return (
    <Dialog title="Version history" onClose={() => (dialog.value = null)}>
      {history === null && <p class="muted">Loading…</p>}
      <ol class="timeline">
        {history?.map((entry) => (
          <li key={entry.version} class={entry.current ? 'current' : ''}>
            <div class="when">
              <strong>Version {entry.version}</strong>
              <span class={`badge ${entry.meta?.source ?? 'user'}`}>
                {SOURCES[entry.meta?.source ?? 'user'] ?? entry.meta?.source}
              </span>
              {entry.current && <span class="badge current">Current</span>}
            </div>
            <p>{describe(entry)}</p>
            {entry.created_at && <span class="muted small">{new Date(entry.created_at).toLocaleString()}</span>}
            <div class="row">
              <button
                class="ghost small"
                onClick={() => {
                  canvasSource.value = {
                    kind: 'url',
                    url: urls.versionPreview(themeId.value, entry.version, pageId.value),
                    label: `Viewing version ${entry.version}. It is not the current version.`,
                  };
                  dialog.value = null;
                }}
              >
                View
              </button>
              {!entry.current && (
                <button
                  class="ghost small"
                  onClick={async () => {
                    try {
                      await flushEdits();
                      setTheme(await api.restore(themeId.value, entry.version, version.value));
                      toast(`Restored version ${entry.version} as a new version.`);
                      dialog.value = null;
                    } catch (error) {
                      reportError(error);
                    }
                  }}
                >
                  Restore
                </button>
              )}
            </div>
          </li>
        ))}
      </ol>
    </Dialog>
  );
}
