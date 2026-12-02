import { useEffect } from 'preact/hooks';
import {
  dialog,
  flushEdits,
  panels,
  redo,
  removeSection,
  selectedId,
  session,
  startSession,
  theme,
  togglePanel,
  undo,
  reportError,
} from '../store';
import { AIDock } from './AIDock';
import { BrandDialog } from './BrandDialog';
import { NavigationDialog } from './NavigationDialog';
import { Canvas } from './Canvas';
import { CommandPalette } from './CommandPalette';
import { ConflictBanner } from './ConflictBanner';
import { CreateTheme } from './CreateTheme';
import { DeleteTheme } from './DeleteTheme';
import { Inspector } from './Inspector';
import { LeftRail } from './LeftRail';
import { Login } from './Login';
import { LogsDialog } from './LogsDialog';
import { SectionGallery } from './SectionGallery';
import { Timeline } from './Timeline';
import { Toasts } from './Toasts';
import { TopBar } from './TopBar';

const isTyping = (target: EventTarget | null) =>
  target instanceof HTMLElement &&
  (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName));

export function App() {
  useEffect(() => {
    startSession().catch(reportError);
    const onKey = (event: KeyboardEvent) => {
      const mod = event.metaKey || event.ctrlKey;
      if (mod && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        dialog.value = dialog.value === 'palette' ? null : 'palette';
        return;
      }
      if (dialog.value || isTyping(event.target) || !theme.value) return;
      if (mod && (event.key === '[' || event.key === ']' || event.key === '\\')) {
        event.preventDefault();
        togglePanel(event.key === '[' ? 'left' : event.key === ']' ? 'right' : 'both');
        return;
      }
      if (mod && event.key.toLowerCase() === 'z') {
        event.preventDefault();
        void (event.shiftKey ? redo() : undo());
      } else if ((event.key === 'Delete' || event.key === 'Backspace') && selectedId.value) {
        event.preventDefault();
        void removeSection(selectedId.value);
      } else if (event.key === 'Escape') {
        selectedId.value = '';
      }
    };
    const beforeUnload = () => void flushEdits();
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', beforeUnload);
    return () => {
      window.removeEventListener('keydown', onKey);
      window.removeEventListener('beforeunload', beforeUnload);
    };
  }, []);

  if (!session.value) return <div class="center-screen muted">Loading…</div>;
  if (!session.value.authenticated) return <Login passwordRequired={session.value.password_required} />;

  return (
    <div class="studio">
      <TopBar />
      <ConflictBanner />
      {theme.value ? (
        <div class={`workspace ${panels.value.left ? '' : 'no-left'} ${panels.value.right ? '' : 'no-right'}`}>
          {panels.value.left && <LeftRail />}
          <Canvas />
          {panels.value.right && (
            <aside class="right-panel" aria-label="Properties">
              <Inspector />
              <AIDock />
            </aside>
          )}
        </div>
      ) : (
        <div class="empty-state">
          <h2>Build your first PageCarton theme</h2>
          <p>Start from a ready-made design, describe your site to AI, or begin with blank pages.</p>
          <button class="primary" onClick={() => (dialog.value = 'create')}>
            Create a theme
          </button>
        </div>
      )}
      {dialog.value === 'create' && <CreateTheme />}
      {dialog.value === 'sections' && <SectionGallery />}
      {dialog.value === 'brand' && <BrandDialog />}
      {dialog.value === 'navigation' && <NavigationDialog />}
      {dialog.value === 'logs' && <LogsDialog />}
      {dialog.value === 'timeline' && <Timeline />}
      {dialog.value === 'palette' && <CommandPalette />}
      {dialog.value === 'delete' && <DeleteTheme />}
      <Toasts />
    </div>
  );
}
