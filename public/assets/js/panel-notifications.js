/*
 * Restoran / kurye paneli bildirim zili: menüyü aç-kapa, 30 sn'de bir özet al, yeni bildirimde rozet + uyarı kutusu.
 * Kurye panelinde (data-sound="1") yeni bildirimde kısa bir ses de çalar.
 */
(function () {
    'use strict';
    if (window.tgPanelNotifications) { return; }
    window.tgPanelNotifications = true;

    var csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; };
    var known = null, timer = null, audio = null;

    var root = function () { return document.querySelector('[data-tgn]'); };

    var setBadge = function (n) {
        var r = root(); if (!r) { return; }
        var b = r.querySelector('[data-tgn-badge]');
        b.hidden = !n;
        b.textContent = n >= 99 ? '99+' : n;
        r.querySelector('[data-tgn-toggle]').setAttribute('aria-label', 'Bildirimler' + (n ? ' (' + n + ' okunmamış)' : ''));
    };

    var markSeen = function () {
        var r = root(); if (!r) { return; }
        fetch(r.dataset.seen, {method: 'POST', credentials: 'same-origin', headers: {'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json'}})
            .then(function () {
                setBadge(0);
                r.querySelectorAll('.tgn-item.is-unread').forEach(function (el) { el.classList.remove('is-unread'); });
            }).catch(function () {});
    };

    document.addEventListener('pointerdown', function () {
        if (!audio && (window.AudioContext || window.webkitAudioContext)) { audio = new (window.AudioContext || window.webkitAudioContext)(); }
        if (audio && audio.state === 'suspended') { audio.resume(); }
    }, {once: true});

    var ding = function () {
        if (!audio || audio.state !== 'running') { return; }
        var t = audio.currentTime;
        [988, 1319].forEach(function (f, i) {
            var o = audio.createOscillator(), g = audio.createGain(), d = i * 0.18;
            o.frequency.value = f;
            g.gain.setValueAtTime(0.0001, t + d);
            g.gain.exponentialRampToValueAtTime(0.35, t + d + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, t + d + 0.3);
            o.connect(g).connect(audio.destination); o.start(t + d); o.stop(t + d + 0.32);
        });
    };

    var toast = function (n) {
        var old = document.getElementById('tgn-toast'); if (old) { old.remove(); }
        var el = document.createElement(n.url ? 'a' : 'div');
        el.id = 'tgn-toast';
        el.className = 'tgn-toast';
        el.setAttribute('role', 'status');
        if (n.url) { el.href = n.url; }
        var b = document.createElement('b'); b.textContent = n.title;
        var s = document.createElement('span'); s.textContent = n.text || '';
        el.appendChild(b); el.appendChild(s);
        document.body.appendChild(el);
        requestAnimationFrame(function () { el.classList.add('is-in'); });
        setTimeout(function () { el.classList.remove('is-in'); setTimeout(function () { el.remove(); }, 400); }, 7000);
    };

    var poll = function () {
        var r = root(); if (!r || document.hidden) { return; }
        fetch(r.dataset.feed, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (d) {
                if (!d) { return; }
                var r2 = root(); if (!r2) { return; }
                r2.querySelector('[data-tgn-list]').innerHTML = d.html;
                setBadge(d.unread);
                if (known === null) { known = new Set(d.keys); return; }
                var fresh = d.keys.filter(function (k) { return !known.has(k); });
                d.keys.forEach(function (k) { known.add(k); });
                if (fresh.length && d.latest && d.latest.unread && fresh.indexOf(d.latest.key) !== -1) {
                    var bell = r2.querySelector('.tgn-bell');
                    bell.classList.remove('is-ringing'); void bell.offsetWidth; bell.classList.add('is-ringing');
                    toast(d.latest);
                    if (r2.dataset.sound === '1') { ding(); }
                }
            })
            .catch(function () {});
    };

    // Menü aç / kapa (Livewire sayfa geçişlerinde üst çubuk yeniden çizilebildiği için olay yetkisi belgede).
    document.addEventListener('click', function (e) {
        var r = root(); if (!r) { return; }
        var menu = r.querySelector('[data-tgn-menu]');
        var toggle = e.target.closest('[data-tgn-toggle]');
        if (toggle && r.contains(toggle)) {
            var open = menu.hidden;
            menu.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { poll(); }
            return;
        }
        if (e.target.closest('[data-tgn-read]')) { markSeen(); return; }
        if (!menu.hidden && !r.contains(e.target)) {
            menu.hidden = true;
            r.querySelector('[data-tgn-toggle]').setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', function (e) {
        var r = root(); if (e.key !== 'Escape' || !r) { return; }
        var menu = r.querySelector('[data-tgn-menu]');
        if (!menu.hidden) { menu.hidden = true; r.querySelector('[data-tgn-toggle]').focus(); }
    });

    document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });
    var start = function () { poll(); if (!timer) { timer = setInterval(poll, 30000); } };
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
