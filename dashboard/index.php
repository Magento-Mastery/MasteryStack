<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark light">
<meta name="theme-color" content="#0B100E">
<title>MasteryStack console</title>
<script>
(function () {
  var key = 'masterystack-theme';
  var theme = null;
  try { theme = localStorage.getItem(key); } catch (error) {}
  if (theme !== 'light' && theme !== 'dark') {
    theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
  }
  document.documentElement.dataset.theme = theme;
})();
</script>
<link rel="stylesheet" href="assets/dashboard.css">
<script src="assets/dashboard.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app">
  <aside class="sidebar">
    <div class="brand">
      <svg class="brand-mark" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
        <defs>
          <mask id="masterystack-slices" maskUnits="userSpaceOnUse" x="0" y="0" width="64" height="64">
            <rect width="64" height="64" fill="#fff"/>
            <rect x="0" y="22" width="64" height="3.5" fill="#000"/>
            <rect x="0" y="38.5" width="64" height="3.5" fill="#000"/>
          </mask>
        </defs>
        <rect width="64" height="64" rx="14.7" fill="var(--mark-tile)" stroke="var(--mark-line)"/>
        <path d="M12 50V14L32 34L52 14V50" fill="none" stroke="currentColor" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" mask="url(#masterystack-slices)"/>
      </svg>
      <span class="brand-copy">
        <span class="brand-name">MasteryStack</span>
        <span class="brand-tagline">One stack. All your projects.</span>
      </span>
    </div>
    <nav class="nav" aria-label="Dashboard sections">
      <a class="nav-link is-active" href="#overview" aria-current="location">Overview</a>
      <a class="nav-link" href="#services">Services <span class="nav-meta" data-nav="services"></span></a>
      <a class="nav-link" href="#php">PHP <span class="nav-meta" data-nav="php"></span></a>
      <a class="nav-link" href="#databases">Databases <span class="nav-meta" data-nav="databases"></span></a>
      <a class="nav-link" href="#sites">Sites <span class="nav-meta" data-nav="sites"></span></a>
      <a class="nav-link" href="#mail-tools">Mail &amp; Tools</a>
    </nav>
    <div class="sidebar-footer">
      <a class="text-link" href="dashboard.php">Raw status JSON</a>
      <span>Local only. Nothing leaves this machine.</span>
    </div>
  </aside>

  <div class="workspace">
    <header class="topbar">
      <span class="topbar-title">Console <span class="topbar-sep">/</span> <span id="topbar-section">Overview</span></span>
      <div class="topbar-actions">
        <time class="topbar-updated" id="updated" aria-live="polite">Loading status…</time>
        <button class="button button-quiet" type="button" id="refresh" aria-controls="main">Refresh</button>
        <button class="button button-quiet" type="button" id="theme-toggle">Light mode</button>
      </div>
    </header>

    <main class="main" id="main" tabindex="-1" aria-busy="true">
      <div class="notice" id="notice" role="status" hidden></div>
      <span class="sr-only" id="copy-status" role="status" aria-live="polite"></span>

      <section class="section section-overview" id="overview" aria-labelledby="overview-title">
        <div class="section-head">
          <div>
            <h1 id="overview-title">Overview</h1>
            <p class="section-lead">Live status for the local stack. Every refresh probes the allowlisted services.</p>
          </div>
          <span class="live-indicator" title="Statuses refresh every 15 seconds"><span class="live-dot" aria-hidden="true"></span>Live · 15s</span>
        </div>

        <dl class="summary" aria-label="Stack summary">
          <div class="summary-item">
            <dt>Services up</dt>
            <dd class="summary-value" data-summary="services">—</dd>
            <dd class="summary-meta" data-summary-meta="services">Loading</dd>
          </div>
          <div class="summary-item">
            <dt>Sites</dt>
            <dd class="summary-value" data-summary="sites">—</dd>
            <dd class="summary-meta" data-summary-meta="sites">Loading</dd>
          </div>
          <div class="summary-item">
            <dt>Databases</dt>
            <dd class="summary-value" data-summary="databases">—</dd>
            <dd class="summary-meta" data-summary-meta="databases">Loading</dd>
          </div>
          <div class="summary-item">
            <dt>Default PHP</dt>
            <dd class="summary-value" data-summary="php">—</dd>
            <dd class="summary-meta" data-summary-meta="php">Loading</dd>
          </div>
        </dl>

        <div class="overview-grid">
          <section class="panel" aria-labelledby="health-title">
            <h2 id="health-title">Stack health</h2>
            <dl class="facts" data-health>
              <div class="fact"><dt class="fact-label">Core services</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">Optional services</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">Database servers</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">Mail catcher</dt><dd class="fact-value">Loading…</dd></div>
            </dl>
          </section>
          <section class="panel" aria-labelledby="runtime-title">
            <h2 id="runtime-title">Runtime</h2>
            <dl class="facts" data-runtime>
              <div class="fact"><dt class="fact-label">Default PHP</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">Dashboard PHP</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">Nginx</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">MySQL 8.0</dt><dd class="fact-value">Loading…</dd></div>
              <div class="fact"><dt class="fact-label">MySQL 8.4</dt><dd class="fact-value">Loading…</dd></div>
            </dl>
          </section>
        </div>

        <section class="panel panel-attention" aria-labelledby="attention-title">
          <h2 id="attention-title">Needs attention</h2>
          <div data-attention>
            <p class="empty">Loading core service checks…</p>
          </div>
        </section>
      </section>

      <section class="section" id="services" aria-labelledby="services-title">
        <div class="section-head">
          <div>
            <h2 id="services-title">Services</h2>
            <p class="section-lead">Compact status for core and optional services. Optional services report <em>not enabled</em> until started.</p>
          </div>
        </div>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Services table">
          <table class="table">
            <caption class="sr-only">Stack services with status, version, published port, and action</caption>
            <thead>
              <tr>
                <th scope="col">Service</th>
                <th scope="col">Status</th>
                <th scope="col">Version</th>
                <th scope="col">Port</th>
                <th scope="col">Action</th>
              </tr>
            </thead>
            <tbody data-services>
              <tr><td colspan="5" class="empty">Loading services…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="section" id="php" aria-labelledby="php-title">
        <div class="section-head">
          <div>
            <h2 id="php-title">PHP</h2>
            <p class="section-lead">Every PHP runtime in the stack, with loaded extensions and key limits. Extensions missing from the selected runtime are marked.</p>
          </div>
        </div>
        <div class="tabs" role="tablist" aria-label="PHP runtime" data-php-tabs></div>
        <div class="php-grid">
          <section class="panel" aria-labelledby="php-runtime-title">
            <h2 id="php-runtime-title" class="panel-title">Runtime</h2>
            <dl class="facts" data-php-runtime>
              <div class="fact"><dt class="fact-label">Loading</dt><dd class="fact-value">…</dd></div>
            </dl>
          </section>
          <section class="panel" aria-labelledby="php-limits-title">
            <h2 id="php-limits-title" class="panel-title">Limits</h2>
            <table class="mini-table">
              <caption class="sr-only">PHP runtime limits</caption>
              <tbody data-php-limits>
                <tr><td class="empty" colspan="2">Loading limits…</td></tr>
              </tbody>
            </table>
          </section>
        </div>
        <section class="panel" aria-labelledby="php-extensions-title">
          <div class="panel-head">
            <h2 id="php-extensions-title" class="panel-title">Extensions</h2>
            <span class="count" data-extension-count></span>
          </div>
          <ul class="chips" data-extensions>
            <li class="empty">Loading extensions…</li>
          </ul>
        </section>
      </section>

      <section class="section" id="databases" aria-labelledby="databases-title">
        <div class="section-head">
          <div>
            <h2 id="databases-title">Databases</h2>
            <p class="section-lead">Server status and application database sizes from <code>information_schema</code>.</p>
          </div>
          <div class="section-tools">
            <label class="search">
              <span class="sr-only">Filter databases</span>
              <input class="search-input" type="search" placeholder="Filter databases" data-search="databases" autocomplete="off" spellcheck="false">
            </label>
          </div>
        </div>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Database servers table">
          <table class="table">
            <caption class="sr-only">MySQL servers with status, version, published port, and database count</caption>
            <thead>
              <tr>
                <th scope="col">Server</th>
                <th scope="col">Status</th>
                <th scope="col">Version</th>
                <th scope="col">Port</th>
                <th scope="col">Databases</th>
              </tr>
            </thead>
            <tbody data-database-servers>
              <tr><td colspan="5" class="empty">Loading database servers…</td></tr>
            </tbody>
          </table>
        </div>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Database inventory table">
          <table class="table">
            <caption class="sr-only">Database names, server, size, and schema type</caption>
            <thead>
              <tr>
                <th scope="col">Database</th>
                <th scope="col">Server</th>
                <th scope="col">Size</th>
                <th scope="col">Type</th>
              </tr>
            </thead>
            <tbody data-databases>
              <tr><td colspan="4" class="empty">Loading database inventory…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="section" id="sites" aria-labelledby="sites-title">
        <div class="section-head">
          <div>
            <h2 id="sites-title">Sites</h2>
            <p class="section-lead">Virtual hosts generated in <code>config/nginx/conf.d</code>, read-only from the dashboard service, with a live health check.</p>
          </div>
          <div class="section-tools">
            <label class="search">
              <span class="sr-only">Filter sites</span>
              <input class="search-input" type="search" placeholder="Filter sites" data-search="sites" autocomplete="off" spellcheck="false">
            </label>
          </div>
        </div>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Virtual hosts table">
          <table class="table">
            <caption class="sr-only">Virtual hosts with domain, document root, PHP version, health, and action</caption>
            <thead>
              <tr>
                <th scope="col">Domain</th>
                <th scope="col">Root</th>
                <th scope="col">PHP</th>
                <th scope="col">Health</th>
                <th scope="col">Action</th>
              </tr>
            </thead>
            <tbody data-sites>
              <tr><td colspan="5" class="empty">Loading sites…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="section" id="mail-tools" aria-labelledby="mail-tools-title">
        <div class="section-head">
          <div>
            <h2 id="mail-tools-title">Mail &amp; Tools</h2>
            <p class="section-lead">Local mail catchers and developer tools. Links open only when the service is up.</p>
          </div>
        </div>
        <div class="tool-grid">
          <section class="panel" aria-labelledby="mail-title">
            <h2 id="mail-title" class="panel-title">Mail</h2>
            <ul class="tool-list" data-mail>
              <li class="empty">Loading mail catchers…</li>
            </ul>
          </section>
          <section class="panel" aria-labelledby="tools-title">
            <h2 id="tools-title" class="panel-title">Tools</h2>
            <ul class="tool-list" data-tools>
              <li class="empty">Loading tools…</li>
            </ul>
          </section>
        </div>
      </section>

      <footer class="page-footer">
        <span>MasteryStack dashboard · local development only</span>
        <a href="dashboard.php">Raw status JSON</a>
      </footer>
    </main>
  </div>
</div>
<noscript>
  <div class="notice notice-noscript">JavaScript is required for live status. Open <a href="dashboard.php">dashboard.php</a> for the raw JSON payload.</div>
</noscript>
</body>
</html>
