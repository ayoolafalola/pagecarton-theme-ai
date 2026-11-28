const $ = (id) => document.getElementById(id);
let csrfToken = '';
const nativeFetch = window.fetch.bind(window);
// Every state-changing request carries the session's CSRF token.
window.fetch = (input, init = {}) => {
  const method = (init.method || 'GET').toUpperCase();
  if (method !== 'GET' && method !== 'HEAD') {
    init = { ...init, headers: { ...(init.headers || {}), 'X-CSRF-Token': csrfToken } };
  }
  return nativeFetch(input, init);
};
async function ensureSession() {
  const session = await nativeFetch('/api/session').then((response) => response.json());
  csrfToken = session.csrf_token;
  if (session.authenticated) return;
  if (!session.password_required) {
    throw new Error('Set STUDIO_PASSWORD on the server to use the studio from another machine.');
  }
  await new Promise((resolve) => {
    const overlay = document.createElement('div');
    overlay.className = 'modal';
    overlay.innerHTML =
      '<form class="dialog" style="max-width:360px"><h2>Log in</h2><label for="login-password">Password</label>' +
      '<input id="login-password" type="password" autocomplete="current-password" required>' +
      '<p id="login-error" style="color:#b91c1c;min-height:1em"></p><button type="submit">Log in</button></form>';
    document.body.append(overlay);
    $('login-password').focus();
    overlay.querySelector('form').onsubmit = async (event) => {
      event.preventDefault();
      const response = await fetch('/api/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ password: $('login-password').value }),
      });
      const data = await response.json();
      if (!response.ok) {
        $('login-error').textContent = data.error?.message || 'Login failed';
        return;
      }
      csrfToken = data.csrf_token;
      overlay.remove();
      resolve();
    };
  });
}
let createMode = 'manual',
  currentTheme = null,
  sectionType = 'hero',
  sectionDisplay = '',
  selectedTemplate = 'commerce-modern',
  templatesLoaded = false,
  previewMode = 'editor',
  themeIdWasEdited = false,
  collectionStyleCatalog = { styles: [], recommended: {} };
