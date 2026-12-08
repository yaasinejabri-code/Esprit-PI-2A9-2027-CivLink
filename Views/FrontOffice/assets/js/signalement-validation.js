/**
 * signalement-validation.js
 * Validation côté navigateur du formulaire de signalement (création / modification).
 * Mêmes règles que le contrôleur PHP (SignalementFrontController) : le PHP reste la
 * validation de référence, le JS donne un retour immédiat sans aller-retour serveur.
 */
(function () {
    'use strict';

    const form = document.querySelector('form.sig-form');
    if (!form) return;

    // On remplace les bulles natives du navigateur par nos propres messages
    form.noValidate = true;

    const PHOTO_MAX = 2 * 1024 * 1024;                              // 2 Mo
    const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    // Chaque règle renvoie un message d'erreur, ou '' si la valeur est valide
    const rules = {
        titre(v) {
            if (v === '') return 'Le titre est obligatoire.';
            if (v.length < 5) return 'Le titre doit contenir au moins 5 caractères.';
            if (v.length > 120) return 'Le titre ne doit pas dépasser 120 caractères.';
            return '';
        },
        categorie(v) {
            return v === '' ? 'Choisissez une catégorie.' : '';
        },
        description(v) {
            if (v.length < 10 || v.length > 3000) {
                return 'La description doit contenir entre 10 et 3000 caractères (actuellement ' + v.length + ').';
            }
            return '';
        },
        adresse(v) {
            if (v === '') return "L'adresse ou le quartier est obligatoire.";
            if (v.length > 255) return "L'adresse ne doit pas dépasser 255 caractères.";
            return '';
        },
        photo() {
            const input = form.elements['photo'];
            const file = input && input.files ? input.files[0] : null;
            if (!file) return '';                                    // la photo est facultative
            if (!PHOTO_TYPES.includes(file.type)) return 'Utilisez une image JPG, PNG ou WebP.';
            if (file.size > PHOTO_MAX) return 'La photo ne doit pas dépasser 2 Mo.';
            return '';
        }
    };

    const names = ['titre', 'categorie', 'description', 'adresse', 'photo'];

    function showError(field, message) {
        let box = field.parentNode.querySelector('.sig-js-error[data-for="' + field.name + '"]');
        if (!message) {
            if (box) box.remove();
            field.removeAttribute('aria-invalid');
            field.style.borderColor = '';
            return;
        }
        if (!box) {
            box = document.createElement('small');
            box.className = 'sig-js-error';
            box.dataset.for = field.name;
            box.setAttribute('role', 'alert');
            box.style.cssText = 'display:block;margin-top:6px;color:#f87171;font-weight:600;';
            field.insertAdjacentElement('afterend', box);
        }
        box.textContent = message;
        field.setAttribute('aria-invalid', 'true');
        field.style.borderColor = '#f87171';
    }

    /** @returns {boolean} true si le champ est valide */
    function validate(name) {
        const field = form.elements[name];
        if (!field) return true;
        const value = name === 'photo' ? '' : field.value.trim();
        const message = rules[name](value);
        showError(field, message);
        return message === '';
    }

    // Retour immédiat : on revalide quand l'utilisateur quitte ou modifie le champ
    names.forEach(function (name) {
        const field = form.elements[name];
        if (!field) return;
        field.addEventListener('blur', function () { validate(name); });
        field.addEventListener('input', function () {
            if (field.getAttribute('aria-invalid') === 'true') validate(name);
        });
        field.addEventListener('change', function () { validate(name); });
    });

    // À l'envoi : on bloque le formulaire s'il reste des erreurs
    form.addEventListener('submit', function (event) {
        let firstInvalid = null;
        names.forEach(function (name) {
            if (!validate(name) && !firstInvalid) firstInvalid = form.elements[name];
        });
        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
        }
    });
})();