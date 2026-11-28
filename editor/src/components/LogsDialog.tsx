import { useEffect, useState } from 'preact/hooks';
import { api } from '../api';
import { dialog, reportError } from '../store';
import type { AILogSummary } from '../types';
import { Dialog } from './Dialog';

export function LogsDialog() {
  const [logs, setLogs] = useState<AILogSummary[] | null>(null);
  const [detail, setDetail] = useState<string>('');
  useEffect(() => {
    api.logs().then((data) => setLogs(data.logs), reportError);
  }, []);
  return (
    <Dialog title="AI request log" wide onClose={() => (dialog.value = null)}>
      {logs === null && <p class="muted">Loading…</p>}
      {logs?.length === 0 && <p class="muted">No AI requests have been made yet.</p>}
      <div class="logs">
        <ul class="log-list">
          {logs?.map((log) => (
            <li key={log.id}>
              <button
                class="log-item"
                onClick={() => api.log(log.id).then((entry) => setDetail(JSON.stringify(entry, null, 2)), reportError)}
              >
                <span class={`badge ${log.status}`}>{log.status}</span>
                <strong>{log.action.replace('_', ' ')}</strong>
                <span class="muted small">
                  {new Date(log.created_at).toLocaleString()} · {(log.duration_ms / 1000).toFixed(1)}s · {log.model}
                  {log.usage?.input_tokens != null &&
                    ` · ${log.usage.input_tokens} in / ${log.usage.output_tokens ?? 0} out tokens`}
                </span>
                {log.error && <span class="error small">{log.error.message}</span>}
              </button>
            </li>
          ))}
        </ul>
        <pre class="log-detail">{detail || 'Select a request to see what was sent and received.'}</pre>
      </div>
    </Dialog>
  );
}
