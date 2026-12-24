#!/usr/bin/env node
/**
 * SovereignStack-LMS UI Craft MCP Server (stdio JSON-RPC 2.0, zero external dependencies).
 * Synthesizes rules from pbakaus/impeccable, alexiseverage/aesthetic-frontend-skills,
 * arewageek/agent-skills, and skillmd.com (ui-craft, dark-mode, ui-a11y, fixing-accessibility, design-token).
 */
import fs from 'node:fs';
import path from 'node:path';
import readline from 'node:readline';

const ICONS = {
  home: 'U+E9B2',
  menu: 'U+E5D2',
  dashboard: 'U+E871',
  school: 'U+E80C',
  groups: 'U+F233',
  admin_panel_settings: 'U+EF3D',
  account_circle: 'U+F20B',
  logout: 'U+E9BA',
  login: 'U+EA77',
  search: 'U+EF7A',
  add: 'U+E145',
  edit: 'U+F097',
  delete: 'U+E92E',
  check_circle: 'U+F0BE',
  error: 'U+F8B6',
  warning: 'U+F083',
  info: 'U+E88E',
  arrow_back: 'U+E5C4',
  arrow_forward: 'U+E5C8',
  expand_more: 'U+E5CF',
  visibility: 'U+E8F4',
  lock: 'U+E899',
  mail: 'U+E159',
  calendar_month: 'U+EBCC',
  assignment: 'U+E85D',
  quiz: 'U+F04C',
  workspace_premium: 'U+E7AF',
  settings: 'U+E8B8',
  close: 'U+E5CD',
  filter_list: 'U+E152',
  chevron_right: 'U+E5CC',
  more_vert: 'U+E5D4',
  person: 'U+F0D3',
  badge: 'U+EA67',
  book: 'U+E86E',
  download: 'U+F090',
  upload: 'U+F09B',
  fact_check: 'U+F0C5',
  play_lesson: 'U+F047',
};

function walkFiles(targetPath, exts) {
  const results = [];
  if (!fs.existsSync(targetPath)) return results;
  const stat = fs.statSync(targetPath);
  if (stat.isFile()) return [targetPath];
  for (const entry of fs.readdirSync(targetPath, { withFileTypes: true })) {
    if (entry.name === 'node_modules' || entry.name === 'vendor' || entry.name === '.git') continue;
    const full = path.join(targetPath, entry.name);
    if (entry.isDirectory()) {
      results.push(...walkFiles(full, exts));
    } else if (exts.some((ext) => entry.name.endsWith(ext))) {
      results.push(full);
    }
  }
  return results.sort();
}

