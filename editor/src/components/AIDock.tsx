import { useEffect, useState } from 'preact/hooks';
import { ApiError, api, urls } from '../api';
import {
  canvasSource,
  components,
  flushEdits,
  pageId,
  reportError,
  selected,
  session,
  setTheme,
  themeId,
  toast,
  version,
} from '../store';
import type { Proposal } from '../types';

const MODES: { id: Proposal['mode']; label: string; hint: string }[] = [
  { id: 'edit', label: 'Edit', hint: 'Change anything: copy, sections, pages or design' },
  { id: 'style', label: 'Restyle', hint: 'Design only: colors, fonts and section styles' },
  { id: 'component', label: 'Redesign section', hint: 'Only the selected section’s presentation' },
];

/** Ask AI for changes, review them as a proposal, then accept, refine or discard. */
export function AIDock() {
  const [instruction, setInstruction] = useState('');
  const [mode, setMode] = useState<Proposal['mode']>('edit');
  const [busy, setBusy] = useState('');
  const [proposal, setProposal] = useState<Proposal | null>(null);
  const [chosen, setChosen] = useState<number[]>([]);
  const [followUp, setFollowUp] = useState('');
  const section = selected.value;
  const ai = session.value?.ai;

  useEffect(() => {
    if (mode === 'component' && !section) setMode('edit');
  }, [section, mode]);

  const show = (next: Proposal) => {
    setProposal(next);
    const valid = next.changes.filter((change) => change.valid).map((change) => change.index);
    setChosen(valid);
    preview(next, valid);
  };
  const preview = (next: Proposal, indexes: number[]) => {
    canvasSource.value = {
      kind: 'url',
      url: urls.proposalPreview(themeId.value, next.id, next.page ?? pageId.value, indexes),
      label: 'Previewing the AI proposal. Nothing is saved until you accept it.',
    };
  };
  const close = () => {
    setProposal(null);
    canvasSource.value = { kind: 'theme' };
  };
  const run = async (label: string, task: () => Promise<void>) => {
    setBusy(label);
    try {
      await task();
    } catch (error) {
      if (error instanceof ApiError && error.code === 'VERSION_CONFLICT') {
        toast(
          'The theme changed after this proposal was made. Ask again to get a proposal for the latest version.',
          'error',
        );
      } else reportError(error);
    } finally {
      setBusy('');
    }
  };

  if (!ai?.configured) {
    return (
      <section class="ai-dock" aria-label="AI assistant">
        <h3>AI assistant</h3>
        <p class="hint">Set ANTHROPIC_API_KEY or OPENAI_API_KEY on the server to ask AI for changes.</p>
      </section>
    );
  }

  return (
    <section class="ai-dock" aria-label="AI assistant">
      <h3>
        AI assistant <span class="muted small">{ai.model}</span>
      </h3>
      {!proposal ? (
        <form
          onSubmit={(event) => {
            event.preventDefault();
            if (!instruction.trim()) return;
            void run('Thinking…', async () => {
              await flushEdits();
              show(await api.propose(themeId.value, instruction.trim(), mode, pageId.value, section?.id ?? null));
            });
          }}
        >
          <div class="segmented small" role="group" aria-label="What AI may change">
            {MODES.filter((item) => item.id !== 'component' || section).map((item) => (
              <button
                type="button"
                key={item.id}
                title={item.hint}
                class={mode === item.id ? 'active' : ''}
                aria-pressed={mode === item.id}
                onClick={() => setMode(item.id)}
              >
                {item.label}
              </button>
            ))}
          </div>
          <textarea
            rows={3}
            aria-label="Ask AI"
            placeholder={
              section
                ? `Ask about this ${components.value[section.type]?.label.toLowerCase() ?? 'section'}…`
                : 'Describe a change to this page or the whole site…'
            }
            value={instruction}
            onInput={(event) => setInstruction(event.currentTarget.value)}
            onKeyDown={(event) => {
              if (event.key === 'Enter' && (event.metaKey || event.ctrlKey)) event.currentTarget.form?.requestSubmit();
            }}
          />
          <button class="ai block" disabled={Boolean(busy) || !instruction.trim()}>
            {busy || 'Propose changes'}
          </button>
        </form>
      ) : (
        <div class="proposal">
          <p class="muted small">“{proposal.instruction.split('\n')[0]}”</p>
          {proposal.changes.length === 0 && <p>The AI did not suggest any changes. Try rephrasing.</p>}
          <ul class="changes">
            {proposal.changes.map((change) => (
              <li key={change.index} class={change.valid ? '' : 'invalid'}>
                <label>
                  <input
                    type="checkbox"
                    disabled={!change.valid}
                    checked={chosen.includes(change.index)}
                    onChange={(event) => {
                      const next = event.currentTarget.checked
                        ? [...chosen, change.index]
                        : chosen.filter((index) => index !== change.index);
                      setChosen(next);
                      preview(proposal, next);
                    }}
                  />
                  <span>{change.summary}</span>
                </label>
                {!change.valid && <span class="reason">Skipped: {change.error}</span>}
              </li>
            ))}
          </ul>
          <div class="row">
            <button
              class="primary"
              disabled={Boolean(busy) || chosen.length === 0}
              onClick={() =>
                run('Applying…', async () => {
                  await flushEdits();
                  if (version.value !== proposal.base_version) {
                    toast(
                      'The theme changed after this proposal was made. Ask again to get a proposal for the latest version.',
                      'error',
                    );
                    return;
                  }
                  const result = await api.accept(themeId.value, proposal.id, chosen);
                  setTheme(result.theme);
                  close();
                  setInstruction('');
                  toast(`Applied ${chosen.length} change${chosen.length === 1 ? '' : 's'}.`);
                })
              }
            >
              {busy === 'Applying…' ? busy : `Accept ${chosen.length}`}
            </button>
            <button
              class="ghost"
              disabled={Boolean(busy)}
              onClick={() => run('', async () => void (await api.discard(themeId.value, proposal.id), close()))}
            >
              Discard
            </button>
          </div>
          <form
            class="inline-form"
            onSubmit={(event) => {
              event.preventDefault();
              if (!followUp.trim()) return;
              void run('Refining…', async () => {
                show(await api.refine(themeId.value, proposal.id, followUp.trim()));
                setFollowUp('');
              });
            }}
          >
            <input
              aria-label="Refine the proposal"
              placeholder="Refine: “keep the old colors”"
              value={followUp}
              onInput={(event) => setFollowUp(event.currentTarget.value)}
            />
            <button class="ghost" disabled={Boolean(busy)}>
              {busy === 'Refining…' ? '…' : 'Refine'}
            </button>
          </form>
        </div>
      )}
    </section>
  );
}
