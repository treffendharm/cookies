/**
 * Downloads the Open Cookie Database (Apache-2.0, https://github.com/jkwakman/Open-Cookie-Database)
 * and writes a compact copy to data/open-cookie-database.json for the cookie scan.
 * Run before a release: npm run update:cookies
 */
import { writeFile } from 'node:fs/promises';

const SOURCE = 'https://raw.githubusercontent.com/jkwakman/Open-Cookie-Database/master/open-cookie-database.csv';
const LICENSE = 'https://raw.githubusercontent.com/jkwakman/Open-Cookie-Database/master/LICENSE';

// OCD category -> plugin category
const CATEGORIES = {
    Necessary: 'necessary',
    Functional: 'necessary',
    Security: 'necessary',
    Analytics: 'analytics',
    Marketing: 'marketing',
    Personalization: 'preferences',
};

// Small CSV parser: quoted fields, escaped quotes, newlines in quotes
function parseCsv(text) {
    const rows = [];
    let row = [];
    let field = '';
    let quoted = false;

    for (let i = 0; i < text.length; i++) {
        const char = text[i];

        if (quoted) {
            if (char === '"' && text[i + 1] === '"') {
                field += '"';
                i++;
            } else if (char === '"') {
                quoted = false;
            } else {
                field += char;
            }
        } else if (char === '"') {
            quoted = true;
        } else if (char === ',') {
            row.push(field);
            field = '';
        } else if (char === '\n' || char === '\r') {
            if (char === '\r' && text[i + 1] === '\n') i++;
            row.push(field);
            rows.push(row);
            row = [];
            field = '';
        } else {
            field += char;
        }
    }

    if (field || row.length) {
        row.push(field);
        rows.push(row);
    }

    return rows;
}

const csv = await (await fetch(SOURCE)).text();
const [header, ...rows] = parseCsv(csv);
const column = (name) => header.indexOf(name);

const cookies = rows
    .filter((row) => row.length >= header.length && row[column('Cookie / Data Key name')])
    .map((row) => [
        row[column('Cookie / Data Key name')].trim(),
        row[column('Wildcard match')] === '1' ? 1 : 0,
        CATEGORIES[row[column('Category')]] || 'marketing',
        row[column('Platform')].trim(),
        row[column('Description')].trim(),
        row[column('Retention period')].trim(),
    ]);

const data = {
    source: 'Open Cookie Database, https://github.com/jkwakman/Open-Cookie-Database (Apache License 2.0)',
    updated: new Date().toISOString().slice(0, 10),
    fields: ['name', 'wildcard', 'category', 'provider', 'purpose', 'duration'],
    cookies,
};

await writeFile(new URL('../data/open-cookie-database.json', import.meta.url), JSON.stringify(data));
await writeFile(new URL('../data/open-cookie-database-LICENSE.txt', import.meta.url), await (await fetch(LICENSE)).text());

console.log(`Open Cookie Database: ${cookies.length} cookies`);
