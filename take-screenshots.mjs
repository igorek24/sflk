import puppeteer from 'puppeteer';
import { mkdir } from 'fs/promises';

const BASE = 'http://localhost:3016';
const OUT = './docs/screenshots';
const CREDS = { identity: 'admin', password: 'screenshot123' };

await mkdir(OUT, { recursive: true });

const browser = await puppeteer.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-gpu'],
});

const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 900, deviceScaleFactor: 2 });

// Global text replacements for sensitive data
const REDACTIONS = [
    // Emails
    ['igor@syfocloud.com', 'john@example.com'],
    ['igor.kuz+test2@synoforce.com', 'jane+test@example.com'],
    ['igor.kuz@synoforce.com', 'jane@example.com'],
    ['admin@localhost', 'admin@example.com'],
    ['admin@syfocloud.com', 'admin@example.com'],
    // Real domains
    ['sfik.syfocloud.com', 'links.example.com'],
    ['sflk.onl', 'short.example.com'],
    ['short.io', 'go.example.com'],
    ['https://sflk.onl', 'https://short.example.com'],
    ['https://short.io', 'https://go.example.com'],
    ['syfocloud.com', 'example.com'],
    ['synoforce.com', 'example.com'],
    // Internal IPs -> demo domain
    ['http://0.0.0.0:3016', 'https://links.example.com'],
    ['http://172.22.1.81:3016', 'https://links.example.com'],
    ['0.0.0.0:3016', 'links.example.com'],
    ['172.22.1.81:3016', 'links.example.com'],
    // Usernames
    ['serveradmin', 'janeadmin'],
    ['verifytest2', 'testuser'],
    // Postal/SMTP settings
    ['re-noreply@comms.synoforce.com', 'noreply@mail.example.com'],
    ['comms.synoforce.com', 'mail.example.com'],
    ['smtp.synoforce.com', 'smtp.example.com'],
    ['https://postal.syfocloud.net', 'https://postal.example.com'],
    ['postal.syfocloud.net', 'postal.example.com'],
    // Matomo / Analytics
    ['https://matomo.example.com', 'https://matomo.example.com'],
    // Graylog
    ['graylog.example', 'graylog.example'],
];

async function redactPage() {
    await page.evaluate((replacements) => {
        const walk = (node) => {
            if (node.nodeType === 3) { // text node
                let text = node.textContent;
                for (const [from, to] of replacements) {
                    text = text.split(from).join(to);
                }
                if (text !== node.textContent) node.textContent = text;
            }
            // Also check input/textarea values
            if (node.tagName === 'INPUT' || node.tagName === 'TEXTAREA') {
                let val = node.value;
                for (const [from, to] of replacements) {
                    val = val.split(from).join(to);
                }
                if (val !== node.value) node.value = val;
            }
            // Check select option text
            if (node.tagName === 'OPTION') {
                let text = node.textContent;
                for (const [from, to] of replacements) {
                    text = text.split(from).join(to);
                }
                if (text !== node.textContent) node.textContent = text;
            }
            // Also handle href and title attributes
            if (node.nodeType === 1) {
                for (const attr of ['href', 'title', 'value', 'placeholder']) {
                    if (node.hasAttribute(attr)) {
                        let val = node.getAttribute(attr);
                        for (const [from, to] of replacements) {
                            val = val.split(from).join(to);
                        }
                        node.setAttribute(attr, val);
                    }
                }
            }
            for (const child of node.childNodes) walk(child);
        };
        walk(document.body);
    }, REDACTIONS);
}

async function snap(name, opts = {}) {
    await page.waitForNetworkIdle({ idleTime: 500 });
    await new Promise(r => setTimeout(r, 500));
    await redactPage();
    await new Promise(r => setTimeout(r, 300));
    const path = `${OUT}/${name}.png`;
    if (opts.fullPage !== false) opts.fullPage = true;
    await page.screenshot({ path, ...opts });
    console.log(`  -> ${path}`);
}

console.log('Taking screenshots with redactions...');

// 1. Login page
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle0' });
await snap('login', { fullPage: false });

// 2. Log in
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle0' });
await page.type('input[name="identity"]', CREDS.identity);
await page.type('input[name="password"]', CREDS.password);
await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle0' }),
    page.click('button[type="submit"]'),
]);

// 3. User Dashboard
await page.goto(`${BASE}/dashboard`, { waitUntil: 'networkidle0' });
await snap('dashboard');

// 4. Links list
await page.goto(`${BASE}/dashboard/links`, { waitUntil: 'networkidle0' });
await snap('links');

// 5. Create link page
await page.goto(`${BASE}/dashboard/links/create`, { waitUntil: 'networkidle0' });
await snap('create-link', { fullPage: false });

// 6. API Keys page
await page.goto(`${BASE}/dashboard/api-keys`, { waitUntil: 'networkidle0' });
await snap('api-keys', { fullPage: false });

// 7. Admin Dashboard
await page.goto(`${BASE}/admin`, { waitUntil: 'networkidle0' });
await snap('admin-dashboard');

// 8. Admin Users
await page.goto(`${BASE}/admin/users`, { waitUntil: 'networkidle0' });
await snap('admin-users');

// 9. Admin Links
await page.goto(`${BASE}/admin/links`, { waitUntil: 'networkidle0' });
await snap('admin-links');

// 10. Admin Settings
await page.goto(`${BASE}/admin/settings`, { waitUntil: 'networkidle0' });
await snap('admin-settings');

// 11. Admin Domains
await page.goto(`${BASE}/admin/domains`, { waitUntil: 'networkidle0' });
await snap('admin-domains', { fullPage: false });

await browser.close();
console.log('Done!');