const api = () => `/api/themes/${encodeURIComponent($('theme').value)}`;
function status(message, error = false) {
  $('status').textContent = message;
  $('status').style.color = error ? '#fca5a5' : '#93c5fd';
}
async function fetchJson(url, options = {}) {
  const response = await fetch(url, { headers: { 'Content-Type': 'application/json' }, ...options });
  const data = await response.json();
  if (!response.ok) throw new Error(data.error?.message || 'Request failed');
  return data;
}
const request = (path, options = {}) => fetchJson(api() + path, options);
const slug = (value) =>
  value
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '') || 'page';
async function refreshThemes(selectId = '') {
  const data = await fetchJson('/api/themes'),
    select = $('theme'),
    existing = select.value;
  select.innerHTML = '<option value="">Select a theme</option>';
  data.themes.forEach((theme) => {
    const option = document.createElement('option');
    option.value = theme.id;
    option.textContent = `${theme.site_name || theme.name} (${theme.id})`;
    select.append(option);
  });
  select.value = selectId || existing;
  if (select.value) await loadTheme();
}
async function loadTheme() {
  const id = $('theme').value;
  if (!id) {
    showEmpty();
    return;
  }
  try {
    status('Loading theme…');
    currentTheme = await request('');
    const pageSelect = $('page'),
      chosen = pageSelect.value;
    pageSelect.innerHTML = '';
    currentTheme.pages.forEach((page) => {
      const option = document.createElement('option');
      option.value = page.id;
      option.textContent = page.title;
      pageSelect.append(option);
    });
    if ([...pageSelect.options].some((o) => o.value === chosen)) pageSelect.value = chosen;
    $('theme-title').textContent = currentTheme.site.name || currentTheme.theme.name;
    $('version').textContent =
      `Version ${currentTheme.theme.version || 1} · ${currentTheme.pages.length} page${currentTheme.pages.length === 1 ? '' : 's'}`;
    $('editing').classList.remove('hidden');
    $('empty').classList.add('hidden');
    $('frame').classList.remove('hidden');
    $('component').value = '';
    $('heading').value = '';
    renderPageTabs();
    loadPreview();
  } catch (error) {
    status(error.message, true);
    showEmpty();
  }
}
function renderPageTabs() {
  const tabs = $('page-tabs');
  tabs.innerHTML = '';
  (currentTheme?.pages || []).forEach((page) => {
    const button = document.createElement('button');
    button.textContent = page.title;
    button.classList.toggle('active', page.id === $('page').value);
    button.onclick = () => selectPage(page.id);
    tabs.append(button);
  });
}
function selectPage(id) {
  $('page').value = id;
  renderPageTabs();
  loadPreview();
}
function loadPreview() {
  const theme = encodeURIComponent($('theme').value),
    page = encodeURIComponent($('page').value);
  if (!theme) return;
  renderPageTabs();
  const route = previewMode === 'html' ? 'html-preview' : 'preview';
  $('frame').src = `/api/themes/${theme}/${route}/${page}?v=${Date.now()}`;
  $('export').href = `/api/themes/${theme}/export`;
  $('html-export').href = `/api/themes/${theme}/html-export`;
  $('html-preview').textContent = previewMode === 'html' ? 'Back to editor preview' : 'Preview HTML5';
  status(previewMode === 'html' ? 'Clean HTML5 preview loaded' : 'Editor preview loaded');
}
function showEmpty() {
  $('editing').classList.add('hidden');
  $('frame').classList.add('hidden');
  $('empty').classList.remove('hidden');
  $('page-tabs').innerHTML = '';
  $('theme-title').textContent = 'No theme selected';
  $('version').textContent = 'Create or select a theme to begin';
}
async function deleteTheme() {
  const id = $('theme').value;
  if (!id) return;
  const name = currentTheme?.site?.name || id;
  if (
    !confirm(
      `Delete “${name}”?\n\nThe theme and its complete undo history will be permanently removed. Uploaded assets are retained.`,
    )
  )
    return;
  try {
    $('delete-theme').disabled = true;
    await fetchJson(api(), { method: 'DELETE' });
    currentTheme = null;
    $('theme').value = '';
    await refreshThemes();
    showEmpty();
    status(`Deleted ${name}. This cannot be undone.`);
  } catch (error) {
    status(error.message, true);
  } finally {
    $('delete-theme').disabled = false;
  }
}
function titleCase(value) {
  return value
    .replace(/[-_]+/g, ' ')
    .replace(/\b\w/g, (letter) => letter.toUpperCase())
    .trim();
}
function generatedSiteName() {
  const entered = $('new-name').value.trim();
  if (entered) return entered;
  const description = $('new-description').value.trim();
  if (description) return titleCase(description.split(/[.!?]/)[0].split(/\s+/).slice(0, 5).join(' '));
  if (createMode === 'ai') {
    const prompt = $('new-prompt').value.trim(),
      match = prompt.match(/(?:for|called|named)\s+(?:a|an|the)?\s*([^,.!?]+)/i);
    if (match) return titleCase(match[1].replace(/\b(?:website|site|theme)\b.*$/i, '').trim()) || 'My Website';
  }
  if (createMode === 'template') {
    const selected = document.querySelector('.template-card.active strong')?.textContent?.trim();
    return selected ? `${selected} Store` : 'My Online Store';
  }
  return 'My Website';
}
function generatedThemeId() {
  const base = slug($('new-name').value.trim() || generatedSiteName() || selectedTemplate || 'theme').slice(0, 48),
    suffix = Date.now().toString(36).slice(-6);
  return `${base}-${suffix}`.slice(0, 63);
}
function refreshGeneratedThemeId(force = false) {
  if (force || !themeIdWasEdited || !$('new-id').value.trim()) {
    $('new-id').value = generatedThemeId();
    themeIdWasEdited = false;
  }
}
function openCreate() {
  refreshGeneratedThemeId(true);
  $('create-modal').classList.remove('hidden');
  $('new-name').focus();
}
function closeCreate() {
  $('create-modal').classList.add('hidden');
  $('create-error').textContent = '';
}
async function loadReadyMadeTemplates() {
  if (templatesLoaded) return;
  const data = await fetchJson('/api/templates'),
    grid = $('template-grid');
  grid.innerHTML = '';
  data.templates
    .filter((template) => template.category === 'ecommerce')
    .forEach((template) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'template-card';
      button.dataset.template = template.id;
      button.style.setProperty('--template-accent', template.accent);
      button.style.setProperty('--template-bg', template.background);
      button.innerHTML = `<span class="template-swatch"></span><span class="template-copy"><strong>${template.name}</strong><small>${template.description}</small><small>${template.pages} ready-to-use pages</small></span>`;
      button.onclick = () => chooseTemplate(template.id);
      grid.append(button);
    });
  templatesLoaded = true;
  chooseTemplate(selectedTemplate);
}
function chooseTemplate(id) {
  selectedTemplate = id;
  document
    .querySelectorAll('.template-card')
    .forEach((card) => card.classList.toggle('active', card.dataset.template === id));
  refreshGeneratedThemeId();
}
function setMode(mode) {
  createMode = mode;
  $('manual-mode').classList.toggle('active', mode === 'manual');
  $('ai-mode').classList.toggle('active', mode === 'ai');
  $('template-mode').classList.toggle('active', mode === 'template');
  $('manual-fields').classList.toggle('hidden', mode !== 'manual');
  $('ai-fields').classList.toggle('hidden', mode !== 'ai');
  $('template-fields').classList.toggle('hidden', mode !== 'template');
  $('template-download').classList.toggle('hidden', mode !== 'template');
  $('create-submit').textContent =
    mode === 'ai' ? 'Generate and preview' : mode === 'template' ? 'Use template & edit' : 'Create and preview';
  refreshGeneratedThemeId();
  if (mode === 'template') loadReadyMadeTemplates().catch((error) => ($('create-error').textContent = error.message));
}
const sectionDefaults = {
  hero: {
    heading: 'A compelling headline',
    description: 'Introduce this page with a clear and confident message.',
    button: { text: 'Get started', url: '/contact' },
  },
  text: { heading: 'About this section', content: 'Add useful information for your visitors here.' },
  cta: {
    heading: 'Ready to take the next step?',
    text: 'Get in touch and let us help you move forward.',
    button: { text: 'Contact us', url: '/contact' },
  },
  collection: {
    heading: 'Explore our latest',
    post_type: 'service',
    columns: 3,
    pagination: true,
    page_size: 6,
    category: [],
    style: 'cards-clean',
    style_label: '',
    content_label: '',
    autoplay: true,
    interval: 5000,
  },
  'category-list': {
    heading: 'Browse Categories',
    columns: 3,
    page_size: 6,
    show_image: true,
    image_width: 600,
    image_height: 400,
  },
  'product-grid': {
    heading: 'Shop Products',
    columns: 3,
    page_size: 12,
    show_image: true,
    show_price: true,
    button_text: 'View product',
    image_width: 600,
    image_height: 700,
    display: 'grid',
    autoplay: true,
    interval: 5000,
  },
  cart: { heading: 'Your Cart', empty_text: 'Your cart is empty.', checkout_text: 'Proceed to checkout' },
  html: {
    heading: 'Custom HTML',
    html: '<div class="custom-content"><h2>Custom HTML</h2><p>Edit the source to build your content.</p></div>',
  },
};
function chooseSectionType(type, display = '') {
  sectionType = type;
  sectionDisplay = display;
  document
    .querySelectorAll('.section-type')
    .forEach((button) =>
      button.classList.toggle('active', button.dataset.type === type && (button.dataset.display || '') === display),
    );
  $('collection-fields').classList.toggle('hidden', type !== 'collection');
  $('section-heading').value = sectionDefaults[type].heading;
  if (type === 'collection') {
    const preferred = { carousel: 'carousel-cards', slideshow: 'slideshow-hero', cards: 'cards-clean' }[display] || '';
    populateCollectionStyles($('section-style'), $('section-post-type').value, preferred);
  }
}
function openSectionLibrary() {
  const page = currentTheme?.pages.find((item) => item.id === $('page').value);
  if (!page) return;
  chooseSectionType('hero');
  $('section-page-name').textContent = page.title;
  $('section-error').textContent = '';
  const position = $('section-position');
  position.innerHTML = '<option value="__first__">At the beginning</option>';
  page.sections.forEach((section, index) => {
    const option = document.createElement('option');
    option.value = section.id;
    option.textContent = `After ${section.props?.heading || section.type} (section ${index + 1})`;
    position.append(option);
  });
  if (page.sections.length) position.value = page.sections.at(-1).id;
  $('section-modal').classList.remove('hidden');
  $('section-heading').focus();
}
function closeSectionLibrary() {
  $('section-modal').classList.add('hidden');
  $('section-error').textContent = '';
}
function nextComponentId(type) {
  const used = new Set((currentTheme?.pages || []).flatMap((page) => page.sections.map((section) => section.id)));
  const base = `${$('page').value}_${type}`;
  let id = base,
    index = 2;
  while (used.has(id)) id = `${base}_${index++}`;
  return id;
}
async function addSection(event) {
  event.preventDefault();
  const button = $('section-submit');
  try {
    button.disabled = true;
    const props = structuredClone(sectionDefaults[sectionType]);
    props.heading = $('section-heading').value.trim();
    if (sectionType === 'collection') {
      props.post_type = $('section-post-type').value;
      props.style =
        $('section-style').value ||
        { carousel: 'carousel-cards', slideshow: 'slideshow-hero' }[sectionDisplay] ||
        'cards-clean';
    }
    if (sectionType === 'product-grid') props.display = sectionDisplay || 'grid';
    const component = { id: nextComponentId(sectionType), type: sectionType, variant: null, props, children: [] };
    await request('/operations', {
      method: 'POST',
      body: JSON.stringify({
        operations: [
          { op: 'add', target: `${$('page').value}.sections`, value: component, after: $('section-position').value },
        ],
      }),
    });
    closeSectionLibrary();
    await loadTheme();
    status(`Added ${sectionDisplay || sectionType} section`);
  } catch (error) {
    $('section-error').textContent = error.message;
  } finally {
    button.disabled = false;
  }
}
async function removeSelectedSection() {
  const id = $('component').value;
  if (!id) {
    status('Select a section in the preview first', true);
    return;
  }
  if (!confirm('Remove this section? You can restore it with Undo.')) return;
  try {
    await request('/operations', {
      method: 'POST',
      body: JSON.stringify({ operations: [{ op: 'remove', target: `${$('page').value}.${id}` }] }),
    });
    await loadTheme();
    status('Section removed. Use Undo to restore it.');
  } catch (error) {
    status(error.message, true);
  }
}
function manualTheme() {
  const name = $('new-name').value.trim(),
    description = $('new-description').value.trim();
  let titles = $('new-pages')
    .value.split(',')
    .map((x) => x.trim())
    .filter(Boolean);
  if (!titles.length) titles = ['Home'];
  if (!titles.some((x) => x.toLowerCase() === 'home')) titles.unshift('Home');
  const used = new Set(),
    pages = titles.map((title, index) => {
      let id = title.toLowerCase() === 'home' ? 'home' : slug(title),
        base = id,
        n = 2;
      while (used.has(id)) id = `${base}-${n++}`;
      used.add(id);
      const path = id === 'home' ? '/' : `/${id}`;
      return {
        id,
        path,
        title,
        description: '',
        settings: {},
        sections: [
          {
            id: `${id}_hero_01`,
            type: 'hero',
            props: {
              heading: id === 'home' ? `Welcome to ${name}` : title,
              description: id === 'home' ? description : `Learn more about ${title.toLowerCase()}.`,
              button: { text: 'Contact us', url: '/contact' },
            },
            children: [],
          },
          {
            id: `${id}_text_01`,
            type: 'text',
            props: {
              heading: `About ${title}`,
              content: description || `Add your ${title.toLowerCase()} content here.`,
            },
            children: [],
          },
        ],
      };
    });
  return {
    theme: { name: $('new-id').value.trim(), version: 1, engine_version: '1.0.0' },
    site: { name, description, language: 'en', locale: 'en-NG' },
    settings: {},
    design: {
      colors: {
        primary: '#2563eb',
        secondary: '#0f172a',
        background: '#ffffff',
        surface: '#f8fafc',
        text: '#172033',
        muted: '#64748b',
      },
      typography: { heading: 'Inter', body: 'Inter' },
    },
    navigation: pages.map((p) => ({ label: p.title, path: p.path })),
    assets: {},
    content: {},
    pages,
  };
}
async function createTheme(event, download = false) {
  event?.preventDefault();
  const button = download ? $('template-download') : $('create-submit');
  try {
    const generatedName = generatedSiteName();
    if (!$('new-name').value.trim()) $('new-name').value = generatedName;
    if (!$('new-id').value.trim()) refreshGeneratedThemeId(true);
    const id = $('new-id').value.trim();
    if (!$('create-form').reportValidity()) return;
    button.disabled = true;
    $('create-error').textContent = '';
    let created;
    if (createMode === 'ai') {
      const instruction = $('new-prompt').value.trim();
      if (!instruction) throw new Error('Describe the website you want AI to create.');
      created = await fetchJson(`/api/themes/${encodeURIComponent(id)}/ai-create`, {
        method: 'POST',
        body: JSON.stringify({
          instruction: `${instruction}\nOrganization: ${generatedName}. Description: ${$('new-description').value.trim()}.`,
        }),
      });
    } else if (createMode === 'template') {
      created = await fetchJson(`/api/themes/${encodeURIComponent(id)}/from-template`, {
        method: 'POST',
        body: JSON.stringify({
          template_id: selectedTemplate,
          site_name: generatedName,
          description: $('new-description').value.trim(),
        }),
      });
    } else
      created = await fetchJson(`/api/themes/${encodeURIComponent(id)}`, {
        method: 'POST',
        body: JSON.stringify(manualTheme()),
      });
    closeCreate();
    $('create-form').reset();
    themeIdWasEdited = false;
    $('new-pages').value = 'Home, About, Services, Contact';
    setMode('manual');
    await refreshThemes(id);
    status(`Created ${created.site.name}${download ? ' — your ZIP download is starting.' : ''}`);
    if (download) window.location.assign(`/api/themes/${encodeURIComponent(id)}/export`);
  } catch (error) {
    $('create-error').textContent = error.message;
  } finally {
    button.disabled = false;
  }
}
$('frame').addEventListener('load', () => {
  const doc = $('frame').contentDocument;
  if (!doc) return;
  doc.querySelectorAll('a[href]').forEach((link) =>
    link.addEventListener('click', (event) => {
      const href = link.getAttribute('href');
      if (!href || href.startsWith('#')) return;
      const page = currentTheme?.pages.find((item) => item.path === href);
      if (page) {
        event.preventDefault();
        event.stopPropagation();
        selectPage(page.id);
      }
    }),
  );
  doc.querySelectorAll('[data-pc-id]').forEach((node) =>
    node.addEventListener('click', (event) => {
      event.preventDefault();
      doc.querySelectorAll('.selected').forEach((x) => x.classList.remove('selected'));
      node.classList.add('selected');
      $('component').value = node.dataset.pcId;
      $('heading').value = node.querySelector('h1,h2,h3')?.textContent || '';
      status(`Selected ${node.dataset.pcType}: ${node.dataset.pcId}`);
    }),
  );
});
$('theme').onchange = loadTheme;
$('page').onchange = loadPreview;
$('load').onclick = loadTheme;
$('apply').onclick = async () => {
  try {
    const id = $('component').value;
    if (!id) throw new Error('Select a component first');
    await request('/operations', {
      method: 'POST',
      body: JSON.stringify({
        operations: [{ op: 'replace', target: `${$('page').value}.${id}.props.heading`, value: $('heading').value }],
      }),
    });
    await loadTheme();
  } catch (e) {
    status(e.message, true);
  }
};
$('ai-edit').onclick = async () => {
  const button = $('ai-edit');
  try {
    const instruction = $('instruction').value.trim();
    if (!instruction) throw new Error('Enter an AI instruction');
    button.disabled = true;
    status('AI is preparing a structured edit…');
    const result = await request('/ai-edit', {
      method: 'POST',
      body: JSON.stringify({ instruction, page: $('page').value, component: $('component').value || null }),
    });
    await loadTheme();
    status(`Applied ${result.operations.length} AI operation(s)`);
  } catch (e) {
    status(e.message, true);
  } finally {
    button.disabled = false;
  }
};
$('undo').onclick = async () => {
  try {
    await request('/undo', { method: 'POST', body: '{}' });
    await loadTheme();
  } catch (e) {
    status(e.message, true);
  }
};
$('redo').onclick = async () => {
  try {
    await request('/redo', { method: 'POST', body: '{}' });
    await loadTheme();
  } catch (e) {
    status(e.message, true);
  }
};
async function openLogs() {
  try {
    $('logs-modal').classList.remove('hidden');
    $('log-list').textContent = 'Loading…';
    $('log-detail').textContent = 'Select a request to inspect it.';
    const data = await fetchJson('/api/ai-logs');
    $('log-list').innerHTML = '';
    if (!data.logs.length) {
      $('log-list').textContent = 'No AI requests have been recorded yet.';
      return;
    }
    data.logs.forEach((log) => {
      const button = document.createElement('button');
      button.className = `log-item ${log.status}`;
      button.textContent = `${log.status === 'succeeded' ? '✓' : '✕'} ${log.action} · ${new Date(log.created_at).toLocaleString()}\n${log.model} · ${log.duration_ms} ms`;
      button.onclick = async () => {
        $('log-detail').textContent = 'Loading…';
        try {
          $('log-detail').textContent = JSON.stringify(
            await fetchJson(`/api/ai-logs/${encodeURIComponent(log.id)}`),
            null,
            2,
          );
        } catch (error) {
          $('log-detail').textContent = error.message;
        }
      };
      $('log-list').append(button);
    });
  } catch (error) {
    $('log-list').textContent = error.message;
  }
}
$('ai-logs').onclick = openLogs;
$('close-logs').onclick = () => $('logs-modal').classList.add('hidden');
$('logs-modal').addEventListener('click', (event) => {
  if (event.target === $('logs-modal')) $('logs-modal').classList.add('hidden');
});
$('html-preview').onclick = () => {
  previewMode = previewMode === 'html' ? 'editor' : 'html';
  loadPreview();
};
$('delete-theme').onclick = deleteTheme;
$('add-section').onclick = openSectionLibrary;
document
  .querySelectorAll('.section-type')
  .forEach((button) => (button.onclick = () => chooseSectionType(button.dataset.type, button.dataset.display || '')));
