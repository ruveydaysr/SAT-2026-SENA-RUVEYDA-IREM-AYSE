(() => {
    const panel = document.querySelector('[data-cerez-panel]');
    if (!panel) return;

    const ayarDugmeleri = document.querySelectorAll('[data-cerez-ayar]');
    const sehirHaritasi = document.getElementById('harita-baslik')?.closest('section');
    const haritaBolumu = document.querySelector('.iletisim-harita');
    const harita = haritaBolumu?.querySelector('[data-cerez-harita]');
    const bilgi = haritaBolumu?.querySelector('[data-cerez-harita-bilgi]');
    const haritaSablonu = haritaBolumu?.querySelector('[data-cerez-harita-sablon]');
    const eskiHarita = haritaBolumu?.querySelector('iframe[src*="maps.google."]');
    const haritaOrnegi = haritaSablonu?.content.querySelector('iframe') ?? eskiHarita;
    const haritaAdresi = haritaOrnegi?.dataset.src ?? haritaOrnegi?.getAttribute('src');

    if (eskiHarita && !harita?.contains(eskiHarita)) {
        eskiHarita.remove();
    }
    const depolamaAnahtari = 'aris-pati.cerez-tercihi.v2';
    const oturum = panel.dataset.cerezOturumu;
    const baslik = panel.querySelector('h2');
    let secim = null;
    let acanDugme;

    try {
        const tercih = JSON.parse(sessionStorage.getItem(depolamaAnahtari));
        if (tercih?.oturum === oturum) {
            secim = tercih.secim;
        }
    } catch {
        secim = null;
    }

    function haritayiGuncelle() {
        const izinVar = secim === 'kabul';
        if (sehirHaritasi) sehirHaritasi.hidden = !izinVar;
        if (bilgi) bilgi.hidden = izinVar;

        const haritaHedefi = harita ?? haritaBolumu;
        if (!haritaHedefi) return;

        if (!izinVar) {
            haritaHedefi.querySelectorAll('iframe').forEach((cerceve) => cerceve.remove());
            if (harita) harita.hidden = true;
        } else if (haritaOrnegi && haritaAdresi && !haritaHedefi.querySelector('iframe')) {
            const cerceve = haritaOrnegi.cloneNode(true);
            cerceve.setAttribute('src', haritaAdresi);
            haritaHedefi.append(cerceve);
            if (harita) harita.hidden = false;
        }
    }

    ayarDugmeleri.forEach((dugme) => {
        dugme.hidden = false;
        dugme.addEventListener('click', (olay) => {
            olay.preventDefault();
            acanDugme = dugme;
            panel.hidden = false;
            baslik.focus({ preventScroll: true });
        });
    });

    panel.querySelectorAll('[data-cerez-secim]').forEach((dugme) => {
        dugme.addEventListener('click', () => {
            secim = dugme.dataset.cerezSecim;
            try {
                sessionStorage.setItem(depolamaAnahtari, JSON.stringify({ oturum, secim }));
            } catch {
                // Tarayıcı depolamayı kapattıysa tercih bu sayfada uygulanır.
            }
            haritayiGuncelle();
            panel.hidden = true;
            acanDugme?.focus({ preventScroll: true });
            acanDugme = null;
        });
    });

    panel.hidden = secim === 'kabul' || secim === 'ret';
    haritayiGuncelle();
})();
