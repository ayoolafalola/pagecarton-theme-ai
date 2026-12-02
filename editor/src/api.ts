import type {
  AILogSummary,
  ComponentSpec,
  DemoImage,
  HistoryEntry,
  NavigationCatalog,
  Operation,
  Proposal,
  Session,
  StyleCatalog,
  Template,
  TemplateCategory,
  ThemeState,
  ThemeSummary,
} from './types';

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly code: string,
    public readonly data: Record<string, unknown> = {},
  ) {
    super(message);
  }
}

let csrfToken = '';

export function setCsrfToken(token: string): void {
  csrfToken = token;
}

async function call<T>(method: string, url: string, body?: unknown): Promise<T> {
  const headers: Record<string, string> = {};
  if (method !== 'GET') {
    headers['X-CSRF-Token'] = csrfToken;
    headers['Content-Type'] = 'application/json';
  }
  const response = await fetch(url, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
  const text = await response.text();
  let data: any = {};
  try {
    data = text ? JSON.parse(text) : {};
  } catch {
    if (!response.ok)
      throw new ApiError('The server returned an unexpected response.', response.status, 'BAD_RESPONSE');
    return text as T;
  }
  if (!response.ok) {
    const error = data.error ?? {};
    throw new ApiError(error.message ?? 'Request failed', response.status, error.code ?? 'REQUEST_FAILED', error);
  }
  return data as T;
}

const theme = (id: string) => `/api/themes/${encodeURIComponent(id)}`;

export const api = {
  session: () => call<Session>('GET', '/api/session'),
  login: (password: string) => call<{ csrf_token: string }>('POST', '/api/login', { password }),
  logout: () => call<{ csrf_token: string }>('POST', '/api/logout', {}),

  components: () =>
    call<{ components: Record<string, ComponentSpec>; post_types: Record<string, string> }>('GET', '/api/components'),
  collectionStyles: () => call<StyleCatalog>('GET', '/api/collection-styles'),
  templates: () => call<{ categories: TemplateCategory[]; templates: Template[] }>('GET', '/api/templates'),
  demoImages: () => call<{ images: DemoImage[] }>('GET', '/api/demo-images'),
  navigationStyles: () => call<NavigationCatalog>('GET', '/api/navigation-styles'),
  logs: () => call<{ logs: AILogSummary[] }>('GET', '/api/ai-logs'),
  log: (id: string) => call<Record<string, unknown>>('GET', `/api/ai-logs/${encodeURIComponent(id)}`),

  themes: () => call<{ themes: ThemeSummary[] }>('GET', '/api/themes'),
  theme: (id: string) => call<ThemeState>('GET', theme(id)),
  create: (id: string, state: ThemeState) => call<ThemeState>('POST', theme(id), state),
  fromTemplate: (id: string, template_id: string, site_name: string, description: string) =>
    call<ThemeState>('POST', `${theme(id)}/from-template`, { template_id, site_name, description }),
  aiCreate: (id: string, instruction: string) => call<ThemeState>('POST', `${theme(id)}/ai-create`, { instruction }),
  remove: (id: string) => call<{ deleted: boolean }>('DELETE', theme(id)),

  apply: (id: string, operations: Operation[], expected_version: number, summary?: string) =>
    call<ThemeState>('POST', `${theme(id)}/operations`, { operations, expected_version, summary }),
  undo: (id: string, expected_version: number) => call<ThemeState>('POST', `${theme(id)}/undo`, { expected_version }),
  redo: (id: string, expected_version: number) => call<ThemeState>('POST', `${theme(id)}/redo`, { expected_version }),
  designPreview: (id: string, operations: Operation[], page: string) =>
    call<string>('POST', `${theme(id)}/design-preview`, { operations, page }),
  history: (id: string) => call<{ history: HistoryEntry[] }>('GET', `${theme(id)}/history`),
  restore: (id: string, version: number, expected_version: number) =>
    call<ThemeState>('POST', `${theme(id)}/versions/${version}/restore`, { expected_version }),
  upload: (id: string, assetId: string, dataUrl: string, alt: string, expected_version: number) =>
    call<{ asset: unknown; theme: ThemeState }>('POST', `${theme(id)}/assets`, {
      id: assetId,
      data_url: dataUrl,
      alt,
      expected_version,
    }),

  propose: (id: string, instruction: string, mode: Proposal['mode'], page: string | null, component: string | null) =>
    call<Proposal>('POST', `${theme(id)}/proposals`, { instruction, mode, page, component }),
  accept: (id: string, proposal: string, selected: number[]) =>
    call<{ theme: ThemeState; proposal: Proposal }>('POST', `${theme(id)}/proposals/${proposal}/accept`, { selected }),
  refine: (id: string, proposal: string, message: string) =>
    call<Proposal>('POST', `${theme(id)}/proposals/${proposal}/refine`, { message }),
  discard: (id: string, proposal: string) => call<Proposal>('POST', `${theme(id)}/proposals/${proposal}/discard`, {}),
};

export const urls = {
  preview: (id: string, page: string, mode: 'editor' | 'html') =>
    `${theme(id)}/${mode === 'html' ? 'html-preview' : 'preview'}/${encodeURIComponent(page)}`,
  versionPreview: (id: string, version: number, page: string) =>
    `${theme(id)}/versions/${version}/preview/${encodeURIComponent(page)}`,
  proposalPreview: (id: string, proposal: string, page: string, selected: number[]) =>
    `${theme(id)}/proposals/${proposal}/preview/${encodeURIComponent(page)}?selected=${selected.join(',')}`,
  export: (id: string) => `${theme(id)}/export`,
  htmlExport: (id: string) => `${theme(id)}/html-export`,
};
