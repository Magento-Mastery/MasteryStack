(() => {
  'use strict';

  const THEME_KEY = 'masterystack-theme';
  const stateLabels = {
    up: 'Up',
    down: 'Down',
    'not enabled': 'Not enabled',
    unknown: 'Unknown',
  };
  const serviceLabels = {
    nginx: 'Nginx',
    dashboard: 'Dashboard',
    php82: 'PHP 8.2',
    php83: 'PHP 8.3',
    php84: 'PHP 8.4',
    php85: 'PHP 8.5',
    mysql80: 'MySQL 8.0',
    mysql84: 'MySQL 8.4',
    mailpit: 'Mailpit',
    mailhog: 'MailHog',
    phpmyadmin: 'phpMyAdmin',
    portainer: 'Portainer',
    redis: 'Redis',
    rabbitmq: 'RabbitMQ',
    valkey: 'Valkey',
    node: 'Node',
    opensearch: 'OpenSearch',
    'opensearch-dashboards': 'OpenSearch Dashboards',
    elasticsearch: 'Elasticsearch',
    kibana: 'Kibana',
  };
  const limitLabels = {
    memory_limit: 'Memory limit',
    max_execution_time: 'Max execution time',
    max_input_time: 'Max input time',
    upload_max_filesize: 'Upload max filesize',
    post_max_size: 'Post max size',
    max_input_vars: 'Max input vars',
  };
  const toolNotes = {
    mailpit: 'SMTP catcher and inbox',
    mailhog: 'Compatibility inbox',
    phpmyadmin: 'Database UI',
    portainer: 'Container management',
    opensearch: 'Search engine',
    'opensearch-dashboards': 'OpenSearch UI',
    elasticsearch: 'Search engine',
    kibana: 'Elasticsearch UI',
    rabbitmq: 'Queue management',
    node: 'Dev server',
  };
  const sectionLabels = {
    overview: 'Overview',
    services: 'Services',
    php: 'PHP',
    databases: 'Databases',
    sites: 'Sites',
    'mail-tools': 'Mail & Tools',
  };
  const REFRESH_MS = 15000;
  const searchState = { sites: '', databases: '' };
  const startCommands = {
    nginx: './masterystack start nginx',
    dashboard: './masterystack start dashboard',
    php82: './masterystack start php82',
    php83: './masterystack start php83',
    php84: './masterystack start php84',
    php85: './masterystack start php85',
    mysql80: './masterystack start mysql80',
    mysql84: './masterystack start mysql84',
    mailpit: './masterystack start mailpit',
    phpmyadmin: './masterystack start phpmyadmin',
    portainer: './masterystack start portainer',
    mailhog: './masterystack optional mailhog up',
    node: './masterystack optional node up',
    redis: './masterystack optional redis up',
    rabbitmq: './masterystack optional rabbitmq up',
    valkey: './masterystack optional valkey up',
    opensearch: './masterystack search opensearch',
    'opensearch-dashboards': './masterystack search opensearch',
    elasticsearch: './masterystack search elasticsearch',
    kibana: './masterystack search elasticsearch',
  };

  const main = document.getElementById('main');
  const notice = document.getElementById('notice');
  const updated = document.getElementById('updated');
  const refresh = document.getElementById('refresh');
  const themeToggle = document.getElementById('theme-toggle');
  const navLinks = [...document.querySelectorAll('.nav-link')];
  const sections = navLinks
    .map((link) => document.getElementById(link.hash.slice(1)))
    .filter(Boolean);
  const topbarSection = document.getElementById('topbar-section');
  const copyStatus = document.getElementById('copy-status');

  let currentData = null;
  let selectedPhp = null;
  let scrollTicking = false;
  let loading = false;

  function node(tag, className, text) {
    const element = document.createElement(tag);
    if (className) {
      element.className = className;
    }
    if (text !== undefined && text !== null) {
      element.textContent = String(text);
    }
    return element;
  }

  function emptyRow(columns, text) {
    const row = node('tr');
    const cell = node('td', 'empty', text);
    cell.colSpan = columns;
    row.append(cell);
    return row;
  }

  function copyButton(text, label) {
    const button = node('button', 'copy-button', 'Copy');
    button.type = 'button';
    button.dataset.copy = text;
    button.setAttribute('aria-label', label);
    return button;
  }

  function commandBlock(command, label) {
    const wrapper = node('div', 'command-block');
    wrapper.append(node('code', 'command', command), copyButton(command, label));
    return wrapper;
  }

  function inlineCommand(command, label) {
    const wrapper = node('span', 'command-inline');
    wrapper.append(node('code', '', command), copyButton(command, label));
    return wrapper;
  }

  function connectionLine(value, label) {
    const line = node('div', 'port-row');
    line.append(node('code', '', value), copyButton(value, label));
    return line;
  }

  function normalizeQuery(value) {
    return String(value || '').trim().toLowerCase();
  }

  function matchesQuery(value, query) {
    return !query || String(value).toLowerCase().includes(query);
  }

  async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      try {
        await navigator.clipboard.writeText(text);
        return;
      } catch (error) {
        // ponytail: fall through to execCommand when clipboard permission is denied.
      }
    }

    const area = node('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '0';
    area.style.left = '-9999px';
    area.style.opacity = '0';
    document.body.append(area);
    area.select();
    area.setSelectionRange(0, area.value.length);
    const copied = document.execCommand('copy');
    area.remove();
    if (!copied) {
      throw new Error('Copy failed');
    }
  }

  function markCopied(button) {
    button.textContent = 'Copied';
    button.classList.add('is-copied');
    if (copyStatus) {
      copyStatus.textContent = 'Copied to clipboard.';
    }
    clearTimeout(button.copyTimer);
    button.copyTimer = setTimeout(() => {
      button.textContent = 'Copy';
      button.classList.remove('is-copied');
    }, 1500);
  }

  function stateLabel(state) {
    return stateLabels[state] || 'Unknown';
  }

  function statusBadge(state) {
    const key = String(state || 'unknown').replace(/\s+/g, '-');
    const known = ['up', 'down', 'not-enabled', 'unknown'].includes(key) ? key : 'unknown';
    const badge = node('span', `status status-${known}`);
    const mark = node('span', 'status-mark');
    mark.setAttribute('aria-hidden', 'true');
    badge.append(mark, document.createTextNode(stateLabel(state)));
    return badge;
  }

  function healthChip(label, state, value, detail) {
    const key = String(state || 'unknown').replace(/\s+/g, '-');
    const known = ['up', 'down', 'not-enabled', 'unknown'].includes(key) ? key : 'unknown';
    const chip = node('span', `health-chip health-${known}`);
    chip.append(node('span', 'health-label', label));
    chip.append(node('span', 'health-value', value || stateLabel(state)));
    chip.title = `${label}: ${stateLabel(state)}${detail ? ` — ${detail}` : ''}`;
    return chip;
  }

  function renderSiteHealth(health) {
    const wrap = node('div', 'health-list');
    const respond = health?.responds || {};
    const httpState = respond.state || 'unknown';
    wrap.append(healthChip('HTTP', httpState, respond.code ? `HTTP ${respond.code}` : null));

    const phpState = health?.php || 'unknown';
    wrap.append(healthChip('PHP', phpState, null, health?.php_service ? labelForService(health.php_service) : null));

    if (health?.root_exists === false) {
      wrap.append(healthChip('Root', 'down', 'missing'));
    }

    return wrap;
  }

  function labelForService(name) {
    if (serviceLabels[name]) {
      return serviceLabels[name];
    }
    return String(name).replace(/-/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function serviceFor(data, name) {
    return (data.services || []).find((service) => service.name === name);
  }

  function serviceState(data, name) {
    return serviceFor(data, name)?.state || 'unknown';
  }

  function serviceVersion(data, name) {
    if (name === 'nginx') {
      return data.nginx?.version && data.nginx.version !== 'unknown' ? data.nginx.version : '—';
    }
    if (name === 'dashboard') {
      return data.php?.[0]?.version || '—';
    }
    const php = String(name).match(/^php(8)([2-5])$/);
    if (php) {
      return `${php[1]}.${php[2]}`;
    }
    const mysql = (data.mysql || []).find((server) => server.service === name);
    if (mysql && mysql.version && mysql.version !== 'unknown') {
      return mysql.version;
    }
    return '—';
  }

  function renderPortCell(data, name) {
    const ports = (data.ports || []).filter((port) => port.service === name);
    const cell = node('td', 'cell-mono');
    if (!ports.length) {
      cell.textContent = name === 'dashboard' || /^php8[2-5]$/.test(name) ? 'internal' : '—';
      return cell;
    }

    const list = node('div', 'port-list');
    ports.forEach((port) => {
      const target = `127.0.0.1:${port.port}`;
      const line = connectionLine(target, `Copy connection ${target} for ${labelForService(name)}`);
      line.firstChild.title = `${target} -> container ${port.container_port}`;
      list.append(line);
    });
    cell.append(list);
    return cell;
  }

  function serviceLink(data, name) {
    const links = data.links || {};
    const keys = {
      nginx: 'dashboard',
      dashboard: 'dashboard',
      mysql80: 'phpmyadmin',
      mysql84: 'phpmyadmin',
      mailpit: 'mailpit',
      mailhog: 'mailhog',
      phpmyadmin: 'phpmyadmin',
      portainer: 'portainer',
      opensearch: 'opensearch',
      'opensearch-dashboards': 'opensearch-dashboards',
      elasticsearch: 'elasticsearch',
      kibana: 'kibana',
      rabbitmq: 'rabbitmq',
      node: 'node',
    };
    return keys[name] ? links[keys[name]] : null;
  }

  function actionLink(href, text, label, external = true) {
    const link = node('a', 'action-link', text);
    link.href = href;
    link.setAttribute('aria-label', label);
    if (external) {
      link.target = '_blank';
      link.rel = 'noopener';
    }
    return link;
  }

  function unavailable(state) {
    return node('span', 'muted', state === 'not enabled' ? 'Not enabled' : stateLabel(state));
  }

  function serviceAction(data, name) {
    const state = serviceState(data, name);
    if (name === 'dashboard' || /^php8[2-5]$/.test(name)) {
      return state === 'up'
        ? actionLink('#php', 'Runtime', 'Open PHP runtime details', false)
        : unavailable(state);
    }
    if (state === 'not enabled' && startCommands[name]) {
      return commandBlock(startCommands[name], `Copy start command for ${labelForService(name)}`);
    }
    if (name === 'redis' || name === 'valkey') {
      return node('span', 'muted', state === 'up' ? 'No web UI' : stateLabel(state));
    }
    const href = serviceLink(data, name);
    if (href && state === 'up') {
      return actionLink(href, 'Open', `Open ${labelForService(name)}`);
    }
    if (href) {
      return unavailable(state);
    }
    return node('span', 'muted', '—');
  }

  function formatBytes(bytes) {
    if (!Number.isFinite(bytes) || bytes < 0) {
      return '—';
    }
    if (bytes === 0) {
      return '0 B';
    }
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const power = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
    const value = bytes / 1024 ** power;
    return `${value >= 10 || power === 0 ? value.toFixed(0) : value.toFixed(1)} ${units[power]}`;
  }

  function setSummary(key, value, meta) {
    const valueElement = document.querySelector(`[data-summary="${key}"]`);
    const metaElement = document.querySelector(`[data-summary-meta="${key}"]`);
    if (valueElement) {
      valueElement.textContent = value;
    }
    if (metaElement) {
      metaElement.textContent = meta;
    }
  }

  function setNavCount(key, value) {
    const element = document.querySelector(`[data-nav="${key}"]`);
    if (element) {
      element.textContent = value;
    }
  }

  function setFacts(target, rows) {
    target.replaceChildren();
    rows.forEach((row) => {
      const wrapper = node('div', 'fact');
      wrapper.append(node('dt', 'fact-label', row.label));
      const value = node('dd', 'fact-value');
      if (row.value instanceof Node) {
        value.append(row.value);
      } else {
        value.textContent = row.value ?? '—';
      }
      if (row.note) {
        value.append(node('span', 'fact-note', row.note));
      }
      wrapper.append(value);
      target.append(wrapper);
    });
  }

  function siteUrl(domain, port) {
    const suffix = Number(port) && Number(port) !== 80 ? `:${port}` : '';
    return `http://${domain}${suffix}`;
  }

  function renderSummary(data) {
    const services = data.services || [];
    const up = services.filter((service) => service.state === 'up').length;
    const down = services.filter((service) => service.state === 'down').length;
    const notEnabled = services.filter((service) => service.state === 'not enabled').length;
    const vhosts = Array.isArray(data.vhosts) ? data.vhosts : null;
    const mysql = Array.isArray(data.mysql) ? data.mysql : [];
    const knownServers = mysql.filter((server) => Array.isArray(server.databases));
    const databases = knownServers.flatMap((server) =>
      server.databases.filter((database) => !database.system)
    );
    const serversUp = mysql.filter((server) => server.state === 'up').length;
    const databaseValue = knownServers.length ? String(databases.length) : '—';
    let databaseMeta = mysql.length ? `${serversUp}/${mysql.length} servers up` : 'unavailable';
    if (knownServers.length && knownServers.length < mysql.length) {
      databaseMeta += ' · partial';
    }

    setSummary(
      'services',
      services.length ? `${up}/${services.length}` : '—',
      services.length
        ? down || notEnabled
          ? `${down} down · ${notEnabled} not enabled`
          : 'all responding'
        : 'unavailable'
    );
    setSummary(
      'sites',
      vhosts ? String(vhosts.length) : '—',
      vhosts ? 'generated vhosts' : 'vhosts unavailable'
    );
    setSummary('databases', databaseValue, databaseMeta);
    setSummary('php', data.default_php || 'unknown', 'site default');

    setNavCount('services', services.length ? `${up}/${services.length}` : '—');
    setNavCount('sites', vhosts ? String(vhosts.length) : '—');
    setNavCount('databases', databaseValue);
    setNavCount('php', data.default_php || '—');
  }

  function renderHealth(data) {
    const services = data.services || [];
    const core = services.filter((service) => service.kind === 'core');
    const optional = services.filter((service) => service.kind === 'optional');
    const mysql = Array.isArray(data.mysql) ? data.mysql : [];
    const mail = serviceFor(data, 'mailpit');

    setFacts(document.querySelector('[data-health]'), [
      {
        label: 'Core services',
        value: `${core.filter((service) => service.state === 'up').length} of ${core.length} up`,
      },
      {
        label: 'Optional services',
        value: `${optional.filter((service) => service.state === 'up').length} of ${optional.length} enabled`,
      },
      {
        label: 'Database servers',
        value: `${mysql.filter((server) => server.state === 'up').length} of ${mysql.length} up`,
      },
      {
        label: 'Mail catcher',
        value: mail ? statusBadge(mail.state) : '—',
        note: mail ? labelForService(mail.name) : null,
      },
    ]);
  }

  function renderRuntime(data) {
    const php = data.php?.[0];
    const mysqlVersion = (name) => {
      const server = (data.mysql || []).find((entry) => entry.service === name);
      return server && server.version && server.version !== 'unknown' ? server.version : '—';
    };

    setFacts(document.querySelector('[data-runtime]'), [
      { label: 'Default PHP', value: data.default_php || 'unknown' },
      {
        label: 'Dashboard PHP',
        value: php?.version || '—',
        note: php ? `${php.extensions?.length || 0} extensions` : null,
      },
      {
        label: 'Nginx',
        value: data.nginx?.version && data.nginx.version !== 'unknown' ? data.nginx.version : '—',
      },
      { label: 'MySQL 8.0', value: mysqlVersion('mysql80') },
      { label: 'MySQL 8.4', value: mysqlVersion('mysql84') },
    ]);
  }

  function renderAttention(data) {
    const target = document.querySelector('[data-attention]');
    const services = data.services || [];
    const core = services.filter((service) => service.kind === 'core');
    const problems = core.filter((service) => service.state !== 'up');
    const notEnabled = services.filter(
      (service) => service.kind === 'optional' && service.state === 'not enabled'
    );
    const parts = [];

    if (!core.length) {
      parts.push(node('p', 'empty', 'Core service data is unavailable.'));
    } else if (!problems.length) {
      parts.push(node('p', 'empty empty-ok', 'All core services are responding.'));
    } else {
      parts.push(
        node(
          'p',
          'empty',
          problems.length === 1
            ? 'One core service needs attention.'
            : `${problems.length} core services need attention.`
        )
      );
      const list = node('ul', 'attention-list');
      problems.forEach((service) => {
        const item = node('li', 'attention-item');
        const head = node('div', 'attention-head');
        const name = node('span', 'service-name');
        name.append(node('span', 'service-label', labelForService(service.name)));
        name.append(node('span', 'service-meta', service.name));
        head.append(name, statusBadge(service.state));
        item.append(head);

        const hints = node('div', 'attention-hints');
        hints.append(
          commandBlock(
            startCommands[service.name] || `./masterystack start ${service.name}`,
            `Copy start command for ${labelForService(service.name)}`
          )
        );
        hints.append(
          commandBlock(
            `./masterystack logs ${service.name}`,
            `Copy logs command for ${labelForService(service.name)}`
          )
        );
        item.append(hints);
        list.append(item);
      });
      parts.push(list);
    }

    if (notEnabled.length) {
      parts.push(
        node(
          'p',
          'muted-line',
          `Optional services not enabled: ${notEnabled
            .map((service) => labelForService(service.name))
            .join(', ')}.`
        )
      );
    }

    target.replaceChildren(...parts);
  }

  function renderServices(data) {
    const body = document.querySelector('[data-services]');
    const services = data.services || [];
    if (!services.length) {
      body.replaceChildren(emptyRow(5, 'Service data is unavailable.'));
      return;
    }

    const rows = services.map((service) => {
      const row = node('tr');
      const nameCell = node('td');
      const name = node('div', 'service-name');
      name.append(node('span', 'service-label', labelForService(service.name)));
      name.append(
        node(
          'span',
          'service-meta',
          service.profile ? `${service.name} · profile: ${service.profile}` : service.name
        )
      );
      nameCell.append(name);

      const statusCell = node('td');
      statusCell.append(statusBadge(service.state));

      const versionCell = node('td', 'cell-mono', serviceVersion(data, service.name));
      const portCell = renderPortCell(data, service.name);

      const actionCell = node('td');
      actionCell.append(serviceAction(data, service.name));

      row.append(nameCell, statusCell, versionCell, portCell, actionCell);
      return row;
    });

    body.replaceChildren(...rows);
  }

  function renderPhpTabs(runtimes, selected) {
    const target = document.querySelector('[data-php-tabs]');
    if (!target) {
      return;
    }

    target.replaceChildren(
      ...runtimes.map((runtime) => {
        const tab = node('button', 'tab');
        tab.type = 'button';
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-selected', runtime.service === selected.service ? 'true' : 'false');
        tab.append(
          node('span', 'tab-label', runtime.service === 'dashboard' ? 'Dashboard' : labelForService(runtime.service)),
          statusBadge(runtime.state)
        );
        tab.addEventListener('click', () => {
          selectedPhp = runtime.service;
          if (currentData) {
            renderPhp(currentData);
          }
        });
        return tab;
      })
    );
  }

  function renderPhp(data) {
    const runtimes = Array.isArray(data.php) ? data.php : [];
    const runtime = document.querySelector('[data-php-runtime]');
    const limits = document.querySelector('[data-php-limits]');
    const extensions = document.querySelector('[data-extensions]');
    const extensionCount = document.querySelector('[data-extension-count]');
    const tabs = document.querySelector('[data-php-tabs]');

    if (!runtimes.length) {
      if (tabs) {
        tabs.replaceChildren();
      }
      setFacts(runtime, [{ label: 'Runtime', value: 'unavailable' }]);
      limits.replaceChildren(emptyRow(2, 'PHP runtime is unavailable.'));
      extensions.replaceChildren(node('li', 'empty', 'PHP runtime is unavailable.'));
      extensionCount.textContent = '';
      return;
    }

    const php = runtimes.find((entry) => entry.service === selectedPhp) || runtimes[0];
    selectedPhp = php.service;
    renderPhpTabs(runtimes, php);

    setFacts(runtime, [
      { label: 'Service', value: php.service === 'dashboard' ? 'Dashboard' : labelForService(php.service) },
      { label: 'Version', value: php.version && php.version !== 'unknown' ? php.version : '—' },
      { label: 'Status', value: stateLabel(php.state) },
      { label: 'Memory limit', value: php.limits?.memory_limit || '—' },
    ]);

    const limitRows = Object.entries(php.limits || {}).map(([key, value]) => {
      const row = node('tr');
      const term = node('th', '', limitLabels[key] || key);
      term.scope = 'row';
      row.append(term, node('td', '', value ?? '—'));
      return row;
    });
    limits.replaceChildren(...(limitRows.length ? limitRows : [emptyRow(2, 'Limits are unavailable.')]));

    const loaded = new Set(Array.isArray(php.extensions) ? php.extensions : []);
    const union = [...new Set(runtimes.flatMap((entry) => entry.extensions || []))].sort((a, b) =>
      a.localeCompare(b)
    );
    const missing = union.filter((extension) => !loaded.has(extension));

    if (!union.length) {
      extensions.replaceChildren(node('li', 'empty', 'No extensions reported.'));
      extensionCount.textContent = '';
      return;
    }

    extensions.replaceChildren(
      ...union.map((extension) => {
        const isLoaded = loaded.has(extension);
        const item = node('li', isLoaded ? 'chip' : 'chip chip-missing', extension);
        if (!isLoaded) {
          item.title = `Not loaded in ${php.service === 'dashboard' ? 'Dashboard' : labelForService(php.service)}`;
        }
        return item;
      })
    );
    extensionCount.textContent = `${loaded.size} loaded · ${missing.length} missing`;
  }

  function renderDatabases(data) {
    const serverBody = document.querySelector('[data-database-servers]');
    const inventoryBody = document.querySelector('[data-databases]');
    const mysql = Array.isArray(data.mysql) ? data.mysql : [];

    if (!mysql.length) {
      serverBody.replaceChildren(emptyRow(5, 'Database server data is unavailable.'));
      inventoryBody.replaceChildren(emptyRow(4, 'Database inventory is unavailable.'));
      return;
    }

    serverBody.replaceChildren(
      ...mysql.map((server) => {
        const row = node('tr');
        const count = Array.isArray(server.databases)
          ? server.databases.filter((database) => !database.system).length
          : '—';
        const countCell = node('td', 'cell-mono', String(count));
        if (Array.isArray(server.databases)) {
          const system = server.databases.filter((database) => database.system).length;
          countCell.title = `${count} application, ${system} system`;
        }
        row.append(
          node('td', 'service-label', labelForService(server.service)),
          (() => {
            const cell = node('td');
            cell.append(statusBadge(server.state));
            return cell;
          })(),
          node(
            'td',
            'cell-mono',
            server.version && server.version !== 'unknown' ? server.version : '—'
          ),
          (() => {
            const cell = node('td', 'cell-mono');
            if (server.port) {
              const target = `127.0.0.1:${server.port}`;
              cell.append(
                connectionLine(
                  target,
                  `Copy ${labelForService(server.service)} connection ${target}`
                )
              );
            } else {
              cell.textContent = '—';
            }
            return cell;
          })(),
          countCell
        );
        return row;
      })
    );

    const rows = [];
    mysql.forEach((server) => {
      if (!Array.isArray(server.databases)) {
        return;
      }
      server.databases.forEach((database) => {
        rows.push({ database, server });
      });
    });
    rows.sort(
      (a, b) =>
        Number(a.database.system) - Number(b.database.system) ||
        a.database.name.localeCompare(b.database.name) ||
        a.server.service.localeCompare(b.server.service)
    );

    if (!rows.length) {
      const row = node('tr');
      const cell = node('td', 'empty');
      cell.colSpan = 4;
      if (mysql.every((server) => !Array.isArray(server.databases))) {
        cell.textContent = 'Database inventory is unavailable while the servers are down.';
      } else {
        cell.append(document.createTextNode('No databases found. Create one with '));
        cell.append(
          inlineCommand(
            './bin/mastery db create mysql80 shop',
            'Copy database create command'
          )
        );
        cell.append(document.createTextNode('.'));
      }
      row.append(cell);
      inventoryBody.replaceChildren(row);
      return;
    }

    const query = normalizeQuery(searchState.databases);
    const visibleRows = query
      ? rows.filter(({ database, server }) =>
          matchesQuery(
            [
              database.name,
              labelForService(server.service),
              server.service,
              formatBytes(database.size_bytes),
              database.system ? 'system' : 'application',
            ].join(' '),
            query
          )
        )
      : rows;

    if (!visibleRows.length) {
      const row = node('tr');
      const cell = node('td', 'empty');
      cell.colSpan = 4;
      cell.textContent = `No databases match "${searchState.databases.trim()}".`;
      row.append(cell);
      inventoryBody.replaceChildren(row);
      return;
    }

    inventoryBody.replaceChildren(
      ...visibleRows.map(({ database, server }) => {
        const row = node('tr');
        row.append(
          node('td', 'cell-mono', database.name),
          node('td', '', labelForService(server.service)),
          node('td', 'cell-mono', formatBytes(database.size_bytes)),
          (() => {
            const cell = node('td');
            cell.append(node('span', 'chip', database.system ? 'System' : 'Application'));
            return cell;
          })()
        );
        return row;
      })
    );
  }

  function renderSites(data) {
    const body = document.querySelector('[data-sites]');
    const vhosts = Array.isArray(data.vhosts) ? data.vhosts : null;

    if (vhosts === null) {
      body.replaceChildren(emptyRow(5, 'Generated vhosts are not mounted.'));
      return;
    }

    if (!vhosts.length) {
      const row = node('tr');
      const cell = node('td', 'empty');
      cell.colSpan = 5;
      cell.append(document.createTextNode('No sites yet. Add one with '));
      cell.append(
        inlineCommand(
          './masterystack site add <domain> <type> [php] [folder]',
          'Copy site add command'
        )
      );
      cell.append(document.createTextNode('.'));
      row.append(cell);
      body.replaceChildren(row);
      return;
    }

    const query = normalizeQuery(searchState.sites);
    const visibleVhosts = query
      ? vhosts.filter((vhost) =>
          matchesQuery(
            [
              vhost.domain,
              ...(Array.isArray(vhost.domains) ? vhost.domains : []),
              vhost.root,
              vhost.php,
              vhost.file,
            ].join(' '),
            query
          )
        )
      : vhosts;

    if (!visibleVhosts.length) {
      const row = node('tr');
      const cell = node('td', 'empty');
      cell.colSpan = 5;
      cell.textContent = `No sites match "${searchState.sites.trim()}".`;
      row.append(cell);
      body.replaceChildren(row);
      return;
    }

    const nginxPort =
      (data.ports || []).find((port) => port.service === 'nginx' && port.container_port === 80)?.port ||
      80;

    body.replaceChildren(
      ...visibleVhosts.map((vhost) => {
        const row = node('tr');
        const domainCell = node('td');
        const domain = node('a', 'site-domain', vhost.domain);
        domain.href = siteUrl(vhost.domain, nginxPort);
        domain.target = '_blank';
        domain.rel = 'noopener';
        domain.setAttribute('aria-label', `Open ${vhost.domain}`);
        const meta = node('span', 'service-meta');
        const aliases = Array.isArray(vhost.domains) ? vhost.domains.slice(1) : [];
        meta.textContent = aliases.length ? `also ${aliases.join(', ')}` : vhost.file || '';
        domainCell.append(domain, meta);

        const url = siteUrl(vhost.domain, nginxPort);
        const action = actionLink(url, 'Open', `Open ${vhost.domain}`);

        row.append(
          domainCell,
          node('td', 'cell-mono cell-muted', vhost.root || '—'),
          node('td', 'cell-mono', vhost.php || '—'),
          (() => {
            const cell = node('td');
            cell.append(renderSiteHealth(vhost.health));
            return cell;
          })(),
          (() => {
            const cell = node('td');
            cell.append(action);
            return cell;
          })()
        );
        return row;
      })
    );
  }

  function renderToolList(target, names, data) {
    const entries = names
      .map((name) => ({
        name,
        service: serviceFor(data, name),
        href: serviceLink(data, name),
      }))
      .filter((entry) => entry.service || entry.href);

    if (!entries.length) {
      target.replaceChildren(node('li', 'empty', 'No tools reported.'));
      return;
    }

    target.replaceChildren(
      ...entries.map((entry) => {
        const state = entry.service?.state || 'unknown';
        const item = node('li', 'tool');
        const main = node('div', 'tool-main');
        const label = labelForService(entry.name);

        if (entry.href && state === 'up') {
          const link = actionLink(entry.href, label, `Open ${label}`);
          link.className = 'tool-name';
          main.append(link);
        } else {
          main.append(node('span', 'tool-name', label));
        }

        if (entry.href) {
          main.append(node('span', 'tool-url', entry.href));
        }
        if (toolNotes[entry.name]) {
          main.append(node('span', 'tool-note', toolNotes[entry.name]));
        }
        if (entry.name === 'mailpit' || entry.name === 'mailhog') {
          const smtp = (data.ports || []).find(
            (port) => port.service === entry.name && port.container_port === 1025
          )?.port;
          if (smtp) {
            main.append(node('span', 'tool-note', `SMTP port ${smtp}`));
          }
        }

        item.append(main, statusBadge(state));
        return item;
      })
    );
  }

  function renderTools(data) {
    renderToolList(document.querySelector('[data-mail]'), ['mailpit', 'mailhog'], data);
    renderToolList(
      document.querySelector('[data-tools]'),
      [
        'phpmyadmin',
        'portainer',
        'opensearch',
        'opensearch-dashboards',
        'elasticsearch',
        'kibana',
        'rabbitmq',
        'node',
      ],
      data
    );
  }

  function render(data) {
    currentData = data;
    renderSummary(data);
    renderHealth(data);
    renderRuntime(data);
    renderAttention(data);
    renderServices(data);
    renderPhp(data);
    renderDatabases(data);
    renderSites(data);
    renderTools(data);
    main.setAttribute('aria-busy', 'false');
  }

  function setUpdated(iso) {
    if (!iso) {
      updated.textContent = 'Status unavailable';
      updated.removeAttribute('datetime');
      return;
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
      updated.textContent = 'Updated recently';
      updated.removeAttribute('datetime');
      return;
    }
    updated.dateTime = date.toISOString();
    updated.textContent = `Updated ${date.toLocaleTimeString([], {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    })}`;
  }

  function showNotice(message) {
    if (!message) {
      notice.hidden = true;
      notice.textContent = '';
      notice.removeAttribute('role');
      return;
    }
    notice.hidden = false;
    notice.setAttribute('role', 'alert');
    notice.textContent = message;
  }

  function setBusy(busy) {
    main.setAttribute('aria-busy', busy ? 'true' : 'false');
    refresh.disabled = busy;
    refresh.textContent = busy ? 'Refreshing…' : 'Refresh';
  }

  async function load({ manual = true } = {}) {
    if (loading) {
      return;
    }
    loading = true;
    if (manual) {
      setBusy(true);
    } else {
      main.setAttribute('aria-busy', 'true');
    }

    try {
      const response = await fetch('dashboard.php', {
        cache: 'no-store',
        headers: { Accept: 'application/json' },
      });
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      const data = await response.json();
      render(data);
      setUpdated(data.generated_at);
      showNotice(null);
    } catch (error) {
      showNotice('Status unavailable. Check that the dashboard service is running, then refresh.');
      if (!currentData) {
        setUpdated(null);
        main.setAttribute('aria-busy', 'false');
      }
    } finally {
      loading = false;
      if (manual) {
        setBusy(false);
      } else {
        main.setAttribute('aria-busy', 'false');
      }
    }
  }

  function applyTheme(theme) {
    const next = theme === 'light' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    themeToggle.textContent = next === 'dark' ? 'Light mode' : 'Dark mode';
    themeToggle.setAttribute(
      'aria-label',
      next === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'
    );
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
      meta.content = getComputedStyle(document.documentElement).getPropertyValue('--bg').trim();
    }
  }

  function initTheme() {
    applyTheme(document.documentElement.dataset.theme);
    themeToggle.addEventListener('click', () => {
      const next = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
      applyTheme(next);
      try {
        localStorage.setItem(THEME_KEY, next);
      } catch (error) {
        // ponytail: storage is optional; the theme still applies for this page view.
      }
    });
    try {
      if (!localStorage.getItem(THEME_KEY) && window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', (event) => {
          applyTheme(event.matches ? 'light' : 'dark');
        });
      }
    } catch (error) {
      // ponytail: storage is optional; keep the initial system preference.
    }
  }

  function setActiveSection(id) {
    navLinks.forEach((link) => {
      const active = link.hash === `#${id}`;
      link.classList.toggle('is-active', active);
      if (active) {
        link.setAttribute('aria-current', 'location');
      } else {
        link.removeAttribute('aria-current');
      }
    });
    if (topbarSection) {
      topbarSection.textContent = sectionLabels[id] || 'Overview';
    }
  }

  function updateActiveSection() {
    const marker = window.scrollY + 140;
    let current = sections[0]?.id || 'overview';
    sections.forEach((section) => {
      const top = section.getBoundingClientRect().top + window.scrollY;
      if (top <= marker) {
        current = section.id;
      }
    });
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
      current = sections[sections.length - 1]?.id || current;
    }
    setActiveSection(current);
  }

  function onScroll() {
    if (scrollTicking) {
      return;
    }
    scrollTicking = true;
    requestAnimationFrame(() => {
      updateActiveSection();
      scrollTicking = false;
    });
  }

  function initCopy() {
    document.addEventListener('click', async (event) => {
      const target = event.target instanceof Element ? event.target.closest('[data-copy]') : null;
      if (!target) {
        return;
      }
      event.preventDefault();
      try {
        await copyText(target.dataset.copy || '');
        markCopied(target);
      } catch (error) {
        if (copyStatus) {
          copyStatus.textContent = 'Copy failed.';
        }
      }
    });
  }

  function initSearch() {
    document.querySelectorAll('[data-search]').forEach((input) => {
      input.addEventListener('input', () => {
        const key = input.dataset.search;
        if (!(key in searchState)) {
          return;
        }
        searchState[key] = input.value;
        if (!currentData) {
          return;
        }
        if (key === 'sites') {
          renderSites(currentData);
        } else if (key === 'databases') {
          renderDatabases(currentData);
        }
      });
    });
  }

  function init() {
    initTheme();
    initCopy();
    initSearch();
    refresh.addEventListener('click', () => load());
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    navLinks.forEach((link) => {
      link.addEventListener('click', () => setActiveSection(link.hash.slice(1)));
    });
    window.setInterval(() => {
      if (document.visibilityState === 'visible') {
        load({ manual: false });
      }
    }, REFRESH_MS);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        load({ manual: false });
      }
    });
    updateActiveSection();
    load();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
