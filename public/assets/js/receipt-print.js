/**
 * Sipariş fişini sayfadan ayrılmadan yazdırır.
 * Fiş, ekranda görünmeyen bir iframe'e yüklenir ve oradan print() çağrılır.
 *
 * Yazdırma penceresi çıkmadan doğrudan basması için restoran bilgisayarında Chrome/Edge
 * "--kiosk-printing" parametresiyle açılmalı ve termal yazıcı varsayılan yazıcı olmalıdır.
 */
(function () {
    window.tgPrintReceipt = function (url) {
        var old = document.getElementById('tg-receipt-frame');
        if (old) {
            old.remove();
        }

        var frame = document.createElement('iframe');
        frame.id = 'tg-receipt-frame';
        frame.setAttribute('aria-hidden', 'true');
        frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';

        frame.onload = function () {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch (e) {
                // iframe yazdırılamazsa fişi yeni sekmede aç.
                window.open(url, '_blank');
            }
        };

        frame.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
        document.body.appendChild(frame);
    };
})();
