import { useState } from 'preact/hooks';
import { login } from '../store';

export function Login({ passwordRequired }: { passwordRequired: boolean }) {
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  if (!passwordRequired) {
    return (
      <div class="center-screen">
        <div class="card narrow">
          <h1>Theme Studio</h1>
          <p>
            This studio only accepts connections from the computer it runs on. To use it from another machine, set
            STUDIO_PASSWORD on the server.
          </p>
        </div>
      </div>
    );
  }
  return (
    <div class="center-screen">
      <form
        class="card narrow"
        onSubmit={async (event) => {
          event.preventDefault();
          setBusy(true);
          setError('');
          try {
            await login(password);
          } catch (failure) {
            setError(failure instanceof Error ? failure.message : 'Login failed');
          } finally {
            setBusy(false);
          }
        }}
      >
        <h1>Theme Studio</h1>
        <label>
          Password
          <input
            type="password"
            autocomplete="current-password"
            required
            autofocus
            value={password}
            onInput={(event) => setPassword(event.currentTarget.value)}
          />
        </label>
        {error && <p class="error">{error}</p>}
        <button class="primary" disabled={busy}>
          {busy ? 'Logging in…' : 'Log in'}
        </button>
      </form>
    </div>
  );
}
