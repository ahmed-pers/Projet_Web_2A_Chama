<header class="fo-header">
    <div class="fo-header-inner">
        <a href="index.php?r=front/dashboard" class="fo-brand">
            <?php if (file_exists(__DIR__ . '/../../public/img/logo-smart-sport.png')): ?>
                <img src="public/img/logo-smart-sport.png" alt="Smart Sport" class="fo-logo-img">
            <?php else: ?>
                <span class="fo-logo-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7.5l4.2 3-1.6 5H9.4l-1.6-5z"/>
                    </svg>
                </span>
            <?php endif; ?>
            <span class="fo-brand-copy">
                <strong>Smart <span>Sport</span></strong>
                <small>Sport Random Players</small>
            </span>
        </a>

        <button type="button" class="fo-burger" id="foNavToggle" aria-expanded="false" aria-label="Menu de navigation">
            <span></span><span></span><span></span>
        </button>

        <nav class="fo-nav" id="foNavMenu" aria-label="Navigation Front Office">
            <a href="index.php?r=front/dashboard" class="fo-nav-link <?= ($activeMenu ?? '') === 'dashboard' ? 'is-active' : '' ?>">Accueil</a>
            <a href="index.php?r=front/matchs" class="fo-nav-link <?= ($activeMenu ?? '') === 'matchs' ? 'is-active' : '' ?>">Matchs</a>
            <a href="index.php?r=front/stades" class="fo-nav-link <?= ($activeMenu ?? '') === 'stades' ? 'is-active' : '' ?>">Stades</a>
            <a href="index.php?r=front/participations/status" class="fo-nav-link <?= ($activeMenu ?? '') === 'statut' ? 'is-active' : '' ?>">Participations</a>
        </nav>

        <div class="fo-actions">
            <a href="index.php?r=front/participations/create" class="btn btn-primary btn-sm">Inscription</a>
        </div>
    </div>
</header>
