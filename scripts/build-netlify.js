/**
 * ============================================================================
 * SHAWWITE FRUITS — NETLIFY STATIC FRONTEND BUILDER
 * File: scripts/build-netlify.js
 * ============================================================================
 * Merakit tampilan asli dari file modular PHP (index.php, includes/, views/,
 * login.php, register.php, assets/, logo.png) menjadi file HTML statis di
 * folder `netlify-dist/` tanpa mengubah tampilan atau fungsi sedikit pun.
 *
 * Seluruh panggilan API (`api.php`) akan di-proxy otomatis oleh `netlify.toml`
 * ke backend PHP & MySQL di Railway.
 */

const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const OUT_DIR = path.join(ROOT, 'netlify-dist');

function readText(relPath) {
  return fs.readFileSync(path.join(ROOT, relPath), 'utf8');
}

function stripPhpBlocks(content) {
  return content.replace(/<\?php[\s\S]*?\?>\s*/g, '').trimStart();
}

function copyRecursive(src, dest) {
  if (!fs.existsSync(src)) return;
  const stat = fs.statSync(src);
  if (stat.isDirectory()) {
    fs.mkdirSync(dest, { recursive: true });
    for (const entry of fs.readdirSync(src)) {
      copyRecursive(path.join(src, entry), path.join(dest, entry));
    }
  } else {
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    fs.copyFileSync(src, dest);
  }
}

function buildIndexHtml() {
  const header = stripPhpBlocks(readText('includes/header.php'));
  const modalLogin = stripPhpBlocks(readText('includes/modal_login.php'));
  const sidebar = stripPhpBlocks(readText('includes/sidebar.php'));
  const topbar = stripPhpBlocks(readText('includes/topbar.php'));
  const catalog = stripPhpBlocks(readText('views/catalog.php'));
  const sellerProducts = stripPhpBlocks(readText('views/seller_products.php'));
  const adminUsers = stripPhpBlocks(readText('views/admin_users.php'));
  const footer = stripPhpBlocks(readText('includes/footer.php'));

  return [
    header,
    modalLogin,
    '',
    '  <!-- MAIN SANTORINI NEUMORPHIC APP SHELL -->',
    '  <div class="neu-shell">',
    sidebar,
    '',
    '    <!-- 2. MAIN WORKSPACE CONTENT -->',
    '    <div style="min-width: 0;">',
    topbar,
    catalog,
    sellerProducts,
    adminUsers,
    '    </div>',
    '  </div>',
    '',
    footer,
  ].join('\n');
}

function applyCacheBusting(html, version) {
  return html
    .replace(/assets\/js\/app\.js(\?v=[^"']*)?/g, `assets/js/app.js?v=${version}`)
    .replace(/assets\/css\/style\.css(\?v=[^"']*)?/g, `assets/css/style.css?v=${version}`)
    .replace(/assets\/css\/auth\.css(\?v=[^"']*)?/g, `assets/css/auth.css?v=${version}`);
}

function main() {
  console.log('🍍 Building ShawWite Fruits static frontend for Netlify...');
  const buildVersion = Date.now().toString();

  // Bersihkan folder output lama
  fs.rmSync(OUT_DIR, { recursive: true, force: true });
  fs.mkdirSync(OUT_DIR, { recursive: true });

  // 1. Bangun index.html (identik dengan index.php)
  fs.writeFileSync(path.join(OUT_DIR, 'index.html'), applyCacheBusting(buildIndexHtml(), buildVersion), 'utf8');
  console.log('  ✓ netlify-dist/index.html');

  // 2. Bangun login.html (identik dengan login.php)
  const loginHtml = applyCacheBusting(stripPhpBlocks(readText('login.php')), buildVersion);
  fs.writeFileSync(path.join(OUT_DIR, 'login.html'), loginHtml, 'utf8');
  console.log('  ✓ netlify-dist/login.html');

  // 3. Bangun register.html (identik dengan register.php)
  const registerHtml = applyCacheBusting(stripPhpBlocks(readText('register.php')), buildVersion);
  fs.writeFileSync(path.join(OUT_DIR, 'register.html'), registerHtml, 'utf8');
  console.log('  ✓ netlify-dist/register.html');

  // 4. Salin seluruh aset CSS, JS, logo, dan favicon
  copyRecursive(path.join(ROOT, 'assets'), path.join(OUT_DIR, 'assets'));
  console.log('  ✓ netlify-dist/assets/');

  const logoSrc = fs.existsSync(path.join(ROOT, 'logo.png'))
    ? path.join(ROOT, 'logo.png')
    : path.join(ROOT, 'public', 'logo.png');
  if (fs.existsSync(logoSrc)) {
    fs.copyFileSync(logoSrc, path.join(OUT_DIR, 'logo.png'));
    console.log('  ✓ netlify-dist/logo.png');
  }

  const faviconSrc = path.join(ROOT, 'public', 'favicon.ico');
  if (fs.existsSync(faviconSrc)) {
    fs.copyFileSync(faviconSrc, path.join(OUT_DIR, 'favicon.ico'));
    console.log('  ✓ netlify-dist/favicon.ico');
  }

  console.log('✅ Build Netlify selesai! Folder siap publish: netlify-dist/');
}

main();
