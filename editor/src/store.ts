import { computed, signal } from '@preact/signals';
import { ApiError, api, setCsrfToken } from './api';
import type {
  Asset,
  ComponentSpec,
  DemoImage,
  Operation,
  Section,
  Session,
  StyleCatalog,
  ThemeState,
  ThemeSummary,
} from './types';

export type Dialog = null | 'create' | 'sections' | 'brand' | 'navigation' | 'logs' | 'timeline' | 'palette' | 'delete';
export type CanvasSource = { kind: 'theme' } | { kind: 'url'; url: string; label: string };

export const session = signal<Session | null>(null);
export const themes = signal<ThemeSummary[]>([]);
export const themeId = signal<string>('');
export const theme = signal<ThemeState | null>(null);
export const pageId = signal<string>('home');
export const selectedId = signal<string>('');
export const previewMode = signal<'editor' | 'html'>('editor');
export const device = signal<'desktop' | 'tablet' | 'phone'>('desktop');
export const canvasSource = signal<CanvasSource>({ kind: 'theme' });
/** Which side panels are showing; remembered in this browser. */
const storedPanels = (() => {
  try {
    return JSON.parse(localStorage.getItem('pc-panels') ?? '{}') as { left?: boolean; right?: boolean };
  } catch {
    return {};
  }
})();
export const panels = signal<{ left: boolean; right: boolean }>({
  left: storedPanels.left ?? true,
  right: storedPanels.right ?? true,
});
export function togglePanel(side: 'left' | 'right' | 'both'): void {
  const current = panels.value;
  const next =
    side === 'both'
      ? { left: !(current.left || current.right), right: !(current.left || current.right) }
      : { ...current, [side]: !current[side] };
  panels.value = next;
  try {
    localStorage.setItem('pc-panels', JSON.stringify(next));
  } catch {
    // Private browsing: the choice just isn't remembered.
  }
}
export const canvasKey = signal(0);
export const dialog = signal<Dialog>(null);
export const saveState = signal<'idle' | 'saving' | 'saved' | 'error'>('idle');
export const conflict = signal(false);
export const components = signal<Record<string, ComponentSpec>>({});
export const postTypes = signal<Record<string, string>>({});
export const styleCatalog = signal<StyleCatalog>({ styles: [], recommended: {} });
export const toasts = signal<
  { id: number; text: string; tone: 'info' | 'error'; action?: { label: string; run: () => void } }[]
>([]);

export const page = computed(
  () => theme.value?.pages.find((item) => item.id === pageId.value) ?? theme.value?.pages[0] ?? null,
);
export const selected = computed<Section | null>(
  () => page.value?.sections.find((section) => section.id === selectedId.value) ?? null,
);
export const version = computed(() => theme.value?.theme.version ?? 0);

let toastSeq = 0;
export function toast(
  text: string,
  tone: 'info' | 'error' = 'info',
  action?: { label: string; run: () => void },
): void {
  const id = ++toastSeq;
  toasts.value = [...toasts.value, { id, text, tone, action }];
  setTimeout(() => (toasts.value = toasts.value.filter((item) => item.id !== id)), action ? 8000 : 4500);
}

export function reportError(error: unknown): void {
  if (error instanceof ApiError && error.code === 'VERSION_CONFLICT') {
    conflict.value = true;
    return;
  }
  if (error instanceof ApiError && error.status === 401) {
    session.value = session.value ? { ...session.value, authenticated: false } : null;
    return;
  }
  toast(error instanceof Error ? error.message : String(error), 'error');
}

export async function startSession(): Promise<void> {
  const current = await api.session();
  setCsrfToken(current.csrf_token);
  session.value = current;
  if (current.authenticated) await loadWorkspace();
}

export async function login(password: string): Promise<void> {
  const result = await api.login(password);
  setCsrfToken(result.csrf_token);
  await startSession();
}

async function loadWorkspace(): Promise<void> {
  const [catalog, styles] = await Promise.all([api.components(), api.collectionStyles()]);
  components.value = catalog.components;
  postTypes.value = catalog.post_types;
  styleCatalog.value = styles;
  await refreshThemes();
  const remembered = localStorage.getItem('pc-studio-theme') ?? '';
  const first = themes.value.find((item) => item.id === remembered) ?? themes.value[0];
  if (first) await openTheme(first.id);
}

export async function refreshThemes(): Promise<void> {
  themes.value = (await api.themes()).themes;
}

export async function openTheme(id: string): Promise<void> {
  const loaded = await api.theme(id);
  themeId.value = id;
  localStorage.setItem('pc-studio-theme', id);
  setTheme(loaded);
  pageId.value = loaded.pages[0]?.id ?? 'home';
  selectedId.value = '';
  canvasSource.value = { kind: 'theme' };
  conflict.value = false;
}

export function setTheme(next: ThemeState): void {
  theme.value = next;
  if (!next.pages.some((item) => item.id === pageId.value)) pageId.value = next.pages[0]?.id ?? 'home';
  if (
    selectedId.value &&
    !next.pages.some((item) => item.sections.some((section) => section.id === selectedId.value))
  ) {
    selectedId.value = '';
  }
  canvasKey.value++;
}

export async function reloadTheme(): Promise<void> {
  if (!themeId.value) return;
  setTheme(await api.theme(themeId.value));
  conflict.value = false;
  await refreshThemes();
}

