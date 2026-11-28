import { defineConfig, devices } from '@playwright/test';
import { mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

// Each run gets an empty store; the PHP server uses a scripted AI provider (tests/e2e/server.php).
const storage = process.env.STUDIO_E2E_STORAGE ?? mkdtempSync(join(tmpdir(), 'pagecarton-e2e-'));
process.env.STUDIO_E2E_STORAGE = storage;

export default defineConfig({
  testDir: 'tests/e2e',
  fullyParallel: false,
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? 'github' : 'list',
  use: {
    baseURL: 'http://127.0.0.1:8799',
    trace: 'retain-on-failure',
    viewport: { width: 1440, height: 900 },
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } }],
  webServer: {
    command: 'php -S 127.0.0.1:8799 -t public tests/e2e/server.php',
    url: 'http://127.0.0.1:8799/api/session',
    reuseExistingServer: false,
    env: { STUDIO_E2E_STORAGE: storage },
  },
});
