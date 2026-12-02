import { dialog, queueEdit, theme } from '../store';

const COLORS: [string, string, string][] = [
  ['primary', 'Primary', '#2563eb'],
  ['secondary', 'Secondary', '#0f172a'],
  ['background', 'Background', '#ffffff'],
  ['surface', 'Surface', '#f8fafc'],
  ['text', 'Text', '#172033'],
  ['muted', 'Muted text', '#64748b'],
];
const HEADING_FONTS = ['Inter', 'Manrope', 'Georgia', 'Poppins', 'Montserrat'];
const BODY_FONTS = ['Inter', 'Arial', 'Georgia', 'Roboto', 'Open Sans'];

/** Global design tokens, shown when no section is selected. Changes save automatically. */
export function SiteDesign() {
  const design = theme.value?.design ?? {};
  const set = (path: string, value: unknown) => queueEdit({ op: 'update', target: `design.${path}`, value });
  const hex = (value: unknown, fallback: string) =>
    /^#[0-9a-f]{6}$/i.test(String(value ?? '')) ? String(value) : fallback;
  return (
    <section class="inspector" aria-label="Site design">
      <header class="panel-header">
        <div>
          <h3>Site design</h3>
          <span class="muted small">Select a section in the preview to edit it.</span>
        </div>
      </header>
      <div class="fields">
        <div class="field nav-entry">
          <span>
            <strong>Navigation</strong>
            <span class="muted small">Presets, layout, links and header button</span>
          </span>
          <button class="ghost small" onClick={() => (dialog.value = 'navigation')}>
            Edit
          </button>
        </div>
        <fieldset class="field group">
          <legend>Colors</legend>
          <div class="swatches">
            {COLORS.map(([key, label, fallback]) => (
              <label key={key} class="swatch">
                <input
                  type="color"
                  value={hex(design.colors?.[key], fallback)}
                  onChange={(event) => set(`colors.${key}`, event.currentTarget.value)}
                />
                <span>{label}</span>
              </label>
            ))}
          </div>
        </fieldset>
        <div class="field">
          <label for="design-heading-font">Heading font</label>
          <select
            id="design-heading-font"
            value={design.typography?.heading ?? 'Inter'}
            onChange={(event) => set('typography.heading', event.currentTarget.value)}
          >
            {HEADING_FONTS.map((font) => (
              <option key={font}>{font}</option>
            ))}
          </select>
        </div>
        <div class="field">
          <label for="design-body-font">Body font</label>
          <select
            id="design-body-font"
            value={design.typography?.body ?? 'Inter'}
            onChange={(event) => set('typography.body', event.currentTarget.value)}
          >
            {BODY_FONTS.map((font) => (
              <option key={font}>{font}</option>
            ))}
          </select>
        </div>
        <Range
          id="design-width"
          label="Content width"
          unit="px"
          min={720}
          max={1600}
          value={design.layout?.max_width ?? 1160}
          onChange={(value) => set('layout.max_width', value)}
        />
        <Range
          id="design-spacing"
          label="Section spacing"
          unit="px"
          min={32}
          max={180}
          value={design.layout?.section_spacing ?? 96}
          onChange={(value) => set('layout.section_spacing', value)}
        />
        <Range
          id="design-radius"
          label="Button roundness"
          unit="px"
          min={0}
          max={40}
          value={design.buttons?.radius ?? 10}
          onChange={(value) => set('buttons.radius', value)}
        />
        <details class="field">
          <summary>Custom CSS</summary>
          <p class="hint">Imports, scripts, HTML and unsafe URLs are rejected.</p>
          <textarea
            class="code"
            rows={6}
            aria-label="Custom CSS"
            placeholder=".pc-header { border-bottom-width: 2px; }"
            value={design.custom_css ?? ''}
            onInput={(event) => set('custom_css', event.currentTarget.value)}
          />
        </details>
      </div>
    </section>
  );
}

function Range(props: {
  id: string;
  label: string;
  unit: string;
  min: number;
  max: number;
  value: number;
  onChange: (value: number) => void;
}) {
  return (
    <div class="field">
      <label for={props.id}>
        {props.label}{' '}
        <span class="muted">
          {props.value}
          {props.unit}
        </span>
      </label>
      <input
        id={props.id}
        type="range"
        min={props.min}
        max={props.max}
        value={props.value}
        onChange={(event) => props.onChange(Number(event.currentTarget.value))}
      />
    </div>
  );
}
