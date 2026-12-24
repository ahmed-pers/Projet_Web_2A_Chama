/* MyBledi Smart Sport — match preview, client validation, delete confirmation */
document.addEventListener('DOMContentLoaded', () => {
    // Match selection preview on the registration form
    const matchSelect = document.getElementById('id_match');
    const sportDisplay = document.getElementById('sport_display');
    const previewBanner = document.getElementById('matchPreviewBanner');
    const stadiumFallbackWrap = document.getElementById('stadiumFallbackWrap');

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
        if (stadiumFallbackWrap) stadiumFallbackWrap.hidden = stadiumId !== '0' && stadiumId !== '';
        if (sportDisplay) sportDisplay.value = sport;
        if (previewBanner) {
            previewBanner.textContent = `Selected match: ${sport} — Stadium: ${stadium} — Places left: ${places}.`;
            previewBanner.hidden = false;
        }
    };

    if (matchSelect) {
        matchSelect.addEventListener('change', updateMatchPreview);
        updateMatchPreview();
    }

    // Inline field validation messages
    const showFieldError = (field, message) => {
        clearFieldError(field);
        if (!field || !field.parentElement) return;
        const span = document.createElement('span');
        span.className = 'sport-error js-validation-error';
        span.textContent = message;
        field.parentElement.appendChild(span);
        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
    };

    const clearFieldError = (field) => {
        if (!field || !field.parentElement) return;
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
        field.parentElement.querySelectorAll('.js-validation-error').forEach((el) => el.remove());
    };

    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const kind = form.dataset.validate;
            let valid = true;
            const fields = [];

            if (kind === 'participation') {
                const requiredIds = ['id_match', 'nom', 'prenom', 'email', 'telephone'];
                requiredIds.forEach((id) => fields.push(form.querySelector('#' + id)));
                fields.forEach(clearFieldError);
                const match = form.querySelector('#id_match');
                const nom = form.querySelector('#nom');
                const prenom = form.querySelector('#prenom');
                const email = form.querySelector('#email');
                const tel = form.querySelector('#telephone');
                if (match && !match.value) { showFieldError(match, 'Please select a match.'); valid = false; }
                if (nom && !nom.value.trim()) { showFieldError(nom, 'Last name is required.'); valid = false; }
                if (prenom && !prenom.value.trim()) { showFieldError(prenom, 'First name is required.'); valid = false; }
                if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                    showFieldError(email, 'Please enter a valid email address.'); valid = false;
                }
                if (tel && !/^[0-9+\-\s().]{6,30}$/.test(tel.value.trim())) {
                    showFieldError(tel, 'Invalid phone number.'); valid = false;
                }
            } else if (kind === 'match') {
                const sport = form.querySelector('#sport');
                const stadium = form.querySelector('#id_stadium');
                const date = form.querySelector('#date_match');
                const players = form.querySelector('#nombre_joueurs');
                const start = form.querySelector('#heure_debut');
                const end = form.querySelector('#heure_fin');
                [sport, stadium, date, players, start, end].forEach(clearFieldError);
                if (sport && !sport.value) { showFieldError(sport, 'Please choose a sport.'); valid = false; }
                if (stadium && !stadium.value) { showFieldError(stadium, 'Please choose a stadium.'); valid = false; }
                if (date && !date.value) { showFieldError(date, 'Match date is required.'); valid = false; }
                if (players) {
                    const nb = parseInt(players.value, 10);
                    const cap = stadium?.selectedOptions[0] ? parseInt(stadium.selectedOptions[0].dataset.capacite || '0', 10) : 0;
                    if (isNaN(nb) || nb < 2) { showFieldError(players, 'At least 2 players are required.'); valid = false; }
                    else if (cap > 0 && nb > cap) {
                        showFieldError(players, `Players (${nb}) exceed stadium capacity (${cap}).`); valid = false;
                    }
                }
                if (start && end && end.value && start.value && end.value <= start.value) {
                    showFieldError(end, 'End time must be after start time.'); valid = false;
                }
            } else if (kind === 'stadium') {
                const nom = form.querySelector('#nom_stadium');
                const gov = form.querySelector('#gouvernorat');
                const ville = form.querySelector('#ville');
                const adresse = form.querySelector('#adresse');
                const capacite = form.querySelector('#capacite');
                const latitude = form.querySelector('#latitude');
                const longitude = form.querySelector('#longitude');
                [nom, gov, ville, adresse, capacite, latitude, longitude].filter(Boolean).forEach(clearFieldError);
                if (nom && !nom.value.trim()) { showFieldError(nom, 'Stadium name is required.'); valid = false; }
                if (gov && !gov.value) { showFieldError(gov, 'Please choose a governorate.'); valid = false; }
                if (ville && !ville.value.trim()) { showFieldError(ville, 'City is required.'); valid = false; }
                if (adresse && !adresse.value.trim()) { showFieldError(adresse, 'Address is required.'); valid = false; }
                if (capacite) {
                    const cap = parseInt(capacite.value, 10);
                    if (isNaN(cap) || cap < 2 || cap > 500) {
                        showFieldError(capacite, 'Capacity must be between 2 and 500.'); valid = false;
                    }
                }
                const latStr = latitude ? latitude.value.trim().replace(',', '.') : '';
                const lngStr = longitude ? longitude.value.trim().replace(',', '.') : '';
                if ((latStr !== '' && lngStr === '') || (latStr === '' && lngStr !== '')) {
                    if (latitude) showFieldError(latitude, 'Provide both GPS coordinates or leave both empty.');
                    valid = false;
                } else if (latStr !== '' && lngStr !== '') {
                    const latVal = parseFloat(latStr);
                    const lngVal = parseFloat(lngStr);
                    if (isNaN(latVal) || latVal < 30 || latVal > 38) {
                        if (latitude) showFieldError(latitude, 'Latitude must be between 30 and 38.');
                        valid = false;
                    }
                    if (isNaN(lngVal) || lngVal < 7 || lngVal > 12) {
                        if (longitude) showFieldError(longitude, 'Longitude must be between 7 and 12.');
                        valid = false;
                    }
                }
            }

            if (!valid) e.preventDefault();
        });
    });

    // Modal confirmation before deletion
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
                modalMsg.textContent = form.dataset.confirm || 'Confirm deletion?';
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
