<aside class="sc-sidebar" id="appSidebar">
    <div class="sc-sidebar-section">
        <span class="sc-sidebar-title">Espace Joueur</span>
        <ul class="sc-menu">
            <li>
                <a href="index.php?r=front/dashboard" class="sc-menu-item <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Accueil</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=front/matchs" class="sc-menu-item <?= ($activeMenu ?? '') === 'matchs' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5l4.2 3-1.6 5H9.4l-1.6-5z"/></svg>
                    <span>Matchs</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=front/stades" class="sc-menu-item <?= ($activeMenu ?? '') === 'stades' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6-5.35-6-10a6 6 0 0 1 12 0c0 4.65-6 10-6 10z"/><circle cx="12" cy="11" r="2"/></svg>
                    <span>Stades</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=front/participations/create" class="sc-menu-item <?= ($activeMenu ?? '') === 'inscription' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                    <span>Inscription</span>
                </a>
            </li>
            <li>
                <a href="index.php?r=front/participations/status" class="sc-menu-item <?= ($activeMenu ?? '') === 'statut' ? 'active' : '' ?>">
                    <svg class="sc-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Participations</span>
                </a>
            </li>
        </ul>
    </div>
    <div class="sc-sidebar-card">
        <p class="sc-sidebar-card-title">Smart Random Players</p>
        <p class="sc-sidebar-card-text">Rejoignez une rencontre près de chez vous et suivez votre participation en temps réel.</p>
        <a href="index.php?r=front/participations/create" class="btn btn-secondary btn-block btn-sm">Inscription rapide</a>
    </div>
</aside>
