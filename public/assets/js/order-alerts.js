/*
 * Restoran paneli arka plan işleri (15 sn'de bir):
 *  - Yeni sipariş zili ve onaylanmayan sipariş uyarısı (mutfak ekranında kapalı; orada kendi zili var)
 *  - Otomatik fiş yazdırma: yalnızca "fiş yazıcısı bu cihazda" işaretli bilgisayar basar.
 * Ayarlar "Sipariş ayarları" sayfasından gelir.
 */
(function () {
    'use strict';
    if (window.tgOrderAlerts) { return; }
    window.tgOrderAlerts = true;

    var meta = document.querySelector('meta[name="tg-alerts-url"]');
    if (!meta) { return; }
    var url = meta.content;
    var isKds = !!document.querySelector('.kds');
    var csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; };

    // Bu bilgisayar fiş yazıcısına bağlı mı? (cihaza özel, tarayıcıda saklanır)
    window.tgPrinterDevice = {
        get: function () { return localStorage.getItem('tg-printer-device') === '1'; },
        set: function (on) { localStorage.setItem('tg-printer-device', on ? '1' : '0'); }
    };

    var seen = null, audio = null, lastNag = 0, printing = false;

    var unlock = function () {
        if (!audio) { audio = new (window.AudioContext || window.webkitAudioContext)(); }
        if (audio.state === 'suspended') { audio.resume(); }
        var hint = document.getElementById('tg-sound-hint');
        if (hint) { hint.remove(); }
    };
    document.addEventListener('pointerdown', unlock, {once: true});

    var beep = function (urgent) {
        if (!audio || audio.state !== 'running') { return; }
        var t = audio.currentTime, notes = urgent ? [988, 784, 988, 784] : [880, 880, 1175];
        notes.forEach(function (f, i) {
            var o = audio.createOscillator(), g = audio.createGain(), d = i * 0.3;
            o.frequency.value = f;
            g.gain.setValueAtTime(0.0001, t + d);
            g.gain.exponentialRampToValueAtTime(0.45, t + d + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, t + d + 0.26);
            o.connect(g).connect(audio.destination); o.start(t + d); o.stop(t + d + 0.28);
        });
    };

    var banner = function (late) {
        var el = document.getElementById('tg-late-banner');
        if (!late.length) { if (el) { el.remove(); } return; }
        if (!el) {
            el = document.createElement('a');
            el.id = 'tg-late-banner';
            document.body.appendChild(el);
        }
        var first = late[0];
        el.href = first.url;
        el.textContent = '⚠ #' + first.number + ' ' + first.minutes + ' dakikadır onay bekliyor' +
            (late.length > 1 ? ' (+' + (late.length - 1) + ' sipariş daha)' : '') + ' · Siparişi aç';
    };

    var soundHint = function (on) {
        if (!on || (audio && audio.state === 'running') || document.getElementById('tg-sound-hint')) { return; }
        var el = document.createElement('div');
        el.id = 'tg-sound-hint';
        el.textContent = '🔔 Sesli bildirim için sayfaya bir kez tıklayın';
        document.body.appendChild(el);
    };

    var wait = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };

    // Kuyruktaki fişleri sırayla basar; her fiş önce sunucuda üstlenilir (iki cihaz aynı fişi basmaz).
    var printQueue = function (list, copies) {
        if (printing || !list.length || !window.tgPrinterDevice.get() || typeof window.tgPrintReceipt !== 'function') { return; }
        printing = true;
        list.reduce(function (chain, job) {
            return chain.then(function () {
                return fetch(job.claim, {method: 'POST', credentials: 'same-origin', headers: {'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json'}})
                    .then(function (r) { return r.ok ? r.json() : {ok: false}; })
                    .then(function (res) {
                        if (!res.ok) { return; }
                        var c = Promise.resolve();
                        for (var i = 0; i < copies; i++) {
                            c = c.then(function () { window.tgPrintReceipt(job.url); return wait(4000); });
                        }
                        return c;
                    });
            });
        }, Promise.resolve()).catch(function () {}).then(function () { printing = false; });
    };

    var poll = function () {
        fetch(url, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) { return; }
                printQueue(d.print || [], d.copies || 1);
                if (isKds) { return; }

                soundHint(d.sound);

                var fresh = [];
                if (seen === null) {
                    seen = new Set(d.recent);
                } else {
                    d.recent.forEach(function (c) { if (!seen.has(c)) { fresh.push(c); seen.add(c); } });
                }
                if (fresh.length && d.sound) { beep(false); }

                var late = d.alert_minutes > 0 ? d.pending.filter(function (p) { return p.minutes >= d.alert_minutes; }) : [];
                banner(late);
                if (late.length && d.sound && !fresh.length && Date.now() - lastNag > 29000) {
                    lastNag = Date.now();
                    beep(true);
                }
            })
            .catch(function () {});
    };

    poll();
    setInterval(poll, 15000);
})();