/** Writes are serialized so each one is checked against the version the previous one produced. */
let queue: Promise<unknown> = Promise.resolve();

export function applyOperations(operations: Operation[], summary?: string): Promise<boolean> {
  const run = async (): Promise<boolean> => {
    if (!themeId.value || operations.length === 0) return false;
    saveState.value = 'saving';
    try {
      setTheme(await api.apply(themeId.value, operations, version.value, summary));
      saveState.value = 'saved';
      return true;
    } catch (error) {
      saveState.value = 'error';
      reportError(error);
      return false;
    }
  };
  const next = queue.then(run, run);
  queue = next;
  return next;
}

/** Field edits are collected per target and sent together after a short pause. */
const pending = new Map<string, Operation>();
let flushTimer: ReturnType<typeof setTimeout> | undefined;

export function queueEdit(operation: Operation): void {
  pending.set(operation.target, operation);
  saveState.value = 'saving';
  clearTimeout(flushTimer);
  flushTimer = setTimeout(flushEdits, 700);
}

export function flushEdits(): Promise<boolean> {
  clearTimeout(flushTimer);
  const operations = [...pending.values()];
  pending.clear();

  return operations.length ? applyOperations(operations) : Promise.resolve(true);
}

export async function undo(): Promise<void> {
  await flushEdits();
  try {
    setTheme(await api.undo(themeId.value, version.value));
  } catch (error) {
    reportError(error);
  }
}

export async function redo(): Promise<void> {
  await flushEdits();
  try {
    setTheme(await api.redo(themeId.value, version.value));
  } catch (error) {
    reportError(error);
  }
}

export function selectPage(id: string): void {
  pageId.value = id;
  selectedId.value = '';
  canvasSource.value = { kind: 'theme' };
}

export function nextSectionId(type: string): string {
  const used = new Set((theme.value?.pages ?? []).flatMap((item) => item.sections.map((section) => section.id)));
  const base = `${pageId.value}_${type.replace(/[^a-z0-9]+/gi, '_')}`;
  let id = base;
  for (let n = 2; used.has(id); n++) id = `${base}_${n}`;
  return id;
}

export async function removeSection(id: string): Promise<void> {
  const label = page.value?.sections.find((section) => section.id === id);
  if (await applyOperations([{ op: 'remove', target: `${pageId.value}.${id}` }], 'Removed a section')) {
    if (selectedId.value === id) selectedId.value = '';
    toast(`Removed ${String(label?.props.heading || label?.type || 'section')}.`, 'info', {
      label: 'Undo',
      run: () => void undo(),
    });
  }
}

export async function moveSection(id: string, direction: 'up' | 'down'): Promise<void> {
  const sections = page.value?.sections ?? [];
  const index = sections.findIndex((section) => section.id === id);
  const after = direction === 'up' ? (index <= 1 ? '__first__' : sections[index - 2]?.id) : sections[index + 1]?.id;
  if (index < 0 || after === undefined || (direction === 'up' && index === 0)) return;
  await applyOperations([{ op: 'move', target: `${pageId.value}.${id}`, after }], 'Moved a section');
}

export async function moveSectionAfter(id: string, after: string): Promise<void> {
  if (id === after) return;
  await applyOperations([{ op: 'move', target: `${pageId.value}.${id}`, after }], 'Reordered sections');
}

export async function duplicateSection(id: string): Promise<void> {
  const original = page.value?.sections.find((section) => section.id === id);
  if (!original) return;
  const copy = structuredClone(original);
  copy.id = nextSectionId(original.type);
  if (
    await applyOperations(
      [{ op: 'add', target: `${pageId.value}.sections`, after: id, value: copy }],
      'Duplicated a section',
    )
  ) {
    selectedId.value = copy.id;
  }
}

export function readFileAsDataUrl(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result));
    reader.onerror = () => reject(new Error('Unable to read the file.'));
    reader.readAsDataURL(file);
  });
}

export function slug(value: string): string {
  return (
    value
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '') || 'item'
  );
}

/** Uploads an image to the theme and returns its asset reference, e.g. "asset:logo-lx2". */
/** Adds a bundled demo picture to the theme (once) and returns its reference for an image field. */
export async function addDemoPicture(picture: DemoImage): Promise<string | null> {
  const id = `demo-${picture.file.replace(/\.[^.]+$/, '')}`;
  if (theme.value?.assets[id]?.demo === picture.file) return `asset:${id}`;
  const record = {
    type: 'image',
    demo: picture.file,
    src: `assets/demo/${picture.file}`,
    mime_type: 'image/jpeg',
    alt: picture.label,
  };
  const saved = await applyOperations(
    [{ op: 'update', target: `assets.${id}`, value: record }],
    `Added demo picture ${picture.label}`,
  );
  return saved ? `asset:${id}` : null;
}

/** Image URL the editor shows for an asset record. */
export function assetPreviewUrl(asset: Asset | undefined): string | null {
  if (asset?.demo) return `/assets/demo/${asset.demo}`;
  if (asset?.file) return `/media/${asset.file}`;
  return null;
}

export async function uploadAsset(file: File, alt: string): Promise<string> {
  await flushEdits();
  const id = `${slug(file.name.replace(/\.[^.]+$/, '')).slice(0, 40)}-${Date.now().toString(36)}`;
  const result = await api.upload(themeId.value, id, await readFileAsDataUrl(file), alt, version.value);
  setTheme(result.theme);
  return `asset:${id}`;
}
