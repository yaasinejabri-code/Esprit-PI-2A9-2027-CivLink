document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('sigForm');
    if (!form) return;

    form.noValidate = true;

    function clearError(field) {
        field.classList.remove('sig-invalid');
        var old = field.parentNode.querySelector('.sig-field-error');
        if (old) old.remove();
    }

    function showError(field, message) {
        clearError(field);
        field.classList.add('sig-invalid');

        var span = document.createElement('span');
        span.className = 'sig-field-error';
        span.textContent = message;
        field.parentNode.appendChild(span);
    }

    function checkTitre(field) {
        var value = field.value.trim();

        if (value === '') return 'Le titre est obligatoire.';
        if (value.length < 5) return 'Le titre doit contenir au moins 5 caractères.';
        if (value.length > 120) return 'Le titre ne doit pas dépasser 120 caractères.';

        return '';
    }

    function checkCategorie(field) {
        return field.value === '' ? 'Choisissez une catégorie.' : '';
    }

    function checkDescription(field) {
        var value = field.value.trim();

        if (value.length < 10) return 'La description doit contenir au moins 10 caractères.';
        if (value.length > 3000) return 'La description ne doit pas dépasser 3000 caractères.';

        return '';
    }

    function checkAdresse(field) {
        var value = field.value.trim();

        if (value === '') return "L'adresse est obligatoire.";
        if (value.length > 255) return "L'adresse ne doit pas dépasser 255 caractères.";

        return '';
    }

    function checkPhoto(field) {
        if (!field.files || field.files.length === 0) return '';

        var file = field.files[0];
        var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if (allowedTypes.indexOf(file.type) === -1) {
            return 'Utilisez une image JPG, PNG ou WebP.';
        }

        if (file.size > 2 * 1024 * 1024) {
            return 'La photo ne doit pas dépasser 2 Mo.';
        }

        return '';
    }

    var rules = [
        { field: form.elements['titre'], check: checkTitre },
        { field: form.elements['categorie'], check: checkCategorie },
        { field: form.elements['description'], check: checkDescription },
        { field: form.elements['adresse'], check: checkAdresse },
        { field: form.elements['photo'], check: checkPhoto }
    ];

    rules.forEach(function (rule) {
        if (!rule.field) return;

        var eventName =
            rule.field.type === 'file' || rule.field.tagName === 'SELECT'
                ? 'change'
                : 'blur';

        rule.field.addEventListener(eventName, function () {
            var message = rule.check(rule.field);

            if (message) {
                showError(rule.field, message);
            } else {
                clearError(rule.field);
            }
        });
    });

    form.addEventListener('submit', function (event) {
        var firstInvalid = null;

        rules.forEach(function (rule) {
            if (!rule.field) return;

            var message = rule.check(rule.field);

            if (message) {
                showError(rule.field, message);
                if (!firstInvalid) firstInvalid = rule.field;
            } else {
                clearError(rule.field);
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
        }
    });
});