document.addEventListener('DOMContentLoaded', () => {
    const showFieldError = (field, message) => {
        clearFieldError(field);
        const span = document.createElement('span');
        span.className = 'sc-error js-validation-error';
        span.textContent = message;
        field.parentElement.appendChild(span);
        field.setAttribute('aria-invalid', 'true');
    };

    const clearFieldError = (field) => {
        field.removeAttribute('aria-invalid');
        const old = field.parentElement.querySelector('.js-validation-error');
        if (old) old.remove();
    };

    const participationForm = document.querySelector('form[data-validate="participation"]');
    if (participationForm) {
        participationForm.addEventListener('submit', (e) => {
            let valid = true;
            const matchSelect = participationForm.querySelector('#id_match');
            const nom = participationForm.querySelector('#nom');
            const prenom = participationForm.querySelector('#prenom');
            const email = participationForm.querySelector('#email');
            const tel = participationForm.querySelector('#telephone');

            [matchSelect, nom, prenom, email, tel].forEach(clearFieldError);

            if (!matchSelect.value) {
                showFieldError(matchSelect, 'Veuillez sélectionner un match.');
                valid = false;
            }
            if (!nom.value.trim()) {
                showFieldError(nom, 'Le nom est obligatoire.');
                valid = false;
            }
            if (!prenom.value.trim()) {
                showFieldError(prenom, 'Le prénom est obligatoire.');
                valid = false;
            }
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email.value.trim())) {
                showFieldError(email, 'Veuillez saisir une adresse email valide.');
                valid = false;
            }
            const phoneRegex = /^[0-9+\-\s().]{6,30}$/;
            if (!phoneRegex.test(tel.value.trim())) {
                showFieldError(tel, 'Numéro de téléphone invalide.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }

    const matchForm = document.querySelector('form[data-validate="match"]');
    if (matchForm) {
        matchForm.addEventListener('submit', (e) => {
            let valid = true;
            const sport = matchForm.querySelector('#sport');
            const stadium = matchForm.querySelector('#id_stadium');
            const dateMatch = matchForm.querySelector('#date_match');
            const joueurs = matchForm.querySelector('#nombre_joueurs');
            const debut = matchForm.querySelector('#heure_debut');
            const fin = matchForm.querySelector('#heure_fin');

            [sport, stadium, dateMatch, joueurs, debut, fin].forEach(clearFieldError);

            if (!sport.value.trim()) {
                showFieldError(sport, 'Veuillez choisir un sport.');
                valid = false;
            }
            if (!stadium.value) {
                showFieldError(stadium, 'Veuillez choisir un stade.');
                valid = false;
            }
            if (!dateMatch.value) {
                showFieldError(dateMatch, 'La date du match est obligatoire.');
                valid = false;
            }
            const nb = parseInt(joueurs.value, 10);
            if (isNaN(nb) || nb < 2) {
                showFieldError(joueurs, 'Le nombre de joueurs doit être au moins 2.');
                valid = false;
            } else if (stadium.selectedOptions[0]) {
                const cap = parseInt(stadium.selectedOptions[0].dataset.capacite || '0', 10);
                if (cap > 0 && nb > cap) {
                    showFieldError(joueurs, `Le nombre de joueurs (${nb}) dépasse la capacité du stade (${cap}).`);
                    valid = false;
                }
            }
            if (debut.value && fin.value && fin.value <= debut.value) {
                showFieldError(fin, "L'heure de fin doit être supérieure à l'heure de début.");
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }

    const stadiumForm = document.querySelector('form[data-validate="stadium"]');
    if (stadiumForm) {
        stadiumForm.addEventListener('submit', (e) => {
            let valid = true;
            const nom = stadiumForm.querySelector('#nom_stadium');
            const gouvernorat = stadiumForm.querySelector('#gouvernorat');
            const ville = stadiumForm.querySelector('#ville');
            const adresse = stadiumForm.querySelector('#adresse');
            const capacite = stadiumForm.querySelector('#capacite');
            const latitude = stadiumForm.querySelector('#latitude');
            const longitude = stadiumForm.querySelector('#longitude');

            [nom, gouvernorat, ville, adresse, capacite, latitude, longitude].filter(Boolean).forEach(clearFieldError);

            if (!nom.value.trim()) {
                showFieldError(nom, 'Le nom du stade est obligatoire.');
                valid = false;
            }
            if (gouvernorat && !gouvernorat.value.trim()) {
                showFieldError(gouvernorat, 'Veuillez sélectionner un gouvernorat.');
                valid = false;
            }
            if (ville && !ville.value.trim()) {
                showFieldError(ville, 'La ville est obligatoire.');
                valid = false;
            }
            if (!adresse.value.trim()) {
                showFieldError(adresse, "L'adresse est obligatoire.");
                valid = false;
            }
            const cap = parseInt(capacite.value, 10);
            if (isNaN(cap) || cap < 2) {
                showFieldError(capacite, 'La capacité doit être supérieure ou égale à 2.');
                valid = false;
            }

            const latStr = latitude ? latitude.value.trim().replace(',', '.') : '';
            const lngStr = longitude ? longitude.value.trim().replace(',', '.') : '';
            if ((latStr !== '' && lngStr === '') || (latStr === '' && lngStr !== '')) {
                showFieldError(latitude, 'Renseignez les deux coordonnées GPS (latitude et longitude) ou laissez les deux vides.');
                valid = false;
            } else if (latStr !== '' && lngStr !== '') {
                const latVal = parseFloat(latStr);
                const lngVal = parseFloat(lngStr);
                if (Number.isNaN(latVal) || latVal < 30 || latVal > 38) {
                    showFieldError(latitude, 'Latitude invalide pour la Tunisie (entre 30 et 38).');
                    valid = false;
                }
                if (Number.isNaN(lngVal) || lngVal < 7 || lngVal > 12) {
                    showFieldError(longitude, 'Longitude invalide pour la Tunisie (entre 7 et 12).');
                    valid = false;
                }
            }

            if (!valid) e.preventDefault();
        });
    }
});
