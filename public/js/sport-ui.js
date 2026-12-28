document.addEventListener('DOMContentLoaded', () => {
    // Menu horizontal responsive Front Office
    const foToggle = document.getElementById('foNavToggle');
    const foNav = document.getElementById('foNavMenu');
    if (foToggle && foNav) {
        foToggle.addEventListener('click', () => {
            const expanded = foNav.classList.toggle('open');
            foToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    }

    // Menu latéral mobile
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    }

    // Synchronisation dynamique sport & aperçu du match lors de l'inscription
    const matchSelect = document.getElementById('id_match');
    const sportDisplay = document.getElementById('sport_display');
    const previewBanner = document.getElementById('matchPreviewBanner');

    const updateMatchPreview = () => {
        if (!matchSelect) return;
        const opt = matchSelect.selectedOptions[0];
        if (!opt || !opt.value) {
            if (sportDisplay) sportDisplay.value = '';
            if (previewBanner) previewBanner.hidden = true;
            return;
        }
        const sport = opt.dataset.sport || '';
        const stadium = opt.dataset.stadium || '';
        const stadiumId = opt.dataset.stadiumId || '0';
        const places = opt.dataset.places || '0';
        const stadiumWrap = document.getElementById('stadiumFallbackWrap');

        if (stadiumWrap) {
            stadiumWrap.hidden = stadiumId !== '0' && stadiumId !== '';
        }
        if (sportDisplay) sportDisplay.value = sport;
        if (previewBanner) {
            previewBanner.textContent = `Match sélectionné : ${sport} — Stade : ${stadium} — Places disponibles : ${places}.`;
            previewBanner.hidden = false;
        }
    };

    if (matchSelect) {
        matchSelect.addEventListener('change', updateMatchPreview);
        updateMatchPreview();
    }

    // Confirmation modale avant suppression
    const modal = document.getElementById('confirmModal');
    const modalMsg = document.getElementById('confirmModalMessage');
    const modalSubmit = document.getElementById('confirmModalSubmit');
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingForm = form;
            if (modal && modalMsg) {
                modalMsg.textContent = form.dataset.confirm || 'Confirmer cette suppression ?';
                modal.hidden = false;
            } else if (window.confirm(form.dataset.confirm)) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });

    if (modal) {
        modal.querySelectorAll('[data-modal-close]').forEach((btn) => {
            btn.addEventListener('click', () => {
                modal.hidden = true;
                pendingForm = null;
            });
        });
    }

    if (modalSubmit) {
        modalSubmit.addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            }
        });
    }
});
