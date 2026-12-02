import { useEffect, useState } from 'preact/hooks';
import { api, urls } from '../api';
import { dialog, openTheme, refreshThemes, session } from '../store';
import { blankTheme, titleCase } from '../templates';
import type { Template, TemplateCategory } from '../types';
import { Dialog } from './Dialog';

type Mode = 'template' | 'ai' | 'blank';

function slugify(value: string): string {
  return value
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');
}

/** New theme: a ready-made template (default), a description for AI, or blank pages. */
export function CreateTheme() {
  const aiReady = Boolean(session.value?.ai.configured);
  const [mode, setMode] = useState<Mode>('template');
  const [templates, setTemplates] = useState<Template[]>([]);
  const [categories, setCategories] = useState<TemplateCategory[]>([]);
  const [category, setCategory] = useState('ecommerce');
  const [template, setTemplate] = useState('');
  const [name, setName] = useState('');
  const [description, setDescription] = useState('');
  const [prompt, setPrompt] = useState('');
  const [pages, setPages] = useState('Home, About, Services, Contact');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    api.templates().then(
      (data) => {
        setTemplates(data.templates);
        setCategories(data.categories.filter((item) => item.available));
        setTemplate((current) => current || data.templates.find((item) => item.category === 'ecommerce')?.id || '');
      },
      (failure) => setError(failure.message),
    );
  }, []);

  const chosen = templates.find((item) => item.id === template);
  const siteName = () => {
    if (name.trim()) return name.trim();
    if (description.trim()) return titleCase(description.trim().split(/[.!?]/)[0].split(/\s+/).slice(0, 5).join(' '));
    const named = prompt.match(/(?:for|called|named)\s+(?:a|an|the)?\s*([^,.!?]+)/i)?.[1];
    if (mode === 'ai' && named)
      return titleCase(named.replace(/\b(?:website|site|theme)\b.*$/i, '').trim()) || 'My Website';
    if (mode === 'template' && chosen) return chosen.category === 'ecommerce' ? `${chosen.name} Store` : chosen.name;
    return 'My Website';
  };
  const themeIdFor = (site: string) => `${slugify(site).slice(0, 48) || 'theme'}-${Date.now().toString(36).slice(-6)}`;

  const create = async (download = false) => {
    setBusy(true);
    setError('');
    const site = siteName();
    const id = themeIdFor(site);
    try {
      if (mode === 'template') {
        if (!template) throw new Error('Choose a template.');
        await api.fromTemplate(id, template, site, description.trim());
      } else if (mode === 'ai') {
        if (!prompt.trim()) throw new Error('Describe the website you want.');
        await api.aiCreate(id, `${prompt.trim()}\nOrganization: ${site}. Description: ${description.trim()}.`);
      } else {
        const titles = pages
          .split(',')
          .map((title) => title.trim())
          .filter(Boolean);
        await api.create(id, blankTheme(id, site, description.trim(), titles));
      }
      await refreshThemes();
      await openTheme(id);
      dialog.value = null;
      if (download) window.location.assign(urls.export(id));
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : String(failure));
    } finally {
      setBusy(false);
    }
  };

  return (
    <Dialog
      title="Create a theme"
      wide
      onClose={() => (dialog.value = null)}
      footer={
        <>
          {error && <p class="error grow">{error}</p>}
          {mode === 'template' && (
            <button class="ghost" disabled={busy} onClick={() => create(true)}>
              Create & download ZIP
            </button>
          )}
          <button class="primary" disabled={busy} onClick={() => create()}>
            {busy
              ? mode === 'ai'
                ? 'Generating… this can take a minute'
                : 'Creating…'
              : mode === 'ai'
                ? 'Generate site'
                : 'Create and edit'}
          </button>
        </>
      }
    >
      <div class="segmented" role="tablist" aria-label="How to start">
        <button
          role="tab"
          aria-selected={mode === 'template'}
          class={mode === 'template' ? 'active' : ''}
          onClick={() => setMode('template')}
        >
          Ready-made template
        </button>
        <button
          role="tab"
          aria-selected={mode === 'ai'}
          class={mode === 'ai' ? 'active' : ''}
          disabled={!aiReady}
          title={aiReady ? '' : 'No AI provider is configured on the server'}
          onClick={() => setMode('ai')}
        >
          Describe it to AI
        </button>
        <button
          role="tab"
          aria-selected={mode === 'blank'}
          class={mode === 'blank' ? 'active' : ''}
          onClick={() => setMode('blank')}
        >
          Blank pages
        </button>
      </div>
      {mode === 'template' && (
        <div class="chips" role="tablist" aria-label="Template categories">
          {categories.map((item) => (
            <button
              key={item.id}
              role="tab"
              aria-selected={category === item.id}
              class={`chip ${category === item.id ? 'active' : ''}`}
              onClick={() => {
                setCategory(item.id);
                setTemplate(templates.find((other) => other.category === item.id)?.id ?? '');
              }}
            >
              {item.name} <span class="muted">{item.count}</span>
            </button>
          ))}
        </div>
      )}
      {mode === 'template' && (
        <div class="template-grid" role="radiogroup" aria-label="Templates">
          {templates
            .filter((item) => item.category === category)
            .map((item) => (
              <button
                key={item.id}
                role="radio"
                aria-checked={template === item.id}
                class={`template-card ${template === item.id ? 'active' : ''}`}
                style={{ '--accent': item.accent, '--surface': item.background }}
                onClick={() => setTemplate(item.id)}
              >
                <span class="template-thumb" aria-hidden="true">
                  <span class="bar" />
                  <img src={item.image} alt="" loading="lazy" />
                </span>
                <strong>{item.name}</strong>
                <span>{item.description}</span>
                <span class="muted small">
                  {item.pages} pages · {item.navigation} navigation
                </span>
              </button>
            ))}
        </div>
      )}
      {mode === 'ai' && (
        <div class="field">
          <label for="create-prompt">Describe the website</label>
          <textarea
            id="create-prompt"
            rows={4}
            placeholder="A modern site for a Lagos interior design studio with a portfolio, services and a contact page"
            value={prompt}
            onInput={(event) => setPrompt(event.currentTarget.value)}
          />
        </div>
      )}
      {mode === 'blank' && (
        <div class="field">
          <label for="create-pages">Pages (comma-separated)</label>
          <input id="create-pages" value={pages} onInput={(event) => setPages(event.currentTarget.value)} />
        </div>
      )}
      <div class="grid-2">
        <div class="field">
          <label for="create-name">Organization name (optional)</label>
          <input
            id="create-name"
            placeholder={siteName()}
            value={name}
            onInput={(event) => setName(event.currentTarget.value)}
          />
        </div>
        <div class="field">
          <label for="create-description">Short description (optional)</label>
          <input
            id="create-description"
            value={description}
            onInput={(event) => setDescription(event.currentTarget.value)}
          />
        </div>
      </div>
    </Dialog>
  );
}
