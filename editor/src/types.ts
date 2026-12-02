export interface Section {
  id: string;
  type: string;
  variant?: string | null;
  props: Record<string, unknown>;
  contentRef?: string | null;
  children?: Section[];
}

export interface Page {
  id: string;
  path: string;
  title: string;
  description?: string;
  settings?: Record<string, unknown>;
  sections: Section[];
}

export interface Asset {
  type: string;
  src: string;
  file?: string;
  /** A bundled demo picture (public/assets/demo) instead of an uploaded file. */
  demo?: string;
  mime_type?: string;
  alt?: string;
}

export interface NavItem {
  label: string;
  path: string;
}

export interface ThemeState {
  theme: { name: string; version: number; [key: string]: unknown };
  site: { name?: string; description?: string; [key: string]: unknown };
  settings: Record<string, any>;
  design: Record<string, any>;
  navigation: NavItem[];
  assets: Record<string, Asset>;
  content: Record<string, unknown>;
  pages: Page[];
}

export interface ThemeSummary {
  id: string;
  name: string;
  site_name: string;
  version: number;
  pages: { id: string; title: string; path: string }[];
}

export interface Operation {
  op: 'replace' | 'update' | 'add' | 'remove' | 'move';
  target: string;
  value?: unknown;
  after?: string | null;
}

export interface FieldOption {
  value: string;
  label: string;
}

export interface FieldSpec {
  key: string;
  label: string;
  type:
    | 'text'
    | 'textarea'
    | 'number'
    | 'boolean'
    | 'select'
    | 'asset'
    | 'color'
    | 'code'
    | 'button'
    | 'collection-style'
    | 'items';
  group: 'content' | 'style';
  required: boolean;
  options?: FieldOption[];
  default?: string;
  placeholder?: string;
  min?: number;
  max?: number;
  step?: number;
}

export interface ComponentSpec {
  type: string;
  label: string;
  description: string;
  fields: FieldSpec[];
}

export interface CollectionStyle {
  id: string;
  label: string;
  mode: string;
  image: boolean;
  [key: string]: unknown;
}

export interface StyleCatalog {
  styles: CollectionStyle[];
  recommended: Record<string, string[]>;
}

export interface Template {
  id: string;
  name: string;
  description: string;
  category: string;
  pages: number;
  accent: string;
  background: string;
  image: string;
  navigation: string;
}

export interface TemplateCategory {
  id: string;
  name: string;
  available: boolean;
  count: number;
}

export interface DemoImage {
  file: string;
  label: string;
  tags: string[];
  url: string;
}

export interface NavButton {
  text: string;
  url: string;
}

export interface NavigationSettings {
  preset: string;
  layout: string;
  background: string;
  link_style: string;
  sticky: boolean;
  mobile: string;
  cta: NavButton;
}

export interface NavigationPreset {
  id: string;
  name: string;
  description: string;
  layout: string;
  background: string;
  link_style: string;
  sticky: boolean;
  mobile: string;
  cta: NavButton | null;
}

export interface NavigationCatalog {
  presets: NavigationPreset[];
  layouts: FieldOption[];
  backgrounds: FieldOption[];
  link_styles: FieldOption[];
  mobile: FieldOption[];
  defaults: NavigationSettings;
}

export interface HistoryEntry {
  version: number;
  parent_version: number | null;
  operations: Operation[];
  meta: {
    source?: string;
    summary?: string;
    instruction?: string;
    model?: string;
    restored_version?: number;
    [key: string]: unknown;
  };
  created_at: string | null;
  current: boolean;
}

export interface ProposalChange {
  index: number;
  operation: Operation;
  summary: string;
  valid: boolean;
  error: string | null;
}

export interface Proposal {
  id: string;
  theme_id: string;
  base_version: number;
  instruction: string;
  mode: 'edit' | 'style' | 'component';
  page: string | null;
  component: string | null;
  parent_id: string | null;
  status: 'open' | 'accepted' | 'discarded' | 'superseded';
  changes: ProposalChange[];
  ai: { provider: string | null; model: string | null };
}

export interface Session {
  authenticated: boolean;
  password_required: boolean;
  csrf_token: string;
  ai: { provider: string | null; model: string | null; configured: boolean };
}

export interface AILogSummary {
  id: string;
  created_at: string;
  duration_ms: number;
  status: string;
  action: string;
  model: string;
  usage?: { input_tokens: number | null; output_tokens: number | null } | null;
  error?: { message: string } | null;
}
