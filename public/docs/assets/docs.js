/* ============================================================
   MyShortener Documentation — Client-Side JavaScript
   ============================================================ */

(function () {
  'use strict';

  /* ----------------------------------------------------------
     Search Index
     ---------------------------------------------------------- */
  const searchIndex = [
    { title: 'Overview', page: 'Documentation Home', url: 'index.html', keywords: 'home overview introduction welcome start' },
    { title: 'Getting Started', page: 'Getting Started', url: 'getting-started.html', keywords: 'install setup quickstart account register login shorten url dashboard' },
    { title: 'Shortening URLs', page: 'Getting Started', url: 'getting-started.html#shortening-urls', keywords: 'shorten link create custom alias short code' },
    { title: 'Dashboard & Analytics', page: 'Getting Started', url: 'getting-started.html#dashboard', keywords: 'dashboard analytics clicks stats charts geographic device' },
    { title: 'QR Codes', page: 'Getting Started', url: 'getting-started.html#qr-codes', keywords: 'qr code png svg generate download' },
    { title: 'API Keys', page: 'Getting Started', url: 'getting-started.html#api-keys', keywords: 'api key token authentication' },
    { title: 'Features', page: 'Features', url: 'features.html', keywords: 'features all capabilities' },
    { title: 'URL Shortening', page: 'Features', url: 'features.html#url-shortening', keywords: 'shorten link custom alias code length' },
    { title: 'Click Analytics', page: 'Features', url: 'features.html#click-analytics', keywords: 'analytics clicks geographic device browser referrer stats' },
    { title: 'QR Code Generation', page: 'Features', url: 'features.html#qr-codes', keywords: 'qr code png svg color size customization' },
    { title: 'Password Protection', page: 'Features', url: 'features.html#password-protection', keywords: 'password protect link security' },
    { title: 'Link Expiration', page: 'Features', url: 'features.html#link-expiration', keywords: 'expire link cap clicks time limit' },
    { title: 'Admin Panel', page: 'Features', url: 'features.html#admin-panel', keywords: 'admin panel user management dashboard settings' },
    { title: 'REST API', page: 'Features', url: 'features.html#rest-api', keywords: 'api rest jwt bearer token endpoint' },
    { title: 'Self-Hosting Guide', page: 'Self-Hosting', url: 'self-hosting.html', keywords: 'deploy install self host server vps docker' },
    { title: 'Docker Deployment', page: 'Self-Hosting', url: 'self-hosting.html#docker', keywords: 'docker compose container image deployment' },
    { title: 'Docker Swarm', page: 'Self-Hosting', url: 'self-hosting.html#docker-swarm', keywords: 'docker swarm stack deploy cluster secrets' },
    { title: 'VPS with Nginx', page: 'Self-Hosting', url: 'self-hosting.html#vps-nginx', keywords: 'vps nginx server block php-fpm reverse proxy' },
    { title: 'VPS with Apache', page: 'Self-Hosting', url: 'self-hosting.html#vps-apache', keywords: 'vps apache htaccess mod_rewrite' },
    { title: 'Environment Variables', page: 'Self-Hosting', url: 'self-hosting.html#environment-variables', keywords: 'env environment variable config configuration database mail jwt' },
    { title: 'Email Configuration', page: 'Self-Hosting', url: 'self-hosting.html#email', keywords: 'email mail smtp sendgrid postal driver' },
    { title: 'GeoIP Setup', page: 'Self-Hosting', url: 'self-hosting.html#geoip', keywords: 'geoip maxmind geolite2 geography location' },
    { title: 'Changelog', page: 'Changelog', url: 'changelog.html', keywords: 'changelog version release history changes update' },
  ];

  /* ----------------------------------------------------------
     Sidebar Active State
     ---------------------------------------------------------- */
  function setActiveNav() {
    const currentPath = window.location.pathname;
    const currentFile = currentPath.split('/').pop() || 'index.html';

    document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
      link.classList.remove('active');
      const href = link.getAttribute('href');
      if (href === currentFile || (currentFile === '' && href === 'index.html')) {
        link.classList.add('active');
      }
    });
  }

  /* ----------------------------------------------------------
     Anchor Highlighting (scroll-spy)
     ---------------------------------------------------------- */
  function initScrollSpy() {
    const headings = document.querySelectorAll('.docs-content h2[id], .docs-content h3[id]');
    if (!headings.length) return;

    const observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            // Update URL hash without scrolling
            const id = entry.target.id;
            history.replaceState(null, '', '#' + id);

            // Highlight corresponding anchor
            document.querySelectorAll('.docs-content h2, .docs-content h3').forEach(function (h) {
              h.classList.remove('highlighted');
            });
            entry.target.classList.add('highlighted');
          }
        });
      },
      {
        rootMargin: '-80px 0px -70% 0px',
        threshold: 0,
      }
    );

    headings.forEach(function (heading) {
      observer.observe(heading);
    });
  }

  /* ----------------------------------------------------------
     Client-Side Search
     ---------------------------------------------------------- */
  function initSearch() {
    const searchInput = document.getElementById('docs-search');
    const searchWrapper = document.querySelector('.sidebar-search .search-wrapper');
    if (!searchInput || !searchWrapper) return;

    // Create results container
    let resultsContainer = document.createElement('div');
    resultsContainer.className = 'search-results';
    searchWrapper.appendChild(resultsContainer);

    searchInput.addEventListener('input', function () {
      const query = this.value.toLowerCase().trim();

      if (query.length < 2) {
        resultsContainer.classList.remove('active');
        resultsContainer.innerHTML = '';
        return;
      }

      const matches = searchIndex.filter(function (item) {
        return (
          item.title.toLowerCase().includes(query) ||
          item.page.toLowerCase().includes(query) ||
          item.keywords.toLowerCase().includes(query)
        );
      });

      if (matches.length === 0) {
        resultsContainer.innerHTML =
          '<div class="search-result-item"><span class="result-title" style="color:var(--text-muted)">No results found</span></div>';
      } else {
        resultsContainer.innerHTML = matches
          .slice(0, 8)
          .map(function (item) {
            return (
              '<a class="search-result-item" href="' + item.url + '">' +
              '<span class="result-title">' + highlightMatch(item.title, query) + '</span>' +
              '<span class="result-page">' + item.page + '</span>' +
              '</a>'
            );
          })
          .join('');
      }

      resultsContainer.classList.add('active');
    });

    // Close search results when clicking outside
    document.addEventListener('click', function (e) {
      if (!searchWrapper.contains(e.target)) {
        resultsContainer.classList.remove('active');
      }
    });

    // Keyboard shortcut: / to focus search
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
        e.preventDefault();
        searchInput.focus();
      }
      if (e.key === 'Escape') {
        searchInput.blur();
        resultsContainer.classList.remove('active');
      }
    });
  }

  function highlightMatch(text, query) {
    const idx = text.toLowerCase().indexOf(query);
    if (idx === -1) return escapeHtml(text);
    return (
      escapeHtml(text.substring(0, idx)) +
      '<mark style="background:var(--accent-glow);color:var(--accent-light);border-radius:2px;padding:0 2px;">' +
      escapeHtml(text.substring(idx, idx + query.length)) +
      '</mark>' +
      escapeHtml(text.substring(idx + query.length))
    );
  }

  function escapeHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
  }

  /* ----------------------------------------------------------
     Copy Code Buttons
     ---------------------------------------------------------- */
  function initCopyButtons() {
    document.querySelectorAll('.copy-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var pre = this.closest('.code-header')
          ? this.closest('.code-header').nextElementSibling
          : this.closest('pre');

        if (!pre) return;
        var code = pre.querySelector('code') || pre;
        var text = code.textContent;

        navigator.clipboard.writeText(text).then(
          function () {
            btn.textContent = 'Copied!';
            btn.classList.add('copied');
            setTimeout(function () {
              btn.textContent = 'Copy';
              btn.classList.remove('copied');
            }, 2000);
          },
          function () {
            btn.textContent = 'Failed';
            setTimeout(function () {
              btn.textContent = 'Copy';
            }, 2000);
          }
        );
      });
    });
  }

  /* ----------------------------------------------------------
     Mobile Sidebar Toggle
     ---------------------------------------------------------- */
  function initMobileMenu() {
    var menuBtn = document.querySelector('.mobile-menu-btn');
    var sidebar = document.querySelector('.docs-sidebar');
    var overlay = document.querySelector('.sidebar-overlay');

    if (!menuBtn || !sidebar) return;

    menuBtn.addEventListener('click', function () {
      sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('active');
    });

    if (overlay) {
      overlay.addEventListener('click', function () {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
      });
    }
  }

  /* ----------------------------------------------------------
     Smooth Anchor Scrolling
     ---------------------------------------------------------- */
  function initSmoothAnchors() {
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
      anchor.addEventListener('click', function (e) {
        var target = document.querySelector(this.getAttribute('href'));
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
          history.pushState(null, '', this.getAttribute('href'));
        }
      });
    });
  }

  /* ----------------------------------------------------------
     Auto-generate Anchor Links for Headings
     ---------------------------------------------------------- */
  function initAnchorLinks() {
    document.querySelectorAll('.docs-content h2[id], .docs-content h3[id]').forEach(function (heading) {
      if (heading.querySelector('.anchor')) return; // already has one
      var anchor = document.createElement('a');
      anchor.className = 'anchor';
      anchor.href = '#' + heading.id;
      anchor.textContent = '#';
      anchor.setAttribute('aria-hidden', 'true');
      heading.appendChild(anchor);
    });
  }

  /* ----------------------------------------------------------
     Init
     ---------------------------------------------------------- */
  document.addEventListener('DOMContentLoaded', function () {
    setActiveNav();
    initScrollSpy();
    initSearch();
    initCopyButtons();
    initMobileMenu();
    initSmoothAnchors();
    initAnchorLinks();
  });
})();