$('section-heading').required = false;
document.querySelector('label[for="section-heading"]').textContent = 'Section title (optional)';
$('cancel-section').onclick = closeSectionLibrary;
$('section-form').onsubmit = addSection;
$('section-modal').addEventListener('click', (event) => {
  if (event.target === $('section-modal')) closeSectionLibrary();
});
const removeButton = document.createElement('button');
removeButton.id = 'remove-section';
removeButton.className = 'muted';
removeButton.textContent = 'Remove selected section';
removeButton.style.cssText = 'margin-top:8px;width:100%';
removeButton.onclick = removeSelectedSection;
$('apply').after(removeButton);
const positionLabel = document.createElement('label');
positionLabel.htmlFor = 'section-position';
positionLabel.textContent = 'Place section';
const positionSelect = document.createElement('select');
positionSelect.id = 'section-position';
$('section-error').before(positionLabel, positionSelect);
const blogOption = [...$('section-post-type').options].find((option) => option.value === 'post');
if (blogOption) blogOption.value = 'blog-post';
const designStyle = document.createElement('style');
designStyle.textContent =
  '.design-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.design-grid label{margin-top:6px}.design-grid input[type=color]{height:44px;padding:4px}.preview-modes{display:flex;gap:4px}.preview-modes button{padding:7px 9px;background:#e2e8f0;color:#334155}.preview-modes button.active{background:#2563eb;color:#fff}.preview.phone{max-width:430px;margin:auto}.preview.tablet{max-width:820px;margin:auto}.suggestion-box{background:#f1f5f9;border-radius:8px;padding:12px;max-height:220px;overflow:auto;white-space:pre-wrap}.advanced-note{font-size:12px;color:#64748b}.design-section{border-top:1px solid #e2e8f0;margin-top:18px;padding-top:12px}@media(max-width:650px){.design-grid{grid-template-columns:1fr}}';
