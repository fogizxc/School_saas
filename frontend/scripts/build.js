/**
 * Cloudflare Pages / static edge build script for Lumora Web Gateway.
 * Reads API/Reverb settings strictly from environment variables so zero URLs or keys live in git.
 */
const fs = require('fs');
const path = require('path');

const rootDir = path.resolve(__dirname, '..');
const publicDir = path.join(rootDir, 'public');
const publicJsDir = path.join(publicDir, 'js');
const publicCssDir = path.join(publicDir, 'css');

fs.mkdirSync(publicJsDir, { recursive: true });
fs.mkdirSync(publicCssDir, { recursive: true });

const rawApiUrl = (process.env.MIX_API_URL || process.env.VITE_API_URL || process.env.API_URL || '').trim().replace(/\/+$/, '');
const rawWebUrl = (process.env.MIX_WEB_URL || process.env.VITE_WEB_URL || '').trim().replace(/\/+$/, '');
const reverbKey = (process.env.MIX_REVERB_APP_KEY || '').trim();
const reverbHost = (process.env.MIX_REVERB_HOST || '').trim();

const runtimeConfig = {
  apiUrl: rawApiUrl ? (rawApiUrl.endsWith('/api/v1') ? rawApiUrl : `${rawApiUrl}/api/v1`) : '/api/v1',
  webUrl: rawWebUrl || (rawApiUrl ? rawApiUrl.replace(/\/api\/v1\/?$/, '') : ''),
  reverbKey,
  reverbHost,
  builtAt: new Date().toISOString(),
};

fs.writeFileSync(
  path.join(publicDir, 'config.js'),
  `window.__LUMORA_API_URL__ = ${JSON.stringify(runtimeConfig.apiUrl)};\n` +
  `window.__LUMORA_WEB_URL__ = ${JSON.stringify(runtimeConfig.webUrl)};\n` +
  `window.__LUMORA_CONFIG__ = ${JSON.stringify(runtimeConfig)};\n`
);

const portalSrc = fs.readFileSync(path.join(rootDir, 'src', 'js', 'portal.js'), 'utf8');
const enterpriseCss = fs.readFileSync(path.join(rootDir, 'src', 'css', 'enterprise.css'), 'utf8');

fs.writeFileSync(path.join(publicJsDir, 'app.js'), portalSrc);
fs.writeFileSync(path.join(publicCssDir, 'app.css'), enterpriseCss);

console.log('[lumora-web] Built frontend/public assets cleanly -> apiUrl:', runtimeConfig.apiUrl);