function relativeLuminance(hex) {
  const clean = hex.replace('#', '');
  if (clean.length !== 6) throw new Error(`Expected 6-digit hex color, got "${hex}".`);
  const channels = [0, 2, 4].map((offset) => {
    const v = parseInt(clean.slice(offset, offset + 2), 16) / 255;
    return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

function contrastRatio(fg, bg) {
  const l1 = relativeLuminance(fg);
  const l2 = relativeLuminance(bg);
  return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
}

function parseTokensCss(cssPath) {
  const css = fs.readFileSync(cssPath, 'utf8');
  const darkMarker = '@media (prefers-color-scheme: dark)';
  const idx = css.indexOf(darkMarker);
  const lightBlock = idx >= 0 ? css.slice(0, idx) : css;
  const darkBlock = idx >= 0 ? css.slice(idx) : '';
  const extract = (block) => {
    const map = {};
    for (const match of block.matchAll(/(--[a-z0-9-]+)\s*:\s*([^;]+);/gi)) {
      map[match[1]] = match[2].trim();
    }
    return map;
  };
  return { light: extract(lightBlock), dark: extract(darkBlock) };
}

function detectAntipatterns(targetPaths) {
  const files = targetPaths.flatMap((p) => walkFiles(path.resolve(process.cwd(), p), ['.css', '.twig', '.html']));
  const findings = [];
  for (const file of files) {
    const rel = path.relative(process.cwd(), file);
    const text = fs.readFileSync(file, 'utf8');
    const lines = text.split('\n');
    const isTokens = rel.endsWith('tokens.css') || rel.endsWith('app.css');

    if (file.endsWith('.css') && !isTokens) {
      lines.forEach((line, i) => {
        if (/#[0-9a-fA-F]{3,8}\b/.test(line) && !line.trim().startsWith('*') && !line.trim().startsWith('/*')) {
          findings.push({ file: rel, line: i + 1, rule: 'un-tokenized-hex', severity: 'warning', message: 'Raw hex color outside tokens.css; reference --md-sys-* or --m3-* tokens.' });
        }
        if (/background(-clip)?\s*:.*text/i.test(line) && /gradient/i.test(text)) {
          findings.push({ file: rel, line: i + 1, rule: 'gradient-text', severity: 'error', message: 'Gradient text is banned by the Impeccable craft floor.' });
        }
        if (/border-left\s*:\s*[3-9]px\s+solid/i.test(line) || /border-inline-start\s*:\s*[3-9]px\s+solid/i.test(line)) {
          findings.push({ file: rel, line: i + 1, rule: 'side-tab', severity: 'warning', message: 'Thick side-tab accent border detected; prefer tonal surface + full outline or leading icon.' });
        }
        if (/radial-gradient\(/i.test(line)) {
          findings.push({ file: rel, line: i + 1, rule: 'radial-halo', severity: 'warning', message: 'Avoid decorative radial-gradient halos on dark/product surfaces.' });
        }
      });
    }

    for (const cdn of ['fonts.googleapis.com', 'fonts.gstatic.com', 'cdn.jsdelivr.net', 'unpkg.com', 'cdnjs.cloudflare.com']) {
      if (text.includes(cdn)) {
        findings.push({ file: rel, line: 1, rule: 'external-cdn', severity: 'error', message: `External CDN reference (${cdn}) violates self-hosted asset policy.` });
      }
    }

    if (file.endsWith('.twig')) {
      lines.forEach((line, i) => {
        if (/<style\b/i.test(line)) {
          findings.push({ file: rel, line: i + 1, rule: 'inline-style-block', severity: 'warning', message: 'Avoid inline <style> blocks in Twig templates; place rules in public/assets/css/.' });
        }
        if (/style="[^"]*#[0-9a-fA-F]{3,8}/i.test(line)) {
          findings.push({ file: rel, line: i + 1, rule: 'inline-hex-style', severity: 'warning', message: 'Avoid inline hex styles in Twig.' });
        }
      });
    }
  }
  return { filesScanned: files.length, count: findings.length, findings };
}

function auditTwigAccessibility(targetPath) {
  const files = walkFiles(path.resolve(process.cwd(), targetPath), ['.html.twig']);
  const findings = [];
  for (const file of files) {
    const rel = path.relative(process.cwd(), file);
    const text = fs.readFileSync(file, 'utf8');
    const lines = text.split('\n');

    if (rel.endsWith('base.html.twig')) {
      if (!text.includes('#main-content')) findings.push({ file: rel, rule: 'skip-link', severity: 'error', message: 'Missing skip link to #main-content.' });
      if (/alert-\{\{\s*label\s*\}\}"\s+role="status"/.test(text) || /m3-banner--\{\{\s*label\s*\}\}"\s+role="status"/.test(text)) {
        findings.push({ file: rel, rule: 'flash-alert-role', severity: 'error', message: 'Flash banner uses role="status" for all severities including error/danger/warning.' });
      }
    }

    // Check heading skips per template
    const headings = [...text.matchAll(/<h([1-6])\b/gi)].map((m) => Number(m[1]));
    for (let i = 1; i < headings.length; i++) {
      if (headings[i] - headings[i - 1] > 1) {
        findings.push({ file: rel, rule: 'skipped-heading', severity: 'warning', message: `Heading skips from h${headings[i - 1]} to h${headings[i]}.` });
      }
    }

    lines.forEach((line, idx) => {
      if (/<button\b(?![^>]*\bclass=)/i.test(line)) {
        findings.push({ file: rel, line: idx + 1, rule: 'unclassed-button', severity: 'warning', message: '<button> lacks an explicit component class (.m3-button).' });
      }
      if (/class="[^"]*material-symbols-rounded[^"]*"(?![^>]*aria-hidden="true")/i.test(line)) {
        findings.push({ file: rel, line: idx + 1, rule: 'decorative-icon-aria', severity: 'warning', message: 'Icon element missing aria-hidden="true" (ensure control has text or aria-label).' });
      }
      if (/<table\b/i.test(line) && !/<caption>/i.test(text)) {
        findings.push({ file: rel, line: idx + 1, rule: 'table-caption', severity: 'warning', message: 'Data table has no <caption>.' });
      }
    });

    if (text.includes('field-error') || text.includes('m3-field__error')) {
      if (!text.includes('aria-invalid') || !text.includes('aria-describedby')) {
        findings.push({ file: rel, rule: 'form-error-association', severity: 'warning', message: 'Template renders field errors without aria-invalid and aria-describedby association.' });
      }
    }
  }
  return { filesScanned: files.length, count: findings.length, findings };
}

const TOOLS = [
  {
    name: 'ui_detect_antipatterns',
    description: 'Scan CSS and Twig templates for Impeccable craft-floor antipatterns, un-tokenized hex colors, side-tab borders, gradient text, and external CDN links.',
    inputSchema: {
      type: 'object',
      properties: {
        paths: { type: 'array', items: { type: 'string' }, description: 'Relative paths to scan (default ["public/assets/css", "templates"])' },
      },
    },
  },
  {
    name: 'ui_contrast_audit',
    description: 'Audit WCAG 2.2 AA contrast for hex pairs or all light/dark role pairs in public/assets/css/tokens.css.',
    inputSchema: {
      type: 'object',
      properties: {
        foreground: { type: 'string', description: 'Optional 6-digit hex foreground color' },
        background: { type: 'string', description: 'Optional 6-digit hex background color' },
        tokensPath: { type: 'string', description: 'Path to tokens.css (default "public/assets/css/tokens.css")' },
      },
    },
  },
  {
    name: 'ui_a11y_audit_twig',
    description: 'Audit Twig templates for skip links, heading skips, flash severity roles, unclassed buttons, icon aria-hidden, table captions, and form aria-invalid/aria-describedby.',
    inputSchema: {
      type: 'object',
      properties: {
        path: { type: 'string', description: 'Relative path to Twig directory or file (default "templates")' },
      },
    },
  },
  {
    name: 'ui_material_icon_lookup',
    description: 'Look up self-hosted Material Symbols Rounded PUA codepoints and Twig HTML entities from the project subset.',
    inputSchema: {
      type: 'object',
      properties: {
        query: { type: 'string', description: 'Optional substring filter on icon name' },
      },
    },
  },
  {
    name: 'ui_design_tokens_inspect',
    description: 'List or filter M3 light/dark CSS custom properties defined in public/assets/css/tokens.css.',
    inputSchema: {
      type: 'object',
      properties: {
        filter: { type: 'string', description: 'Optional substring filter on token name' },
        tokensPath: { type: 'string', description: 'Path to tokens.css (default "public/assets/css/tokens.css")' },
      },
    },
  },
];

function callTool(name, args = {}) {
  if (name === 'ui_detect_antipatterns') {
    const paths = Array.isArray(args.paths) && args.paths.length > 0 ? args.paths : ['public/assets/css', 'templates'];
    return detectAntipatterns(paths);
  }
  if (name === 'ui_contrast_audit') {
    if (args.foreground && args.background) {
      const ratio = Number(contrastRatio(args.foreground, args.background).toFixed(2));
      return { foreground: args.foreground, background: args.background, ratio, aaNormalText: ratio >= 4.5, aaLargeOrUi: ratio >= 3.0, aaaNormalText: ratio >= 7.0 };
    }
    const tokensFile = path.resolve(process.cwd(), args.tokensPath || 'public/assets/css/tokens.css');
    const { light, dark } = parseTokensCss(tokensFile);
    const pairs = [
      ['--md-sys-color-primary', '--md-sys-color-on-primary', 4.5],
      ['--md-sys-color-primary-container', '--md-sys-color-on-primary-container', 4.5],
      ['--md-sys-color-secondary-container', '--md-sys-color-on-secondary-container', 4.5],
      ['--md-sys-color-error', '--md-sys-color-on-error', 4.5],
      ['--md-sys-color-error-container', '--md-sys-color-on-error-container', 4.5],
      ['--md-sys-color-surface', '--md-sys-color-on-surface', 4.5],
      ['--md-sys-color-surface-container', '--md-sys-color-on-surface', 4.5],
      ['--md-sys-color-surface-variant', '--md-sys-color-on-surface-variant', 4.5],
      ['--md-sys-color-outline', '--md-sys-color-surface', 3.0],
      ['--m3-color-success-container', '--m3-color-on-success-container', 4.5],
      ['--m3-color-warning-container', '--m3-color-on-warning-container', 4.5],
      ['--m3-color-info-container', '--m3-color-on-info-container', 4.5],
    ];
    const results = [];
    for (const [schemeName, map] of [['light', light], ['dark', dark]]) {
      for (const [a, b, min] of pairs) {
        const ratio = Number(contrastRatio(map[a], map[b]).toFixed(2));
        results.push({ scheme: schemeName, pair: `${a} / ${b}`, ratio, min, pass: ratio >= min });
      }
    }
    return { allPass: results.every((r) => r.pass), results };
  }
  if (name === 'ui_a11y_audit_twig') {
    return auditTwigAccessibility(args.path || 'templates');
  }
  if (name === 'ui_material_icon_lookup') {
    const q = (args.query || '').toLowerCase();
    const items = Object.entries(ICONS)
      .filter(([k]) => !q || k.includes(q))
      .map(([nameKey, cp]) => {
        const hex = cp.replace('U+', '');
        return { name: nameKey, codepoint: cp, entity: `&#x${hex};`, html: `<span class="material-symbols-rounded" aria-hidden="true">&#x${hex};</span>` };
      });
    return { count: items.length, items };
  }
  if (name === 'ui_design_tokens_inspect') {
    const tokensFile = path.resolve(process.cwd(), args.tokensPath || 'public/assets/css/tokens.css');
    const { light, dark } = parseTokensCss(tokensFile);
    const q = (args.filter || '').toLowerCase();
    const filterMap = (m) => Object.fromEntries(Object.entries(m).filter(([k]) => !q || k.toLowerCase().includes(q)));
    return { light: filterMap(light), dark: filterMap(dark) };
  }
  throw new Error(`Unknown tool: ${name}`);
}

const rl = readline.createInterface({ input: process.stdin, crlfDelay: Infinity });
rl.on('line', (line) => {
  if (!line.trim()) return;
  let req;
  try {
    req = JSON.parse(line);
  } catch {
    return;
  }
  const { id, method, params } = req;
  if (method === 'notifications/initialized' || id === undefined) return;
  try {
    if (method === 'initialize') {
      process.stdout.write(JSON.stringify({
        jsonrpc: '2.0',
        id,
        result: {
          protocolVersion: params?.protocolVersion || '2024-11-05',
          capabilities: { tools: {} },
          serverInfo: { name: 'ui-craft-mcp', version: '1.0.0' },
        },
      }) + '\n');
    } else if (method === 'tools/list') {
      process.stdout.write(JSON.stringify({ jsonrpc: '2.0', id, result: { tools: TOOLS } }) + '\n');
    } else if (method === 'tools/call') {
      const data = callTool(params?.name, params?.arguments);
      process.stdout.write(JSON.stringify({
        jsonrpc: '2.0',
        id,
        result: { content: [{ type: 'text', text: JSON.stringify(data, null, 2) }] },
      }) + '\n');
    } else {
      process.stdout.write(JSON.stringify({ jsonrpc: '2.0', id, error: { code: -32601, message: `Method not found: ${method}` } }) + '\n');
    }
  } catch (error) {
    process.stdout.write(JSON.stringify({ jsonrpc: '2.0', id, error: { code: -32000, message: error.message } }) + '\n');
  }
});
