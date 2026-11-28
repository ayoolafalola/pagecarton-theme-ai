import { conflict, reloadTheme, reportError } from '../store';

export function ConflictBanner() {
  if (!conflict.value) return null;
  return (
    <div class="banner warning" role="alert">
      This theme was changed somewhere else (another tab or an AI proposal). Your last change was not saved.
      <button class="primary small" onClick={() => reloadTheme().catch(reportError)}>
        Load the latest version
      </button>
    </div>
  );
}
