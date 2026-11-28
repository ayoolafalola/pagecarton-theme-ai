import { toasts } from '../store';

export function Toasts() {
  return (
    <div class="toasts" role="status" aria-live="polite">
      {toasts.value.map((item) => (
        <div key={item.id} class={`toast ${item.tone}`}>
          <span>{item.text}</span>
          {item.action && (
            <button
              class="link"
              onClick={() => {
                item.action!.run();
                toasts.value = toasts.value.filter((other) => other.id !== item.id);
              }}
            >
              {item.action.label}
            </button>
          )}
        </div>
      ))}
    </div>
  );
}