document.head.append(designStyle);
document.body.insertAdjacentHTML(
  'beforeend',
  '<div id="design-modal" class="modal hidden"><form id="design-form" class="dialog wide"><h2>Design workspace</h2><p>Update global styling, the selected section, or ask AI for a style direction.</p><div class="design-grid"><label>Primary color<input id="design-primary" type="color"></label><label>Secondary color<input id="design-secondary" type="color"></label><label>Background<input id="design-background" type="color"></label><label>Surface color<input id="design-surface" type="color"></label><label>Text color<input id="design-text" type="color"></label><label>Muted text<input id="design-muted" type="color"></label><label>Heading font<select id="design-heading-font"><option>Inter</option><option>Manrope</option><option>Georgia</option><option>Poppins</option><option>Montserrat</option></select></label><label>Body font<select id="design-body-font"><option>Inter</option><option>Arial</option><option>Georgia</option><option>Roboto</option><option>Open Sans</option></select></label><label>Content width<input id="design-width" type="range" min="720" max="1600"></label><label>Section spacing<input id="design-spacing" type="range" min="32" max="180"></label><label>Button radius<input id="design-radius" type="range" min="0" max="40"></label></div><div id="section-design" class="design-section"><h3>Selected section style</h3><div class="design-grid"><label>Variant<select id="section-variant"><option value="">Default</option><option value="centered">Centered</option><option value="split">Split</option></select></label><label>Alignment<select id="section-alignment"><option>left</option><option>center</option><option>right</option></select></label><label>Spacing<select id="section-spacing"><option>compact</option><option selected>standard</option><option>spacious</option></select></label><label>Background<input id="section-background" type="color"></label></div></div><div class="design-section"><h3>AI style assistant</h3><textarea id="style-prompt" rows="3" placeholder="Make this polished, premium and accessible"></textarea><button id="suggest-style" type="button" class="ai" style="margin-top:8px">Suggest style</button><pre id="style-suggestion" class="suggestion-box hidden"></pre><div id="suggest-actions" class="buttons hidden"><button id="preview-style" type="button">Preview suggestion</button><button id="apply-style" type="button" class="new">Apply suggestion</button></div></div><div class="design-section"><h3>Advanced custom CSS</h3><p class="advanced-note">Optional. Imports, scripts, HTML and unsafe URL expressions are blocked.</p><textarea id="custom-css" rows="6" placeholder=".pc-header { border-bottom-width: 2px; }"></textarea></div><div id="design-error" class="error"></div><div class="dialog-actions"><button id="cancel-design" type="button" class="muted">Cancel</button><button id="save-design" type="submit">Save design</button></div></form></div>',
);
const designButton = document.createElement('button');
designButton.id = 'open-design';
designButton.textContent = 'Design';
designButton.className = 'ai';
document.querySelector('.toolbar-actions').prepend(designButton);
const modes = document.createElement('div');
modes.className = 'preview-modes';
modes.innerHTML =
  '<button data-mode="desktop" class="active">Desktop</button><button data-mode="tablet">Tablet</button><button data-mode="phone">Phone</button>';
document.querySelector('.toolbar-actions').before(modes);
modes.querySelectorAll('button').forEach(
  (button) =>
    (button.onclick = () => {
      modes.querySelectorAll('button').forEach((item) => item.classList.toggle('active', item === button));
      document.querySelector('.preview').classList.remove('tablet', 'phone');
      if (button.dataset.mode !== 'desktop') document.querySelector('.preview').classList.add(button.dataset.mode);
    }),
);
let suggestedStyleOperations = [];
const designValue = (path, fallback) => path.reduce((value, key) => value?.[key], currentTheme?.design) ?? fallback;
function validHex(value, fallback) {
  return /^#[0-9a-f]{6}$/i.test(value || '') ? value : fallback;
}
function openDesign() {
  if (!currentTheme) {
    status('Select a theme first', true);
    return;
  }
  const component = currentTheme.pages
    .find((page) => page.id === $('page').value)
    ?.sections.find((section) => section.id === $('component').value);
  $('design-primary').value = validHex(designValue(['colors', 'primary']), '#2563eb');
  $('design-secondary').value = validHex(designValue(['colors', 'secondary']), '#0f172a');
  $('design-background').value = validHex(designValue(['colors', 'background']), '#ffffff');
  $('design-surface').value = validHex(designValue(['colors', 'surface']), '#f1f5f9');
  $('design-text').value = validHex(designValue(['colors', 'text']), '#172033');
  $('design-muted').value = validHex(designValue(['colors', 'muted']), '#64748b');
  $('design-heading-font').value = designValue(['typography', 'heading'], 'Inter');
  $('design-body-font').value = designValue(['typography', 'body'], 'Inter');
  $('design-width').value = designValue(['layout', 'max_width'], 1160);
  $('design-spacing').value = designValue(['layout', 'section_spacing'], 96);
  $('design-radius').value = designValue(['buttons', 'radius'], 10);
  $('section-design').classList.toggle('hidden', !component);
  $('section-variant').value = component?.variant || '';
  $('section-alignment').value = component?.props?._style?.alignment || 'left';
  $('section-spacing').value = component?.props?._style?.spacing || 'standard';
  $('section-background').value = validHex(component?.props?._style?.background, '#ffffff');
  $('custom-css').value = designValue(['custom_css'], '');
  $('design-error').textContent = '';
  $('style-suggestion').classList.add('hidden');
  $('suggest-actions').classList.add('hidden');
  suggestedStyleOperations = [];
  $('design-modal').classList.remove('hidden');
}
function closeDesign() {
  $('design-modal').classList.add('hidden');
  if ($('frame').srcdoc) {
    $('frame').srcdoc = '';
    loadPreview();
  }
}
function manualDesignOperations() {
  const fields = [
    ['design.colors.primary', $('design-primary').value],
    ['design.colors.secondary', $('design-secondary').value],
    ['design.colors.background', $('design-background').value],
    ['design.colors.surface', $('design-surface').value],
    ['design.colors.text', $('design-text').value],
    ['design.colors.muted', $('design-muted').value],
    ['design.typography.heading', $('design-heading-font').value],
    ['design.typography.body', $('design-body-font').value],
    ['design.layout.max_width', Number($('design-width').value)],
    ['design.layout.section_spacing', Number($('design-spacing').value)],
    ['design.buttons.radius', Number($('design-radius').value)],
    ['design.custom_css', $('custom-css').value],
  ];
  const operations = fields.map(([target, value]) => ({ op: 'update', target, value }));
  const id = $('component').value;
  if (id && !$('section-design').classList.contains('hidden'))
    operations.push(
      { op: 'update', target: `${$('page').value}.${id}.variant`, value: $('section-variant').value },
      { op: 'update', target: `${$('page').value}.${id}.props._style.alignment`, value: $('section-alignment').value },
      { op: 'update', target: `${$('page').value}.${id}.props._style.spacing`, value: $('section-spacing').value },
      {
        op: 'update',
        target: `${$('page').value}.${id}.props._style.background`,
        value: $('section-background').value,
      },
    );
  return operations;
}
async function saveDesign(event) {
  event.preventDefault();
  try {
    await request('/operations', { method: 'POST', body: JSON.stringify({ operations: manualDesignOperations() }) });
    closeDesign();
    await loadTheme();
    status('Design updated');
  } catch (error) {
    $('design-error').textContent = error.message;
  }
}
async function suggestStyle() {
  const button = $('suggest-style');
  try {
    button.disabled = true;
    $('design-error').textContent = '';
    const instruction = $('style-prompt').value.trim();
    if (!instruction) throw new Error('Describe the style direction you want.');
    const result = await request('/ai-suggest', {
      method: 'POST',
      body: JSON.stringify({ instruction, page: $('page').value, component: $('component').value || null }),
    });
    suggestedStyleOperations = result.operations;
    $('style-suggestion').textContent = JSON.stringify(result.operations, null, 2);
    $('style-suggestion').classList.remove('hidden');
    $('suggest-actions').classList.remove('hidden');
  } catch (error) {
    $('design-error').textContent = error.message;
  } finally {
    button.disabled = false;
  }
}
async function previewSuggestedStyle() {
  try {
    const response = await fetch(api() + '/design-preview', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ page: $('page').value, operations: suggestedStyleOperations }),
    });
    const html = await response.text();
    if (!response.ok) {
      let message = 'Preview failed';
      try {
        message = JSON.parse(html).error?.message || message;
      } catch {}
      throw new Error(message);
    }
    $('frame').srcdoc = html;
    status('Previewing AI suggestion — it is not saved yet');
  } catch (error) {
    $('design-error').textContent = error.message;
  }
}
async function applySuggestedStyle() {
  try {
    await request('/operations', { method: 'POST', body: JSON.stringify({ operations: suggestedStyleOperations }) });
    closeDesign();
    await loadTheme();
    status('AI style suggestion applied');
  } catch (error) {
    $('design-error').textContent = error.message;
  }
}
designButton.onclick = openDesign;
$('cancel-design').onclick = closeDesign;
$('design-form').onsubmit = saveDesign;
$('suggest-style').onclick = suggestStyle;
$('preview-style').onclick = previewSuggestedStyle;
$('apply-style').onclick = applySuggestedStyle;
$('design-modal').addEventListener('click', (event) => {
  if (event.target === $('design-modal')) closeDesign();
});
document.body.insertAdjacentHTML(
  'beforeend',
  '<div id="inspector-modal" class="modal hidden"><form id="inspector-form" class="dialog"><h2>Edit <span id="inspector-type">section</span></h2><p>Edit content and media for this section. Style and layout remain available in Design.</p><label>Heading<input id="inspect-heading"></label><div id="inspect-description-wrap"><label>Description / text<textarea id="inspect-description" rows="5"></textarea></label></div><div id="inspect-button-wrap"><label>Button text<input id="inspect-button-text"></label><label>Button URL<input id="inspect-button-url" placeholder="/contact"></label></div><div id="inspect-collection-wrap" class="hidden"><label>Content type<select id="inspect-post-type"><option value="service">Services</option><option value="blog-post">Blog posts</option><option value="portfolio">Portfolio</option><option value="testimonial">Testimonials</option></select></label><label>Columns<select id="inspect-columns"><option>2</option><option selected>3</option><option>4</option></select></label><label>Items per page<input id="inspect-page-size" type="number" min="1" max="100"></label></div><label>Icon<select id="inspect-icon"><option value="">No icon</option><option value="star">Star</option><option value="check">Check</option><option value="bolt">Bolt</option><option value="heart">Heart</option><option value="arrow">Arrow</option><option value="shield">Shield</option></select></label><label>Image<select id="inspect-image"></select></label><label>Image alt text<input id="inspect-image-alt"></label><label>Upload new image<input id="inspect-upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml"></label><div id="inspector-error" class="error"></div><div class="dialog-actions"><button id="cancel-inspector" type="button" class="muted">Cancel</button><button type="submit">Save section</button></div></form></div>',
);
$('inspect-collection-wrap').insertAdjacentHTML(
  'beforeend',
  '<label>Optional top-left label<input id="inspect-style-label" placeholder="e.g. Customer stories — leave blank to hide"></label><label>Optional top-right label<input id="inspect-content-label" placeholder="e.g. Featured — leave blank to hide"></label><label>Post display<select id="inspect-display"><option value="cards">Cards</option><option value="grid">Simple grid</option><option value="list">List</option><option value="carousel">Horizontal carousel</option><option value="slideshow">Slideshow</option><option value="featured">Featured first post</option></select></label><label><input id="inspect-show-image" type="checkbox" style="width:auto"> Show post images</label>',
);
const postTypes = {
  service: 'Services',
  'team-member': 'Team members',
  product: 'Products',
  'blog-post': 'Blog posts',
  portfolio: 'Portfolio',
  slideshow: 'Slideshows',
  testimonial: 'Testimonials',
  metric: 'Metrics',
  'gallery-item': 'Gallery items',
  feature: 'Features',
  pricing: 'Pricing',
  'call-to-action': 'Calls to action',
};
$('inspect-post-type').innerHTML = '';
Object.entries(postTypes).forEach(([value, label]) => {
  const option = document.createElement('option');
  option.value = value;
  option.textContent = label;
  $('inspect-post-type').append(option);
});
$('section-post-type').innerHTML = '';
Object.entries(postTypes).forEach(([value, label]) => {
  const option = document.createElement('option');
  option.value = value;
  option.textContent = label;
  $('section-post-type').append(option);
});
$('collection-fields').insertAdjacentHTML(
  'beforeend',
  '<label for="section-style">Presentation style</label><select id="section-style"></select><small>Recommended styles appear first, but every design can be used with every content type.</small>',
);
function populateCollectionStyles(select, postType, selected = '') {
  if (!select) return;
  select.innerHTML = '';
  const recommended = collectionStyleCatalog.recommended[postType] || [],
    byId = Object.fromEntries(collectionStyleCatalog.styles.map((style) => [style.id, style]));
  const appendGroup = (label, ids) => {
    const group = document.createElement('optgroup');
    group.label = label;
    ids.forEach((id) => {
      const style = byId[id];
      if (!style) return;
      const option = document.createElement('option');
      option.value = id;
      option.textContent = style.label;
      group.append(option);
    });
    if (group.children.length) select.append(group);
  };
  appendGroup(`Recommended for ${postTypes[postType] || postType}`, recommended);
  appendGroup(
    'All other presentation styles',
    collectionStyleCatalog.styles.map((style) => style.id).filter((id) => !recommended.includes(id)),
  );
  if (selected && byId[selected]) select.value = selected;
  else if (recommended[0]) select.value = recommended[0];
}
async function loadCollectionStyles() {
  collectionStyleCatalog = await fetchJson('/api/collection-styles');
  populateCollectionStyles($('section-style'), $('section-post-type').value);
}
$('section-post-type').onchange = () => populateCollectionStyles($('section-style'), $('section-post-type').value);
$('inspect-post-type').onchange = () => {
  const section = selectedSection();
  if (section?.type === 'collection')
    populateCollectionStyles($('inspect-preset'), $('inspect-post-type').value, section.props?.style || '');
};
const presetWrap = document.createElement('div');
presetWrap.className = 'design-section';
presetWrap.innerHTML =
  '<h3>Ready-made design</h3><label>Design preset<select id="inspect-preset"></select></label><label>Ask AI for a component design<textarea id="component-design-prompt" rows="2" placeholder="Turn this into an elegant image carousel"></textarea></label><button id="suggest-component-design" type="button" class="ai" style="margin-top:8px">Suggest component design</button><pre id="component-design-result" class="suggestion-box hidden"></pre><div id="component-design-actions" class="buttons hidden"><button id="preview-component-design" type="button">Preview</button><button id="apply-component-design" type="button" class="new">Apply</button></div>';
