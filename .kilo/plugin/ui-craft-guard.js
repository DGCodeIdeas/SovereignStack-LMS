/**
 * SovereignStack-LMS UI Craft Guard Plugin for Kilo
 * Combines Impeccable post-edit guardrails, SkillMD accessibility checks, and M3 PUA icon lookup.
 * Dependency-free ESM matching Kilo's native plugin contract.
 */
import fs from 'node:fs';
import path from 'node:path';

const PUA_ICONS = {
  home: '&#xE9B2;',
  menu: '&#xE5D2;',
  dashboard: '&#xE871;',
  school: '&#xE80C;',
  groups: '&#xF233;',
  admin_panel_settings: '&#xEF3D;',
  account_circle: '&#xF20B;',
  logout: '&#xE9BA;',
  login: '&#xEA77;',
  search: '&#xEF7A;',
  add: '&#xE145;',
  edit: '&#xF097;',
  delete: '&#xE92E;',
  check_circle: '&#xF0BE;',
  error: '&#xF8B6;',
  warning: '&#xF083;',
  info: '&#xE88E;',
  arrow_back: '&#xE5C4;',
  arrow_forward: '&#xE5C8;',
  expand_more: '&#xE5CF;',
  visibility: '&#xE8F4;',
  lock: '&#xE899;',
  mail: '&#xE159;',
  calendar_month: '&#xEBCC;',
  assignment: '&#xE85D;',
  quiz: '&#xF04C;',
  workspace_premium: '&#xE7AF;',
  settings: '&#xE8B8;',
  close: '&#xE5CD;',
  filter_list: '&#xE152;',
  chevron_right: '&#xE5CC;',
  more_vert: '&#xE5D4;',
  person: '&#xF0D3;',
  badge: '&#xEA67;',
  book: '&#xE86E;',
  download: '&#xF090;',
  upload: '&#xF09B;',
  fact_check: '&#xF0C5;',
  play_lesson: '&#xF047;',
};

function scanFile(absPath, rootDir) {
  if (!fs.existsSync(absPath)) return [];
  const rel = path.relative(rootDir, absPath);
  const text = fs.readFileSync(absPath, 'utf8');
  const warnings = [];

  for (const cdn of ['fonts.googleapis.com', 'fonts.gstatic.com', 'cdn.jsdelivr.net', 'unpkg.com']) {
    if (text.includes(cdn)) warnings.push(`${rel}: external CDN URL "${cdn}" detected; assets must be self-hosted.`);
  }
  if (rel.endsWith('.css') && !rel.endsWith('tokens.css') && !rel.endsWith('app.css')) {
    if (/#[0-9a-fA-F]{3,8}\b/.test(text)) {
      warnings.push(`${rel}: raw hex color found outside tokens.css; prefer --md-sys-* or --m3-* tokens.`);
    }
    if (/border-(left|inline-start)\s*:\s*[3-9]px\s+solid/i.test(text)) {
      warnings.push(`${rel}: thick side-tab accent border detected (Impeccable anti-slop rule).`);
    }
  }
  if (rel.endsWith('.twig')) {
    if (/<button\b(?![^>]*\bclass=)/i.test(text)) {
      warnings.push(`${rel}: unclassed <button> element found; apply .m3-button.`);
    }
    if (/class="[^"]*material-symbols-rounded[^"]*"(?![^>]*aria-hidden="true")/i.test(text)) {
      warnings.push(`${rel}: icon span missing aria-hidden="true".`);
    }
    if ((text.includes('field-error') || text.includes('m3-field__error')) && (!text.includes('aria-invalid') || !text.includes('aria-describedby'))) {
      warnings.push(`${rel}: field error lacks aria-invalid / aria-describedby association.`);
    }
  }
  return warnings;
}

export const UiCraftGuard = async ({ directory }) => {
  const rootDir = directory || process.cwd();
  return {
    tool: {
      ui_craft_check: {
        description: 'Run immediate Material Design 3 token, anti-slop, and Twig accessibility checks on a CSS or Twig file.',
        args: {
          type: 'object',
          properties: {
            path: { type: 'string', description: 'Relative path to the CSS or Twig file.' },
          },
          required: ['path'],
        },
        async execute(args) {
          const absPath = path.resolve(rootDir, String(args?.path || ''));
          const warnings = scanFile(absPath, rootDir);
          return warnings.length === 0 ? 'OK: no UI craft or accessibility issues flagged.' : warnings.join('\n');
        },
      },
      m3_icon_lookup: {
        description: 'Return the self-hosted Material Symbols Rounded PUA HTML entity for an icon name.',
        args: {
          type: 'object',
          properties: {
            name: { type: 'string', description: 'Icon key (e.g., login, school, groups, admin_panel_settings, account_circle).' },
          },
          required: ['name'],
        },
        async execute(args) {
          const key = String(args?.name || '').trim();
          const entity = PUA_ICONS[key];
          if (!entity) return `Unknown icon "${key}". Available: ${Object.keys(PUA_ICONS).join(', ')}`;
          return `<span class="material-symbols-rounded" aria-hidden="true">${entity}</span>`;
        },
      },
    },
    'experimental.chat.system.transform': async (input, output) => {
      const agentName = String(input?.agent || '');
      if (agentName.startsWith('ui-') || agentName === 'frontend-specialist') {
        output.system.push(
          'UI Craft Guard: Use --md-sys-* and --m3-* tokens from public/assets/css/tokens.css, self-hosted PUA Material Symbols (aria-hidden="true"), plain-English labels, 44-48px touch targets, aria-describedby/aria-invalid on field errors, and zero external CDN links.',
        );
      }
    },
    'tool.execute.after': async (input, output) => {
      const toolName = String(input?.tool || '');
      if (toolName !== 'write' && toolName !== 'edit') return;
      const target = String(input?.args?.filePath || '');
      if (!target.endsWith('.twig') && !target.endsWith('.css')) return;
      const warnings = scanFile(target, rootDir);
      if (warnings.length > 0 && typeof output?.output === 'string') {
        output.output += `\n\n[ui-craft-guard warnings]\n- ${warnings.join('\n- ')}`;
      }
    },
  };
};
