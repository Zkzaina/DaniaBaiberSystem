// Runs after `npm install` (package.json "postinstall"). Windows only.
// Writes node_modules/.bin/playwright.bat, which Windows picks before playwright.cmd,
// so Pest's browser tests start Playwright through playwright-keepalive.cjs.
const fs = require('fs');
const path = require('path');

if (process.platform !== 'win32') process.exit(0);

const bin = path.join(__dirname, '..', 'node_modules', '.bin');
if (!fs.existsSync(bin)) process.exit(0);

fs.writeFileSync(
    path.join(bin, 'playwright.bat'),
    '@node "%~dp0..\\..\\scripts\\playwright-keepalive.cjs" %*\r\n',
);
console.log('playwright.bat written for Pest browser tests on Windows');
