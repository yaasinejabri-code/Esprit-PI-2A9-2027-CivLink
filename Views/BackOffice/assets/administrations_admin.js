
(function () {
    "use strict";

    // 1. CONFIRMATION DE SUPPRESSION
    document.querySelectorAll(".civ-adm form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // 2. CONTROLES DE SAISIE JAVASCRIPT

    function champ(form, nom) {
        return form.elements.namedItem(nom);
    }

    function valeur(form, nom) {
        var element = champ(form, nom);
        return element ? element.value.trim() : "";
    }

    function effacerErreurs(form) {
        form.querySelectorAll(".js-erreur").forEach(function (element) {
            element.remove();
        });

        form.querySelectorAll('[aria-invalid="true"]').forEach(function (element) {
            element.removeAttribute("aria-invalid");
            element.style.borderColor = "";
        });
    }

    function afficherErreur(element, message) {
        if (!element) return;

        element.setAttribute("aria-invalid", "true");
        element.style.borderColor = "#dc3545";

        var label = element.closest("label");
        if (!label) return;

        var erreur = document.createElement("small");
        erreur.className = "js-erreur";
        erreur.textContent = message;
        erreur.style.display = "block";
        erreur.style.color = "#dc3545";
        erreur.style.marginTop = "5px";
        erreur.style.fontSize = "12px";

        label.appendChild(erreur);
    }

    function valider(form, action) {
        effacerErreurs(form);

        var premierChampInvalide = null;

        function verifier(nom, condition, message) {
            if (condition) return;

            var element = champ(form, nom);
            afficherErreur(element, message);

            if (!premierChampInvalide) {
                premierChampInvalide = element;
            }
        }

        // FORMULAIRE ADMINISTRATION
        if (action === "admin_add" || action === "admin_edit") {
            var nom = valeur(form, "nom");
            var type = valeur(form, "typeAdministration");
            var adresse = valeur(form, "adresse");
            var horaires = valeur(form, "horaires");
            var telephone = valeur(form, "telephone");
            var lat = valeur(form, "latitude");
            var lng = valeur(form, "longitude");

            verifier("nom",
                nom.length > 0 && nom.length <= 160,
                "Le nom est obligatoire (160 caractères maximum)."
            );

            verifier("typeAdministration",
                type !== "",
                "Sélectionnez un type d'administration."
            );

            verifier("adresse",
                adresse.length > 0 && adresse.length <= 220,
                "L'adresse est obligatoire (220 caractères maximum)."
            );

            verifier("horaires",
                horaires.length <= 120,
                "Maximum 120 caractères."
            );

            verifier("telephone",
                telephone.length <= 40,
                "Maximum 40 caractères."
            );

            verifier("latitude",
                lat !== "" &&
                Number.isFinite(Number(lat)) &&
                Number(lat) >= -90 &&
                Number(lat) <= 90,
                "La latitude doit être entre -90 et 90."
            );

            verifier("longitude",
                lng !== "" &&
                Number.isFinite(Number(lng)) &&
                Number(lng) >= -180 &&
                Number(lng) <= 180,
                "La longitude doit être entre -180 et 180."
            );
        }

        // FORMULAIRE SERVICE
        if (action === "service_add" || action === "service_edit") {
            var administration = valeur(form, "idAdministration");
            var service = valeur(form, "nomService");
            var description = valeur(form, "description");

            verifier("idAdministration",
                /^\d+$/.test(administration) && Number(administration) > 0,
                "Veuillez choisir une administration."
            );

            verifier("nomService",
                service.length > 0 && service.length <= 120,
                "Le nom du service est obligatoire (120 caractères maximum)."
            );

            verifier("description",
                description.length <= 2000,
                "Description : maximum 2000 caractères."
            );
        }

        // FORMULAIRE FERMETURE EXCEPTIONNELLE
        if (action === "fermeture_add" || action === "fermeture_edit") {
            var idAdmin = valeur(form, "idAdministration");
            var motif = valeur(form, "motif");
            var debut = valeur(form, "dateDebut");
            var fin = valeur(form, "dateFin");

            function dateValide(date) {
                if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) return false;

                var d = new Date(date + "T00:00:00Z");

                return !Number.isNaN(d.getTime()) &&
                    d.toISOString().slice(0, 10) === date;
            }

            verifier("idAdministration",
                /^\d+$/.test(idAdmin) && Number(idAdmin) > 0,
                "Veuillez choisir une administration."
            );

            verifier("motif",
                motif.length > 0 && motif.length <= 255,
                "Le motif est obligatoire (255 caractères maximum)."
            );

            verifier("dateDebut",
                dateValide(debut),
                "Date de début invalide."
            );

            verifier("dateFin",
                dateValide(fin),
                "Date de fin invalide."
            );

            if (dateValide(debut) && dateValide(fin)) {
                verifier("dateFin",
                    fin >= debut,
                    "La date de fin doit être après ou égale à la date de début."
                );
            }
        }

        if (premierChampInvalide) {
            premierChampInvalide.focus();
            return false;
        }

        return true;
    }

    // Appliquer la validation aux formulaires CRUD
    document.querySelectorAll(".civ-adm form").forEach(function (form) {
        var action = champ(form, "action");
        if (!action) return;

        var actionsValidees = [
            "admin_add", "admin_edit",
            "service_add", "service_edit",
            "fermeture_add", "fermeture_edit"
        ];

        if (!actionsValidees.includes(action.value)) return;

        // Utiliser les messages JS au lieu des popups HTML5.
        // Les controles PHP restent actifs coté serveur.
        form.noValidate = true;

        form.addEventListener("submit", function (event) {
            if (!valider(form, action.value)) {
                event.preventDefault();
            }
        });
    });

    // 3. AUTOCOMPLETION D'ADRESSE (CONSERVEE)
    var inp = document.getElementById("admAdresse");
    var box = document.getElementById("admSuggestions");
    var lat = document.getElementById("admLat");
    var lng = document.getElementById("admLng");

    if (!inp || !box || !lat || !lng) return;

    var timer;
    var controller;
    var sequence = 0;

    function close() {
        box.replaceChildren();
    }

    inp.addEventListener("input", function () {
        clearTimeout(timer);

        if (controller) controller.abort();

        sequence++;
        close();

        var q = inp.value.trim();
        var id = sequence;

        if (q.length < 3) return;

        timer = setTimeout(async function () {
            controller = new AbortController();

            try {
                var res = await fetch(
                    "https://photon.komoot.io/api/?q=" +
                    encodeURIComponent(q) +
                    "&countrycode=TN&limit=6&lang=fr",
                    { signal: controller.signal }
                );

                if (!res.ok) throw new Error("fetch");

                var data = await res.json();

                if (id !== sequence) return;

                (data.features || []).forEach(function (f) {
                    var p = f.properties || {};
                    var coords = f.geometry && f.geometry.coordinates;

                    if (!coords) return;

                    if (p.countrycode &&
                        p.countrycode.toUpperCase() !== "TN") return;

                    var label = Array.from(new Set([
                        p.name, p.street, p.city, p.state
                    ].filter(Boolean))).join(", ");

                    if (!label) return;

                    var b = document.createElement("button");
                    b.type = "button";
                    b.textContent = "📍 " + label;

                    b.addEventListener("click", function () {
                        inp.value = label;
                        lat.value = coords[1];
                        lng.value = coords[0];

                        sequence++;
                        close();
                    });

                    box.appendChild(b);
                });
            } catch (e) {
                if (e.name !== "AbortError") close();
            }
        }, 400);
    });

    document.addEventListener("click", function (event) {
        if (!inp.parentElement.parentElement.contains(event.target)) {
            close();
        }
    });
})();
