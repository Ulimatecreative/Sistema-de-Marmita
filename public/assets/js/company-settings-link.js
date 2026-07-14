(function () {
    var nav = document.querySelector('.sidebar-nav');
    if (!nav) return;
    if (!nav.querySelector('a[href$="/entregas"]')) {
        var delivery = document.createElement('a');
        delivery.href = (window.APP_CONFIG || {}).appUrl + '/entregas';
        delivery.innerHTML = '<span class="nav-icon">🚚</span>Entregas';
        nav.appendChild(delivery);
    }
    if (nav.querySelector('a[href$="/configuracoes"]')) {
        if (!nav.querySelector('a[href$="/backups"]')) {
            var existingBackup = document.createElement('a');
            existingBackup.href = (window.APP_CONFIG || {}).appUrl + '/backups';
            existingBackup.innerHTML = '<span class="nav-icon">▣</span>Backup';
            nav.appendChild(existingBackup);
        }
        return;
    }
    var link = document.createElement('a');
    link.href = (window.APP_CONFIG || {}).appUrl + '/configuracoes';
    link.innerHTML = '<span class="nav-icon">⚙</span>Configurações';
    nav.appendChild(link);
    var backup = document.createElement('a');
    backup.href = (window.APP_CONFIG || {}).appUrl + '/backups';
    backup.innerHTML = '<span class="nav-icon">▣</span>Backup';
    nav.appendChild(backup);
}());