$('section-design').append(presetWrap);
[$('inspect-display'), $('inspect-show-image'), $('inspect-columns')].forEach((control) => {
  const label = control.closest('label');
  label.classList.add('collection-design-only');
  presetWrap.querySelector('h3').after(label);
});
const componentPresets = {
  hero: [
    ['default', 'Default'],
    ['centered', 'Centered'],
    ['split', 'Split image'],
    ['image-background', 'Image background'],
  ],
  text: [
    ['default', 'Standard'],
    ['narrow', 'Narrow editorial'],
    ['two-column', 'Two columns'],
    ['feature', 'Feature block'],
  ],
  cta: [
    ['default', 'Standard'],
    ['banner', 'Full-width banner'],
    ['card', 'Card'],
    ['split', 'Split'],
  ],
  collection: [
    ['cards', 'Cards'],
    ['grid', 'Simple grid'],
    ['list', 'List'],
    ['carousel', 'Interactive carousel'],
    ['slideshow', 'Interactive slideshow'],
    ['featured', 'Featured first post'],
  ],
  'product-grid': [
    ['grid', 'Product grid'],
    ['carousel', 'Product carousel'],
    ['slideshow', 'Product slideshow'],
  ],
};
let componentDesignOperations = [];
function selectedSection() {
  return currentTheme?.pages
    .find((page) => page.id === $('page').value)
    ?.sections.find((section) => section.id === $('component').value);
}
function populateAssetSelect(selected = '') {
  const select = $('inspect-image');
  select.innerHTML = '<option value="">No image</option>';
  Object.entries(currentTheme?.assets || {}).forEach(([id, asset]) => {
    const option = document.createElement('option');
    option.value = `asset:${id}`;
    option.textContent = asset.alt || id;
    select.append(option);
  });
  if (selected && ![...select.options].some((option) => option.value === selected)) {
    const option = document.createElement('option');
    option.value = selected;
    option.textContent = selected;
    select.append(option);
  }
  select.value = selected || '';
}
function openInspector() {
  const section = selectedSection();
  if (!section) {
    status('Select a section first', true);
    return;
  }
  const props = section.props || {};
  $('inspector-type').textContent = section.type;
  $('inspect-heading').value = props.heading || '';
  $('inspect-description').value =
    section.type === 'text' ? props.content || '' : props.description || props.text || '';
  $('inspect-button-text').value = props.button?.text || '';
  $('inspect-button-url').value = props.button?.url || '';
  const canonicalType =
    { post: 'blog-post', posts: 'blog-post', blog_posts: 'blog-post', services: 'service' }[props.post_type] ||
    props.post_type ||
    'service';
  $('inspect-post-type').value = canonicalType;
  $('inspect-columns').value = props.columns || 3;
  $('inspect-page-size').value = props.page_size || 6;
  $('inspect-style-label').value = props.style_label || '';
  $('inspect-content-label').value = props.content_label || '';
  $('inspect-display').value = props.display || 'cards';
  $('inspect-show-image').checked = Boolean(props.show_image);
  $('inspect-icon').value = props.icon || '';
  $('inspect-image-alt').value = props.image_alt || '';
  $('inspect-collection-wrap').classList.toggle('hidden', section.type !== 'collection');
  $('inspect-button-wrap').classList.toggle('hidden', !['hero', 'cta'].includes(section.type));
  $('inspect-description-wrap').classList.toggle('hidden', section.type === 'collection');
  const preset = $('inspect-preset');
  preset.innerHTML = '';
  (componentPresets[section.type] || []).forEach(([value, label]) => {
    const option = document.createElement('option');
    option.value = value;
    option.textContent = label;
    preset.append(option);
  });
  preset.value = section.type === 'collection' ? props.display || 'cards' : section.variant || 'default';
  populateAssetSelect(props.image || '');
  $('inspect-upload').value = '';
  $('inspector-error').textContent = '';
  $('component-design-result').classList.add('hidden');
  $('component-design-actions').classList.add('hidden');
  componentDesignOperations = [];
  $('inspector-modal').classList.remove('hidden');
}
function closeInspector() {
  $('inspector-modal').classList.add('hidden');
}
async function uploadInspectorAsset() {
  const file = $('inspect-upload').files[0];
  if (!file) return $('inspect-image').value;
  const dataUrl = await new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result);
    reader.onerror = () => reject(new Error('Unable to read image'));
    reader.readAsDataURL(file);
  });
  const id = slug(file.name.replace(/\.[^.]+$/, '')) + '-' + Date.now().toString(36);
  const result = await request('/assets', {
    method: 'POST',
    body: JSON.stringify({ id, alt: $('inspect-image-alt').value.trim(), data_url: dataUrl }),
  });
  currentTheme = result.theme;
  return `asset:${id}`;
}
async function saveInspector(event) {
  event.preventDefault();
  const section = selectedSection();
  if (!section) return;
  try {
    const image = await uploadInspectorAsset();
    const base = `${$('page').value}.${section.id}.props`;
    const operations = [
      { op: 'update', target: `${base}.heading`, value: $('inspect-heading').value },
      { op: 'update', target: `${base}.icon`, value: $('inspect-icon').value },
      { op: 'update', target: `${base}.image`, value: image },
      { op: 'update', target: `${base}.image_alt`, value: $('inspect-image-alt').value },
    ];
    if (section.type === 'text')
      operations.push({ op: 'update', target: `${base}.content`, value: $('inspect-description').value });
    else if (section.type === 'cta')
      operations.push({ op: 'update', target: `${base}.text`, value: $('inspect-description').value });
    else if (section.type === 'hero')
      operations.push({ op: 'update', target: `${base}.description`, value: $('inspect-description').value });
    if (['hero', 'cta'].includes(section.type))
      operations.push(
        { op: 'update', target: `${base}.button.text`, value: $('inspect-button-text').value },
        { op: 'update', target: `${base}.button.url`, value: $('inspect-button-url').value },
      );
    if (section.type === 'collection')
      operations.push(
        { op: 'update', target: `${base}.post_type`, value: $('inspect-post-type').value },
        { op: 'update', target: `${base}.page_size`, value: Number($('inspect-page-size').value) },
        { op: 'update', target: `${base}.style_label`, value: $('inspect-style-label').value.trim() },
        { op: 'update', target: `${base}.content_label`, value: $('inspect-content-label').value.trim() },
      );
    await request('/operations', { method: 'POST', body: JSON.stringify({ operations }) });
    closeInspector();
    await loadTheme();
    status('Section content updated');
  } catch (error) {
    $('inspector-error').textContent = error.message;
  }
}
async function sectionAction(action, id) {
  $('component').value = id;
  const page = currentTheme.pages.find((item) => item.id === $('page').value),
    index = page.sections.findIndex((section) => section.id === id);
  if (action === 'edit') {
    openInspector();
    return;
  }
  if (action === 'delete') {
    await removeSelectedSection();
    return;
  }
  try {
    if (['carousel', 'slideshow'].includes(action)) {
      const section = page.sections[index],
        style = action === 'carousel' ? 'carousel-cards' : 'slideshow-hero',
        operations = [
          {
            op: 'update',
            target: `${page.id}.${id}.props.${section.type === 'collection' ? 'style' : 'display'}`,
            value: section.type === 'collection' ? style : action,
          },
          { op: 'update', target: `${page.id}.${id}.props.autoplay`, value: true },
        ];
      await request('/operations', { method: 'POST', body: JSON.stringify({ operations }) });
      await loadTheme();
      status(`Section changed to ${action}`);
      return;
    }
    if (action === 'duplicate') {
      const copy = structuredClone(page.sections[index]);
      copy.id = nextComponentId(copy.type);
      await request('/operations', {
        method: 'POST',
        body: JSON.stringify({ operations: [{ op: 'add', target: `${page.id}.sections`, after: id, value: copy }] }),
      });
    } else {
      const destination =
        action === 'up' ? (index <= 1 ? '__first__' : page.sections[index - 2].id) : page.sections[index + 1]?.id;
      if (destination === undefined) return;
      await request('/operations', {
        method: 'POST',
        body: JSON.stringify({ operations: [{ op: 'move', target: `${page.id}.${id}`, after: destination }] }),
      });
    }
    await loadTheme();
    status(action === 'duplicate' ? 'Section duplicated' : 'Section moved');
  } catch (error) {
    status(error.message, true);
  }
}
$('frame').addEventListener('load', () => {
  const doc = $('frame').contentDocument;
  if (!doc) return;
  const style = doc.createElement('style');
  style.textContent =
    '[data-pc-id]{position:relative;cursor:pointer;transition:outline-color .15s}[data-pc-id]:hover{outline:3px solid #7c3aed!important;outline-offset:-3px}.pc-editor-tools{position:absolute;z-index:9999;top:8px;right:8px;display:none;flex-wrap:wrap;gap:4px;max-width:min(620px,calc(100% - 16px));padding:5px;background:#111827;border-radius:8px;box-shadow:0 8px 24px #0004}.pc-editor-tools button{border:0;border-radius:5px;background:#374151;color:white;padding:6px 8px;font:12px system-ui;cursor:pointer}.pc-editor-tools button:first-child{background:#7c3aed}.pc-editor-tools button:nth-child(2){background:#2563eb}.pc-editor-tools button[data-layout]{background:#047857}[data-pc-id]:hover>.pc-editor-tools{display:flex}.pc-section-icon{display:inline-grid;place-items:center;width:44px;height:44px;margin-bottom:16px;border-radius:12px;background:var(--pc-primary);color:#fff;font-size:22px}';
  doc.head.append(style);
  doc.querySelectorAll('[data-pc-id]').forEach((node) => {
    const tools = doc.createElement('div'),
      section = currentTheme?.pages
        .find((page) => page.id === $('page').value)
        ?.sections.find((item) => item.id === node.dataset.pcId);
    tools.className = 'pc-editor-tools';
    const actions = [
      ['Edit', 'edit'],
      ['Style', 'style'],
    ];
    if (['collection', 'product-grid'].includes(section?.type))
      actions.push(['Make carousel', 'carousel'], ['Make slideshow', 'slideshow']);
    actions.push(['↑', 'up'], ['↓', 'down'], ['Duplicate', 'duplicate'], ['Delete', 'delete']);
    actions.forEach(([label, action]) => {
      const button = doc.createElement('button');
      button.textContent = label;
      if (['carousel', 'slideshow'].includes(action)) button.dataset.layout = 'true';
      button.onclick = (event) => {
        event.preventDefault();
        event.stopPropagation();
        sectionAction(action, node.dataset.pcId);
      };
      tools.append(button);
    });
    node.prepend(tools);
  });
});
const fullEditButton = document.createElement('button');
fullEditButton.textContent = 'Edit full section';
fullEditButton.className = 'ai';
fullEditButton.style.cssText = 'margin-top:8px;width:100%';
fullEditButton.onclick = openInspector;
removeButton.before(fullEditButton);
$('cancel-inspector').onclick = closeInspector;
$('inspector-form').onsubmit = saveInspector;
$('inspector-modal').addEventListener('click', (event) => {
  if (event.target === $('inspector-modal')) closeInspector();
});
async function suggestComponentDesign() {
  const button = $('suggest-component-design');
  try {
    button.disabled = true;
    const instruction = $('component-design-prompt').value.trim();
    if (!instruction) throw new Error('Describe the component design you want.');
    const result = await request('/ai-component-design', {
      method: 'POST',
      body: JSON.stringify({ instruction, page: $('page').value, component: $('component').value }),
    });
    componentDesignOperations = result.operations;
    $('component-design-result').textContent = JSON.stringify(result.operations, null, 2);
    $('component-design-result').classList.remove('hidden');
    $('component-design-actions').classList.remove('hidden');
  } catch (error) {
    $('design-error').textContent = error.message;
  } finally {
    button.disabled = false;
  }
}
async function previewComponentDesign() {
  try {
    const response = await fetch(api() + '/design-preview', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ page: $('page').value, operations: componentDesignOperations }),
    });
    const html = await response.text();
    if (!response.ok) throw new Error(JSON.parse(html).error?.message || 'Preview failed');
    $('frame').srcdoc = html;
    status('Previewing component design — not saved yet');
  } catch (error) {
    $('design-error').textContent = error.message;
  }
}
async function applyComponentDesign() {
  try {
    await request('/operations', { method: 'POST', body: JSON.stringify({ operations: componentDesignOperations }) });
    closeDesign();
    $('frame').srcdoc = '';
    await loadTheme();
    status('AI component design applied');
  } catch (error) {
    $('design-error').textContent = error.message;
  }
}
$('suggest-component-design').onclick = suggestComponentDesign;
$('preview-component-design').onclick = previewComponentDesign;
$('apply-component-design').onclick = applyComponentDesign;
$('inspect-display').onchange = () => {
  $('inspect-preset').value = $('inspect-display').value;
};
$('inspect-preset').onchange = () => {
  const section = selectedSection();
  if (section?.type === 'collection') {
    const style = collectionStyleCatalog.styles.find((item) => item.id === $('inspect-preset').value);
    if (style) $('inspect-show-image').checked = style.image;
  } else if (section?.type === 'product-grid') $('inspect-display').value = $('inspect-preset').value;
};
const htmlTypeButton = document.createElement('button');
htmlTypeButton.type = 'button';
htmlTypeButton.className = 'section-type';
htmlTypeButton.dataset.type = 'html';
htmlTypeButton.innerHTML = '<strong>Custom HTML</strong><span>Sanitized HTML with source/preview editing</span>';
$('section-types').append(htmlTypeButton);
htmlTypeButton.onclick = () => chooseSectionType('html');
[
  ['category-list', 'Category list', 'Dynamic PageCarton categories with images and links', ''],
  ['product-grid', 'Product grid', 'Products with images, prices and links', 'grid'],
  ['product-grid', 'Product carousel', 'Scrollable products with previous and next controls', 'carousel'],
  ['product-grid', 'Product slideshow', 'Autoplay products one at a time', 'slideshow'],
  ['cart', 'Shopping cart', 'Cart summary and checkout action', ''],
].forEach(([type, title, description, display]) => {
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'section-type';
  button.dataset.type = type;
  if (display) button.dataset.display = display;
  button.innerHTML = `<strong>${title}</strong><span>${description}</span>`;
  $('section-types').append(button);
  button.onclick = () => chooseSectionType(type, display);
});
const storeButton = document.createElement('button');
storeButton.id = 'add-store';
storeButton.className = 'ai';
storeButton.style.cssText = 'margin-top:8px;width:100%';
storeButton.textContent = 'Add store pages';
$('add-section').after(storeButton);
async function addStorePages() {
  if (!currentTheme) {
    status('Select a theme first', true);
    return;
  }
  if (!confirm('Add Shop, Cart and Checkout pages to this theme?')) return;
  const definitions = [
    {
      id: 'shop',
      path: '/shop',
      title: 'Shop',
      sections: [
        {
          id: 'shop_hero',
          type: 'hero',
          variant: 'centered',
          props: { heading: 'Shop Our Products', description: 'Discover products selected for you.' },
          children: [],
        },
        {
          id: 'shop_products',
          type: 'product-grid',
          props: {
            heading: 'Featured Products',
            columns: 3,
            page_size: 12,
            show_image: true,
            show_price: true,
            button_text: 'View product',
          },
          children: [],
        },
      ],
    },
    {
      id: 'cart',
      path: '/cart',
      title: 'Cart',
      sections: [
        {
          id: 'cart_summary',
          type: 'cart',
          props: {
            heading: 'Your Shopping Cart',
            empty_text: 'Your cart is empty.',
            checkout_text: 'Proceed to checkout',
          },
          children: [],
        },
      ],
    },
    {
      id: 'checkout',
      path: '/checkout',
      title: 'Checkout',
      sections: [
        {
          id: 'checkout_intro',
          type: 'hero',
          variant: 'centered',
          props: { heading: 'Complete Your Order', description: 'Review your cart and continue to secure checkout.' },
          children: [],
        },
        {
          id: 'checkout_cta',
          type: 'cta',
          props: {
            heading: 'Ready to complete your purchase?',
            text: 'Continue to the PageCarton checkout process.',
            button: { text: 'Checkout', url: '/cart' },
          },
          children: [],
        },
      ],
    },
  ];
  const operations = definitions
    .filter((page) => !currentTheme.pages.some((existing) => existing.path === page.path))
    .map((page) => ({ op: 'add', target: `pages.${page.id}`, value: { ...page, description: '', settings: {} } }));
  operations.push(
    { op: 'update', target: 'settings.ecommerce.enabled', value: true },
    { op: 'update', target: 'settings.ecommerce.currency', value: 'NGN' },
    { op: 'update', target: 'settings.post_viewer', value: true },
    { op: 'update', target: 'settings.post_viewer_types', value: ['product'] },
  );
  try {
    await request('/operations', { method: 'POST', body: JSON.stringify({ operations }) });
    await loadTheme();
    status('Store pages added — use the Shop, Cart and Checkout page tabs to customize them.');
  } catch (error) {
    status(error.message, true);
  }
}
storeButton.onclick = addStorePages;
const htmlEditor = document.createElement('div');
htmlEditor.id = 'inspect-html-wrap';
htmlEditor.className = 'hidden';
htmlEditor.innerHTML =
  '<div class="mode"><button id="html-source-mode" type="button" class="active">HTML source</button><button id="html-preview-mode" type="button">Preview</button></div><textarea id="inspect-html" rows="12"></textarea><div id="inspect-html-preview" class="suggestion-box hidden"></div>';
