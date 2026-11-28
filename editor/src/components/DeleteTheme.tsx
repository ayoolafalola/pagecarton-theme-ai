import { useState } from 'preact/hooks';
import { api } from '../api';
import { dialog, openTheme, refreshThemes, reportError, theme, themeId, themes, toast } from '../store';
import { Dialog } from './Dialog';

/** Deleting needs the theme's name typed out, because it cannot be undone. */
export function DeleteTheme() {
  const name = String(theme.value?.site.name || themeId.value);
  const [typed, setTyped] = useState('');
  const [busy, setBusy] = useState(false);
  const close = () => (dialog.value = null);
  return (
    <Dialog
      title="Delete this theme?"
      onClose={close}
      footer={
        <>
          <button class="ghost" onClick={close}>
            Cancel
          </button>
          <button
            class="danger"
            disabled={typed !== name || busy}
            onClick={async () => {
              setBusy(true);
              try {
                await api.remove(themeId.value);
                localStorage.removeItem('pc-studio-theme');
                await refreshThemes();
                theme.value = null;
                themeId.value = '';
                close();
                toast(`Deleted ${name}.`);
                if (themes.value[0]) await openTheme(themes.value[0].id);
              } catch (error) {
                reportError(error);
              } finally {
                setBusy(false);
              }
            }}
          >
            Delete permanently
          </button>
        </>
      }
    >
      <p>
        This permanently removes <strong>{name}</strong> and its whole version history. It cannot be undone. Uploaded
        images are kept.
      </p>
      <div class="field">
        <label for="confirm-name">
          Type <strong>{name}</strong> to confirm
        </label>
        <input
          id="confirm-name"
          autocomplete="off"
          value={typed}
          onInput={(event) => setTyped(event.currentTarget.value)}
        />
      </div>
    </Dialog>
  );
}
