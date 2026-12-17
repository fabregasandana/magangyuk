import fs from 'node:fs';
import { execSync } from 'node:child_process';

const out = execSync('grep -rhoE \'data-lucide="[a-z0-9-]+"\' resources/views/').toString();
const used = [...new Set(out.trim().split('\n').map((l) => l.split('"')[1]))];
const icons = fs.readFileSync('resources/js/icons.js', 'utf8');
const missing = used.filter((n) => {
    const pascal = n
        .split('-')
        .map((s) => s[0].toUpperCase() + s.slice(1))
        .join('');
    return !new RegExp(`\\b${pascal}\\b`).test(icons);
});
console.log('used:', used.length, '\nmissing:', missing.join(', ') || 'none');