$('inspect-description-wrap').before(htmlEditor);
$('html-source-mode').onclick = () => {
  $('inspect-html').classList.remove('hidden');
  $('inspect-html-preview').classList.add('hidden');
  $('html-source-mode').classList.add('active');
  $('html-preview-mode').classList.remove('active');
};
$('html-preview-mode').onclick = () => {
  $('inspect-html-preview').innerHTML = $('inspect-html').value;
  $('inspect-html').classList.add('hidden');
  $('inspect-html-preview').classList.remove('hidden');
  $('html-preview-mode').classList.add('active');
  $('html-source-mode').classList.remove('active');
};
const baseOpenInspector = openInspector;
openInspector = function () {
  baseOpenInspector();
  const section = selectedSection();
  if (!section) return;
  const html = section.type === 'html';
  $('inspect-html-wrap').classList.toggle('hidden', !html);
  $('inspect-heading').closest('label').classList.toggle('hidden', html);
  if (html) {
    $('inspect-description-wrap').classList.add('hidden');
    $('inspect-html').value = section.props?.html || '';
    $('html-source-mode').click();
  }
};
async function saveInspectorWithHtml(event) {
  const section = selectedSection();
  if (section?.type !== 'html') return saveInspector(event);
  event.preventDefault();
  try {
    await request('/operations', {
      method: 'POST',
      body: JSON.stringify({
        operations: [
          { op: 'update', target: `${$('page').value}.${section.id}.props.html`, value: $('inspect-html').value },
        ],
      }),
    });
    closeInspector();
    await loadTheme();
    status('HTML section updated');
  } catch (error) {
    $('inspector-error').textContent = error.message;
  }
}
$('inspector-form').onsubmit = saveInspectorWithHtml;
$('section-design')
  .querySelector('.design-grid')
  .insertAdjacentHTML(
    'beforeend',
    '<label>Section width<select id="section-columns"><option value="12">Full width</option><option value="6">Half width</option><option value="4">One third</option><option value="8">Two thirds</option></select></label><label>Background image<select id="section-background-image"></select></label>',
  );
