/** Build a coverage matrix from the browser audit JSON results. */
const fs = require('fs');
const path = require('path');
const dir = path.resolve(process.cwd(), 'test-results/visual-audit');
const audit = JSON.parse(fs.readFileSync(path.join(dir, 'audit-results.json'), 'utf8'));
let security = [];
try { security = JSON.parse(fs.readFileSync(path.join(dir, 'security-results.json'), 'utf8')); } catch (_) {}

const esc = (s) => String(s).replace(/\|/g, '\\|');
const byRole = new Map();
for (const r of audit) {
  if (!byRole.has(r.role)) byRole.set(r.role, new Map());
  const pages = byRole.get(r.role);
  if (!pages.has(r.route)) pages.set(r.route, []);
  pages.get(r.route).push(r);
}

let md = '# Browser coverage matrix\n\n';
md += `Generated from real Chromium runs. ${audit.length} route/viewport checks, ${security.length} security checks.\n\n`;
md += '## Routes by role\n\n';
md += '| Role | Route | Desktop | Laptop | Tablet | Mobile | Small mobile | Screenshot (desktop) |\n';
md += '|---|---|---|---|---|---|---|---|\n';
for (const [role, pages] of byRole) {
  for (const [route, checks] of pages) {
    const vps = ['desktop', 'laptop', 'tablet', 'mobile', 'small-mobile'];
    const cells = vps.map(v => {
      const c = checks.find(x => x.viewport === v);
      return c ? (c.result === 'PASS' ? 'PASS' : 'FAIL') : 'NOT TESTED';
    });
    const shot = checks.find(x => x.viewport === 'desktop')?.screenshot || '';
    md += `| ${esc(role)} | \`${esc(route)}\` | ${cells.join(' | ')} | ${shot ? '`' + esc(shot) + '`' : 'NOT TESTED'} |\n`;
  }
}
md += '\n## Authorization / IDOR checks\n\n';
md += '| Role | Category | Target | Status | Result | Detail |\n|---|---|---|---|---|---|\n';
for (const s of security) {
  md += `| ${esc(s.role)} | ${esc(s.category)} | \`${esc(s.target)}\` | ${s.status ?? '-'} | ${s.result} | ${esc(s.detail || '')} |\n`;
}
const out = path.join(dir, 'coverage-matrix.md');
fs.writeFileSync(out, md);
console.log('Wrote', out);
