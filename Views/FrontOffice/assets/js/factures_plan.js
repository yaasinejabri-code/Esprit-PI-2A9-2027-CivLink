/* Paiement échelonné (citoyen). Les paiements sont SIMULÉS : aucun débit réel. */
(function () {
    'use strict';
    const page = document.querySelector('.factures-page');
    if (!page || page.dataset.authenticated !== '1') return;
    const csrf = page.dataset.csrf || '';
    const api = 'factures_plan_api.php';
    const safe = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = v => Number(v).toLocaleString('fr-TN', {minimumFractionDigits: 3, maximumFractionDigits: 3}) + ' DT';
    const day = s => s ? new Date(String(s).slice(0, 10) + 'T12:00:00').toLocaleDateString('fr-FR', {day: '2-digit', month: 'short', year: 'numeric'}) : '—';
    const statusLabel = {payee: 'Payée', a_payer: 'À payer', en_retard: 'En retard'};
    const docUrl = q => 'factures_document.php?' + q;
    const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'k' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12));

    let invoiceId = null, plan = null, eligibility = null, selectedN = null, payKey = null, payTarget = null, notice = null;

    const modal = document.createElement('div');
    modal.className = 'pl-modal';
    modal.hidden = true;
    modal.innerHTML = '<div class="pl-scrim" data-close></div><div class="pl-card" role="dialog" aria-modal="true" aria-labelledby="plTitle"><button type="button" class="pl-close" data-close aria-label="Fermer"><i class="fas fa-times"></i></button><div id="plBody"></div></div>';
    document.body.appendChild(modal);
    const body = modal.querySelector('#plBody');

    async function call(url, opts) {
        const res = await fetch(url, Object.assign({credentials: 'same-origin', cache: 'no-store'}, opts));
        let data = {};
        try { data = await res.json(); } catch (_) {}
        if (!res.ok) throw new Error(data.error || 'Une erreur est survenue.');
        return data;
    }
    const post = payload => call(api, {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(Object.assign({csrf}, payload))});

    function close() { modal.hidden = true; document.body.style.overflow = ''; payTarget = null; notice = null; if (window.CivFacturesReload) window.CivFacturesReload(); }
    async function open(id) {
        invoiceId = id; plan = null; eligibility = null; payTarget = null; notice = null;
        modal.hidden = false; document.body.style.overflow = 'hidden';
        body.innerHTML = '<p class="pl-sub">Chargement…</p>';
        try {
            const d = await call(api + '?invoice=' + encodeURIComponent(id));
            plan = d.plan; eligibility = d.eligibility || null;
            selectedN = eligibility && eligibility.options.length ? eligibility.options[0].n : null;
        } catch (e) { notice = {t: 'err', m: e.message}; }
        draw();
        modal.querySelector('.pl-close').focus();
    }

    const msg = () => notice ? `<div class="pl-msg ${notice.t}" role="${notice.t === 'err' ? 'alert' : 'status'}">${safe(notice.m)}</div>` : '';

    function drawOffer() {
        if (!eligibility || !eligibility.eligible) {
            body.innerHTML = `<h2 id="plTitle">Paiement en plusieurs fois</h2>${msg()}<div class="pl-msg info">${safe(eligibility ? eligibility.reason : 'Indisponible.')}</div>`;
            return;
        }
        body.innerHTML = `<h2 id="plTitle">Payer en plusieurs fois</h2>
            <p class="pl-sub">Choisissez le nombre d'échéances. Le calendrier est généré automatiquement (une échéance par mois, la première à la date d'échéance de la facture ou aujourd'hui si elle est dépassée).</p>${msg()}
            <div class="pl-opts" role="radiogroup" aria-label="Nombre d'échéances">${eligibility.options.map(o => `
                <label class="pl-opt"><input type="radio" name="plN" value="${o.n}" ${o.n === selectedN ? 'checked' : ''}> <strong>${o.n} échéances</strong>
                <p class="pl-sub">Montant initial : ${money(o.montantBase)} · Intérêts (${o.tauxInteret} %) : ${money(o.montantInterets)} · Total : <strong>${money(o.montantTotal)}</strong></p>
                <ul>${o.echeances.map(e => `<li><span>${day(e.date)}</span><span>${money(e.montant)}</span></li>`).join('')}</ul></label>`).join('')}</div>
            <div class="pl-actions"><button type="button" class="pl-btn" id="plCreate">Créer mon échéancier</button><button type="button" class="pl-btn alt" data-close>Annuler</button></div>
            <p class="pl-sub" style="margin-top:12px"><i class="fas fa-info-circle"></i> Paiements simulés : aucun débit réel. Une fois créé, le plan ne peut plus être modifié par vos soins.</p>`;
    }

    function drawPlan() {
        const p = plan;
        const payRow = e => e.payable ? `<button type="button" class="pl-btn small" data-pay="${e.idEcheance}">Payer</button>`
            : e.idPaiement ? `<a class="pl-btn small alt" href="${docUrl('type=recu&id=' + e.idPaiement)}"><i class="fas fa-file-pdf"></i> Reçu</a>` : '<small class="pl-sub">—</small>';
        const target = payTarget ? p.echeances.find(e => e.idEcheance == payTarget) : null;
        body.innerHTML = `<h2 id="plTitle">Échéancier — ${safe(p.referenceFacture)}</h2>
            <p class="pl-sub">${safe(p.fournisseur)} · ${safe(p.libelle)} · ${safe(p.periode)}${p.statut === 'solde' ? ' · <strong>Facture soldée</strong>' : ''}</p>${msg()}
            <div class="pl-stats"><div class="pl-stat"><small>Total</small><strong>${money(p.montantTotal)}</strong></div>
                <div class="pl-stat paid"><small>Déjà payé</small><strong>${money(p.totalPaye)}</strong></div>
                <div class="pl-stat rest"><small>Solde restant</small><strong>${money(p.soldeRestant)}</strong></div></div>
            <div class="pl-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${p.progression}" aria-label="Progression du paiement"><i style="width:${p.progression}%"></i></div>
            <div class="pl-barlabel"><span>${p.progression} % payé</span><span>${p.paiements.length}/${p.nbEcheances} échéances payées${p.enRetard ? ' · <strong style="color:#c02626">' + p.enRetard + ' en retard</strong>' : ''}</span></div>
            <table class="pl-table"><thead><tr><th>N°</th><th>Date prévue</th><th class="num">Montant</th><th>Statut</th><th></th></tr></thead><tbody>
            ${p.echeances.map(e => `<tr><td>${e.numero}</td><td>${day(e.dateEcheance)}</td><td class="num">${money(e.montant)}</td>
                <td><span class="pl-badge ${safe(e.statutAffiche)}">${statusLabel[e.statutAffiche]}</span>${e.datePaiement ? '<br><small class="pl-sub">le ' + day(e.datePaiement) + '</small>' : ''}</td><td class="num">${payRow(e)}</td></tr>`).join('')}</tbody></table>
            ${target ? `<div class="pl-pay"><strong>Payer l'échéance ${target.numero}/${p.nbEcheances} — ${money(target.montant)}</strong>
                <label for="plMode" class="pl-sub" style="display:block;margin-top:8px">Mode de paiement (simulation)</label>
                <select id="plMode"><option value="carte">Carte bancaire</option><option value="virement">Virement bancaire</option><option value="especes">Espèces (bureau)</option></select>
                <p class="pl-sub"><i class="fas fa-lock"></i> Aucune donnée bancaire n'est demandée et aucun montant réel n'est débité.</p>
                <div class="pl-actions"><button type="button" class="pl-btn" id="plConfirm">Confirmer le paiement simulé</button><button type="button" class="pl-btn alt" id="plCancelPay">Annuler</button></div></div>` : ''}
            ${p.paiements.length ? `<h3 style="font-size:15px;margin:12px 0 4px">Historique des paiements</h3><ul class="pl-hist">${p.paiements.map(e => `<li><span>${day(e.datePaiement)} · échéance ${e.numero}/${p.nbEcheances} · ${safe(e.mode || '')} (simulation)</span><span><strong>${money(e.montantPaye)}</strong> · <a href="${docUrl('type=recu&id=' + e.idPaiement)}">${safe(e.numeroRecu)}</a></span></li>`).join('')}</ul>` : ''}
            <div class="pl-actions"><a class="pl-btn alt" href="${docUrl('type=releve&plan=' + p.idPlan)}"><i class="fas fa-file-pdf"></i> Télécharger le relevé complet (PDF)</a><button type="button" class="pl-btn alt" data-close>Fermer</button></div>`;
    }
    function draw() { if (plan) drawPlan(); else if (eligibility) drawOffer(); else body.innerHTML = msg() || '<p class="pl-sub">Indisponible.</p>'; }

    document.addEventListener('click', async e => {
        const openBtn = e.target.closest('[data-plan-invoice]');
        if (openBtn) { open(openBtn.dataset.planInvoice); return; }
        if (modal.hidden) return;
        if (e.target.closest('[data-close]')) { close(); return; }
        const payBtn = e.target.closest('[data-pay]');
        if (payBtn) { payTarget = payBtn.dataset.pay; payKey = uuid(); notice = null; draw(); return; }
        if (e.target.closest('#plCancelPay')) { payTarget = null; draw(); return; }
        if (e.target.closest('#plCreate')) {
            const checked = modal.querySelector('input[name=plN]:checked');
            const btn = e.target.closest('#plCreate'); btn.disabled = true;
            try {
                const d = await post({action: 'create', invoice: Number(invoiceId), n: Number(checked ? checked.value : selectedN)});
                plan = d.plan; notice = {t: 'ok', m: 'Échéancier créé. Vous pouvez payer la première échéance.'};
            } catch (err) { notice = {t: 'err', m: err.message}; btn.disabled = false; }
            draw(); return;
        }
        if (e.target.closest('#plConfirm')) {
            const btn = e.target.closest('#plConfirm'); btn.disabled = true;     // anti double-clic ; la clé d'idempotence protège aussi côté serveur
            try {
                const d = await post({action: 'pay', echeance: Number(payTarget), mode: modal.querySelector('#plMode').value, key: payKey});
                plan = d.plan; payTarget = null; payKey = null;
                notice = {t: 'ok', m: `Paiement simulé confirmé (reçu ${d.receipt.numeroRecu}). ${d.receipt.factureSoldee ? 'La facture est entièrement soldée.' : 'Solde restant : ' + money(d.receipt.solde) + '.'}`};
                notice.m += '';
                lastReceipt = d.receipt.idPaiement;
            } catch (err) {
                notice = {t: 'err', m: err.message}; btn.disabled = false;
                try { const d = await call(api + '?invoice=' + encodeURIComponent(invoiceId)); plan = d.plan || plan; } catch (_) {}
            }
            draw();
            if (lastReceipt && notice && notice.t === 'ok') {
                const box = body.querySelector('.pl-msg.ok');
                if (box) box.insertAdjacentHTML('beforeend', ` <a href="${docUrl('type=recu&id=' + lastReceipt)}"><strong>Télécharger le reçu (PDF)</strong></a>`);
                lastReceipt = null;
            }
        }
    });
    let lastReceipt = null;
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.hidden) close(); });
})();