const baseOpenDesign = openDesign;
openDesign = function () {
  baseOpenDesign();
  const component = selectedSection();
  $('section-columns').value = component?.props?._layout?.columns || 12;
  const select = $('section-background-image');
  select.innerHTML = '<option value="">No background image</option>';
  Object.entries(currentTheme?.assets || {}).forEach(([id, asset]) => {
    const option = document.createElement('option');
    option.value = `asset:${id}`;
    option.textContent = asset.alt || id;
    select.append(option);
  });
  select.value = component?.props?._style?.background_image || '';
  const preset = $('inspect-preset');
  preset.innerHTML = '';
  (componentPresets[component?.type] || []).forEach(([value, label]) => {
    const option = document.createElement('option');
    option.value = value;
    option.textContent = label;
    preset.append(option);
  });
  const designedCollection = ['collection', 'product-grid'].includes(component?.type);
  preset.value = designedCollection
    ? component.props?.display || (component.type === 'product-grid' ? 'grid' : 'cards')
    : component?.variant || 'default';
  $('inspect-display').value = component?.props?.display || 'cards';
  $('inspect-show-image').checked = Boolean(component?.props?.show_image);
  $('inspect-columns').value = component?.props?.columns || 3;
  document
    .querySelectorAll('.collection-design-only')
    .forEach((label) => label.classList.toggle('hidden', !designedCollection));
  $('component-design-result').classList.add('hidden');
  $('component-design-actions').classList.add('hidden');
  componentDesignOperations = [];
};
designButton.onclick = openDesign;
const baseManualDesignOperations = manualDesignOperations;
manualDesignOperations = function () {
  const operations = baseManualDesignOperations(),
    id = $('component').value,
    component = selectedSection();
  if (id && !$('section-design').classList.contains('hidden')) {
    const root = `${$('page').value}.${id}`;
    operations.push(
      { op: 'update', target: `${root}.props._layout.columns`, value: Number($('section-columns').value) },
      { op: 'update', target: `${root}.props._style.background_image`, value: $('section-background-image').value },
    );
    if (['collection', 'product-grid'].includes(component?.type))
      operations.push(
        { op: 'update', target: `${root}.props.display`, value: $('inspect-preset').value },
        { op: 'update', target: `${root}.props.show_image`, value: $('inspect-show-image').checked },
        { op: 'update', target: `${root}.props.columns`, value: Number($('inspect-columns').value) },
      );
    else
      operations.push({
        op: 'update',
        target: `${root}.variant`,
        value: $('inspect-preset').value === 'default' ? '' : $('inspect-preset').value,
      });
  }
  return operations;
};
const collectionStyleOpenDesign = openDesign;
openDesign = function () {
  collectionStyleOpenDesign();
  const component = selectedSection();
  if (component?.type === 'collection') {
    populateCollectionStyles(
      $('inspect-preset'),
      component.props?.post_type || 'service',
      component.props?.style || '',
    );
    const style = collectionStyleCatalog.styles.find((item) => item.id === $('inspect-preset').value);
    if (!Object.hasOwn(component.props || {}, 'show_image') && style) $('inspect-show-image').checked = style.image;
    $('inspect-display').closest('label').classList.add('hidden');
  }
};
const collectionStyleOperations = manualDesignOperations;
manualDesignOperations = function () {
  let operations = collectionStyleOperations();
  const component = selectedSection();
  if (component?.type === 'collection') {
    const target = `${$('page').value}.${component.id}.props`;
    operations = operations.filter((operation) => operation.target !== `${target}.display`);
    operations.push({ op: 'update', target: `${target}.style`, value: $('inspect-preset').value });
  }
  return operations;
};
document.body.insertAdjacentHTML(
  'beforeend',
  '<div id="site-settings-modal" class="modal hidden"><form id="site-settings-form" class="dialog"><h2>Brand, navigation & footer</h2><label>Logo image<input id="brand-logo-upload" type="file" accept="image/*"></label><label>Favicon<input id="brand-favicon-upload" type="file" accept="image/*"></label><label>Theme page links<textarea id="navigation-editor" rows="6" placeholder="Home | /\nAbout | /about"></textarea></label><label><input id="dynamic-menu-enabled" type="checkbox" style="width:auto"> Allow additional PageCarton menu links</label><label>PageCarton menu name <small>(optional)</small><input id="dynamic-menu-name" placeholder="Leave blank for the default menu"></label><p class="advanced-note">Theme page links are written directly into the exported navigation. Ayoola_Menu appends links administrators add in PageCarton.</p><label>Footer text<input id="footer-text"></label><label>Footer columns<textarea id="footer-columns" rows="5" placeholder="Company | About our company\nContact | hello@example.com"></textarea></label><div id="site-settings-error" class="error"></div><div class="dialog-actions"><button id="cancel-site-settings" type="button" class="muted">Cancel</button><button type="submit">Save site settings</button></div></form></div>',
);
const siteButton = document.createElement('button');
siteButton.textContent = 'Brand & menus';
siteButton.className = 'muted';
document.querySelector('.toolbar-actions').prepend(siteButton);
function pairsToText(items, left, right) {
  return (items || []).map((item) => `${item[left] || ''} | ${item[right] || ''}`).join('\n');
}
function textToPairs(text, left, right) {
  return text
    .split('\n')
    .map((line) => line.split('|').map((value) => value.trim()))
    .filter((parts) => parts[0])
    .map((parts) => ({ [left]: parts[0], [right]: parts[1] || '' }));
}
function openSiteSettings() {
  $('navigation-editor').value = pairsToText(currentTheme.navigation, 'label', 'path');
  $('dynamic-menu-enabled').checked = currentTheme.settings?.navigation?.dynamic_menu ?? true;
  $('dynamic-menu-name').value = currentTheme.settings?.navigation?.menu_name || '';
  $('footer-text').value = currentTheme.settings?.footer?.text || '';
  $('footer-columns').value = pairsToText(currentTheme.settings?.footer?.columns, 'title', 'content');
  $('site-settings-error').textContent = '';
  $('site-settings-modal').classList.remove('hidden');
}
async function uploadBrandFile(input, prefix) {
  const file = input.files[0];
  if (!file) return null;
  const data = await new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = reject;
      reader.readAsDataURL(file);
    }),
    id = `${prefix}-${Date.now().toString(36)}`;
  await request('/assets', { method: 'POST', body: JSON.stringify({ id, alt: prefix, data_url: data }) });
  return `asset:${id}`;
}
async function saveSiteSettings(event) {
  event.preventDefault();
  try {
    const logo = await uploadBrandFile($('brand-logo-upload'), 'logo'),
      favicon = await uploadBrandFile($('brand-favicon-upload'), 'favicon'),
      operations = [
        { op: 'update', target: 'navigation.all', value: textToPairs($('navigation-editor').value, 'label', 'path') },
        { op: 'update', target: 'settings.navigation.dynamic_menu', value: $('dynamic-menu-enabled').checked },
        { op: 'update', target: 'settings.navigation.menu_name', value: $('dynamic-menu-name').value.trim() },
        { op: 'update', target: 'settings.footer.text', value: $('footer-text').value },
        {
          op: 'update',
          target: 'settings.footer.columns',
          value: textToPairs($('footer-columns').value, 'title', 'content'),
        },
      ];
    if (logo) operations.push({ op: 'update', target: 'design.brand.logo', value: logo });
    if (favicon) operations.push({ op: 'update', target: 'design.brand.favicon', value: favicon });
    await request('/operations', { method: 'POST', body: JSON.stringify({ operations }) });
    $('site-settings-modal').classList.add('hidden');
    await loadTheme();
    status('Brand, theme links, dynamic menu and footer updated');
  } catch (error) {
    $('site-settings-error').textContent = error.message;
  }
}
siteButton.onclick = openSiteSettings;
$('cancel-site-settings').onclick = () => $('site-settings-modal').classList.add('hidden');
$('site-settings-form').onsubmit = saveSiteSettings;
function setDesignWorkspaceMode(sectionOnly) {
  const form = $('design-form'),
    globalGrid = [...form.children].find((child) => child.classList.contains('design-grid'));
  if (globalGrid) globalGrid.classList.toggle('hidden', sectionOnly);
  [...form.children]
    .filter((child) => child.classList.contains('design-section') && child.id !== 'section-design')
    .forEach((child) => child.classList.toggle('hidden', sectionOnly));
  form.querySelector('h2').textContent = sectionOnly
    ? `Style ${selectedSection()?.type || 'section'}`
    : 'Design workspace';
  form.querySelector(':scope > p').textContent = sectionOnly
    ? 'Change this section’s layout, background, preset, and AI-generated presentation.'
    : 'Update global styling, the selected section, or ask AI for a style direction.';
}
function openSectionDesign() {
  if (!selectedSection()) {
    status('Select a section first', true);
    return;
  }
  openDesign();
  setDesignWorkspaceMode(true);
}
const openFullDesign = openDesign;
designButton.onclick = () => {
  openFullDesign();
  setDesignWorkspaceMode(false);
};
const originalSectionAction = sectionAction;
sectionAction = async function (action, id) {
  if (action === 'style') {
    $('component').value = id;
    openSectionDesign();
    return;
  }
  return originalSectionAction(action, id);
};
[$('new-theme'), $('toolbar-new'), $('empty-new')].forEach((button) => (button.onclick = openCreate));
$('cancel-create').onclick = closeCreate;
$('manual-mode').onclick = () => setMode('manual');
$('ai-mode').onclick = () => setMode('ai');
$('template-mode').onclick = () => setMode('template');
$('new-id').addEventListener('input', () => {
  themeIdWasEdited = true;
});
[$('new-name'), $('new-description'), $('new-prompt')].forEach((input) =>
  input.addEventListener('input', () => refreshGeneratedThemeId()),
);
$('template-download').onclick = () => createTheme(null, true);
$('create-form').onsubmit = createTheme;
$('create-modal').addEventListener('click', (event) => {
  if (event.target === $('create-modal')) closeCreate();
});
ensureSession()
  .then(() => Promise.all([loadCollectionStyles(), refreshThemes()]))
  .catch((error) => status(error.message, true));
