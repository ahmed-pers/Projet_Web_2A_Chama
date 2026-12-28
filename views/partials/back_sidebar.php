<aside class="sc-sidebar sc-sidebar-dark sc-sidebar-fixed" id="appSidebar">
    <div class="sc-sidebar-section">
        <span class="sc-sidebar-title">Navigation Back Office</span>
        <ul class="sc-menu">
            <li>
                <a href="index.php?r=back/dashboard" class="sc-menu-item <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=back/matchs" class="sc-menu-item <?= ($activeMenu ?? '') === 'matchs' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5l4.2 3-1.6 5H9.4l-1.6-5z"/></svg>
                    <span>Gestion des matchs</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=back/stades" class="sc-menu-item <?= ($activeMenu ?? '') === 'stades' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6-5.35-6-10a6 6 0 0 1 12 0c0 4.65-6 10-6 10z"/><circle cx="12" cy="11" r="2"/></svg>
                    <span>Gestion des stades</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=back/participations" class="sc-menu-item <?= ($activeMenu ?? '') === 'participations' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Gestion des participations</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=back/teams" class="sc-menu-item <?= ($activeMenu ?? '') === 'teams' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                    <span>Utilisateurs</span>
                </a>
            </li>
        </ul>
    </div>
    <div class="sc-sidebar-section">
        <span class="sc-sidebar-title">Accès rapide</span>
        <ul class="sc-menu">
            <li>
                <a href="index.php?r=front/dashboard" class="sc-menu-item">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <span>Voir le Front Office</span>
                </a>
            </li>
            <li>
                <form action="index.php?r=back/logout" method="post" class="sc-inline-form">
                    <?= Csrf::inputField() ?>
                    <button type="submit" class="sc-menu-item sc-menu-btn">
                        <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Déconnexion</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</aside>
