#!/usr/bin/env node
/**
 * Rewuu Feedback Forms — WHMCS addon module wording scan.
 *
 * Enforces the public wording contract:
 *  - required canonical terms present in README.md
 *  - zero banned terms across all public text files
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

const REQUIRED_TERMS = [
  'Rewuu',
  'Rewuu Feedback Forms',
  'AI customer feedback software',
];

const BANNED_PATTERNS = [
  { label: 'interview', regex: /\binterviews?(?:ing)?\b/i },
  { label: 'AI survey generator', regex: /\bAI\s+survey\s+generator\b/i },
  { label: 'CSAT', regex: /\bCSAT\b/i },
  { label: 'NPS', regex: /\bNPS\b/i },
  { label: 'ratings', regex: /\bratings?\b/i },
  { label: 'feedback analytics', regex: /\bfeedback\s+analytics\b/i },
  { label: 'Typeform', regex: /\bTypeform\b/i },
  { label: 'SurveyMonkey', regex: /\bSurveyMonkey\b/i },
  { label: 'Qualtrics', regex: /\bQualtrics\b/i },
  { label: 'Google Forms', regex: /\bGoogle\s+Forms\b/i },
  { label: 'Jotform', regex: /\bJotform\b/i },
  { label: 'Tally', regex: /\bTally\b/i },
  { label: 'Medallia', regex: /\bMedallia\b/i },
  { label: 'Delighted', regex: /\bDelighted\b/i },
  { label: 'Hotjar', regex: /\bHotjar\b/i },
  { label: 'Sprig', regex: /\bSprig\b/i },
  { label: 'UserTesting', regex: /\bUserTesting\b/i },
  { label: 'backlink', regex: /\bbacklinks?\b/i },
  { label: 'dofollow', regex: /\bdofollow\b/i },
  { label: 'nofollow', regex: /\bnofollow\b/i },
  { label: 'SEO', regex: /\bSEO\b/i },
  { label: 'link building', regex: /\blink\s+building\b/i },
  { label: 'ranking', regex: /\brankings?\b/i },
  { label: 'traffic', regex: /\btraffic\b/i },
  { label: 'domain authority', regex: /\bdomain\s+authority\b/i },
  { label: 'PageRank', regex: /\bPageRank\b/i },
  { label: 'OpenAI', regex: /\bOpenAI\b/i },
  { label: 'GPT', regex: /\bGPT(?:-[0-9a-z.]+)?\b/i },
  { label: 'Claude', regex: /\bClaude\b/i },
  { label: 'Gemini', regex: /\bGemini\b/i },
  { label: 'Llama', regex: /\bLlama\b/i },
  { label: 'Mistral', regex: /\bMistral\b/i },
];

const SKIP_DIRS = new Set(['.git', 'node_modules', 'dist']);
const SKIP_FILES = new Set(['LICENSE', 'scripts/wording-scan.mjs']);
const TEXT_EXTS = new Set(['.md', '.xml', '.php', '.ini', '.mjs', '.js', '.json', '.txt', '.sh']);

function walk(dir) {
  const results = [];
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      if (!SKIP_DIRS.has(entry.name)) {
        results.push(...walk(path.join(dir, entry.name)));
      }
    } else if (entry.isFile()) {
      const fullPath = path.join(dir, entry.name);
      const relPath = path.relative(rootDir, fullPath).replace(/\\/g, '/');
      if (SKIP_FILES.has(relPath)) continue;
      if (TEXT_EXTS.has(path.extname(entry.name).toLowerCase())) {
        results.push({ fullPath, relPath });
      }
    }
  }
  return results;
}

const errors = [];

const readmePath = path.join(rootDir, 'README.md');
if (!fs.existsSync(readmePath)) {
  errors.push('Missing required doc file: README.md');
} else {
  const content = fs.readFileSync(readmePath, 'utf8');
  for (const term of REQUIRED_TERMS) {
    if (!content.includes(term)) {
      errors.push(`README.md is missing required term: "${term}"`);
    }
  }
}

const files = walk(rootDir);
for (const { fullPath, relPath } of files) {
  const lines = fs.readFileSync(fullPath, 'utf8').split(/\r?\n/);
  lines.forEach((line, idx) => {
    for (const { label, regex } of BANNED_PATTERNS) {
      if (regex.test(line)) {
        errors.push(`Banned term "${label}" found in ${relPath}:${idx + 1}: ${line.trim()}`);
      }
    }
  });
}

if (errors.length > 0) {
  console.error('Wording scan FAILED:');
  for (const err of errors) {
    console.error('  -', err);
  }
  process.exit(1);
}

console.log(`Wording scan PASSED (${files.length} files scanned, 0 banned terms, all required canonical terms present).`);
