(function () {
    'use strict';
    const logoutLink = document.querySelector('a[href$="/logout"]');
    if (!logoutLink) return;
    const config = window.APP_CONFIG || { appUrl: window.location.origin, appName: 'Sistema Marmita' };
    const base = config.appUrl.replace(/\/$/, '');
    const theme = localStorage.getItem('marmita-theme') || 'dark';
    document.body.classList.add('has-sidebar', 'theme-' + theme);
    const links = [
        ['Dashboard', '/admin', '⌂'], ['Pedidos', '/pedidos', '▤'], ['Novo pedido', '/pedidos/novo', '+'],
        ['Financeiro', '/financeiro', '$'], ['Produção', '/producao', '▦'],
        ['Clientes', '/clientes', '◉'], ['Produtos', '/produtos', '◇']
    ];
    const sidebar = document.createElement('aside');
    sidebar.className = 'app-sidebar';
    sidebar.innerHTML = '<div class="sidebar-brand"><span class="sidebar-logo">SM</span><div><strong>' + escapeHtml(config.appName) + '</strong><small>Gestão inteligente</small></div></div>' +
        '<div class="sidebar-label">Menu principal</div><nav class="sidebar-nav">' + links.map(function (link) { return '<a href="' + base + link[1] + '"><span class="nav-icon">' + link[2] + '</span>' + link[0] + '</a>'; }).join('') + '</nav>' +
        '<div class="sidebar-bottom"><button type="button" class="theme-toggle" id="theme-toggle"><span class="theme-icon">◐</span><span>Tema <strong>' + (theme === 'dark' ? 'Dark' : 'Clean') + '</strong></span><span class="theme-switch"></span></button><div class="sidebar-user"><span class="user-avatar">' + (document.body.innerText.match(/Olá,\s+([^!]+)/i)?.[1]?.charAt(0) || 'A') + '</span><div><strong>Administrador</strong><small>Conta administrativa</small></div></div><a class="sidebar-logout" href="' + logoutLink.href + '">↪ <span>Sair do sistema</span></a></div>';
    document.body.prepend(sidebar);
    const toggle = document.createElement('button'); toggle.className = 'sidebar-mobile-toggle'; toggle.type = 'button'; toggle.innerHTML = '☰'; toggle.setAttribute('aria-label', 'Abrir menu'); document.body.prepend(toggle);
    const current = window.location.pathname.replace(/\/$/, '');
    sidebar.querySelectorAll('.sidebar-nav a').forEach(function (link) { if (new URL(link.href).pathname.replace(/\/$/, '') === current) link.classList.add('active'); });
    document.getElementById('theme-toggle').addEventListener('click', function () { const next = document.body.classList.contains('theme-dark') ? 'clean' : 'dark'; document.body.classList.remove('theme-dark', 'theme-clean'); document.body.classList.add('theme-' + next); localStorage.setItem('marmita-theme', next); this.querySelector('strong').textContent = next === 'dark' ? 'Dark' : 'Clean'; });
    toggle.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
    function escapeHtml(value) { return String(value).replace(/[&<>"']/g, function (char) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]; }); }
}());
