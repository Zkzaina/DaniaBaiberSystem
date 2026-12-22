// Runs the Playwright CLI with an input pipe that stays open.
//
// Why: `playwright run-server` stops as soon as its standard input closes. On Windows, Pest's
// browser plugin starts it through Symfony Process with the input already closed, so the server
// stops right after "Listening on" and Pest reports "Playwright is not installed".
// This wrapper gives the real CLI its own open input and passes everything else through.
// It is reached through node_modules/.bin/playwright.bat (see install-playwright-shim.cjs).
const { spawn } = require('child_process');
const path = require('path');

const cli = path.join(__dirname, '..', 'node_modules', 'playwright', 'cli.js');
const child = spawn(process.execPath, [cli, ...process.argv.slice(2)], { stdio: ['pipe', 'inherit', 'inherit'] });

child.on('exit', (code, signal) => process.exit(code ?? (signal ? 1 : 0)));
for (const sig of ['SIGINT', 'SIGTERM']) process.on(sig, () => child.kill(sig));
