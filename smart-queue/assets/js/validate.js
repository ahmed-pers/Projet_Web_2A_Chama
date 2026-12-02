/**
 * Validation des formulaires côté navigateur.
 * Les formulaires portent l'attribut "data-validate" et chaque champ
 * utilise "data-rule" (ex: required|min:3|max:100|phone|int:1:120|prefix).
 * La validation PHP reste obligatoire (double contrôle).
 */
(function () {
    'use strict';

    function errorMessage(field, rule) {
        var parts = rule.split(':');
        var name = parts[0];
        var args = parts.slice(1);

        switch (name) {
            case 'required':
                return 'Ce champ est obligatoire.';
            case 'min':
                return 'Ce champ doit contenir au moins ' + args[0] + ' caractères.';
            case 'max':
                return 'Ce champ ne doit pas dépasser ' + args[0] + ' caractères.';
            case 'phone':
                return 'Le numéro doit contenir 8 chiffres (ex : 25123456).';
            case 'email':
                return 'Entrez une adresse email valide.';
            case 'match':
                return 'Les mots de passe ne correspondent pas.';
            case 'int':
                return 'Ce champ doit être un nombre entre ' + args[0] + ' et ' + args[1] + '.';
            case 'prefix':
                return 'Le préfixe doit contenir 2 à 4 lettres.';
            default:
                return 'Valeur invalide.';
        }
    }

    function isValid(field, rule) {
        var value = (field.value || '').trim();
        var parts = rule.split(':');
        var name = parts[0];
        var args = parts.slice(1);

        switch (name) {
            case 'required':
                return value !== '';
            case 'min':
                return value === '' || value.length >= Number(args[0]);
            case 'max':
                return value === '' || value.length <= Number(args[0]);
            case 'phone':
                return value === '' || /^[0-9]{8}$/.test(value);
            case 'email':
                return value === '' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
            case 'match':
                var other = document.querySelector('[name="' + args[0] + '"]');
                return value === '' || (other !== null && value === other.value.trim());
            case 'int':
                return value === '' ||
                    (/^[0-9]+$/.test(value) &&
                        Number(value) >= Number(args[0]) &&
                        Number(value) <= Number(args[1]));
            case 'prefix':
                return value === '' || /^[A-Za-z]{2,4}$/.test(value);
            default:
                return true;
        }
    }

    function errorBox(field) {
        return document.querySelector('[data-error-for="' + field.name + '"]');
    }

    function showError(field, message) {
        field.classList.add('is-invalid');
        var box = errorBox(field);
        if (box) {
            box.textContent = message;
        }
    }

    function clearError(field) {
        field.classList.remove('is-invalid');
        var box = errorBox(field);
        if (box) {
            box.textContent = '';
        }
    }

    function validateField(field) {
        var rules = (field.getAttribute('data-rule') || '').split('|');

        for (var i = 0; i < rules.length; i++) {
            if (!isValid(field, rules[i])) {
                showError(field, errorMessage(field, rules[i]));
                return false;
            }
        }

        clearError(field);
        return true;
    }

    function initForm(form) {
        var fields = form.querySelectorAll('[data-rule]');

        Array.prototype.forEach.call(fields, function (field) {
            field.addEventListener('input', function () {
                if (validateField(field)) {
                    clearError(field);
                }
            });

            field.addEventListener('blur', function () {
                validateField(field);
            });
        });

        form.addEventListener('submit', function (event) {
            var valid = true;

            Array.prototype.forEach.call(fields, function (field) {
                if (!validateField(field)) {
                    valid = false;
                }
            });

            if (!valid) {
                event.preventDefault();
                var first = form.querySelector('.is-invalid');
                if (first) {
                    first.focus();
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var forms = document.querySelectorAll('form[data-validate]');
        Array.prototype.forEach.call(forms, initForm);
    });
})();
