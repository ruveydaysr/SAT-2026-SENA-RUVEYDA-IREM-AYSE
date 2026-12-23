document.querySelectorAll('input[type="password"][data-sifre-goster]').forEach((alan) => {
    const dugme = document.createElement('button');
    dugme.type = 'button';
    dugme.className = 'sifre-goster';
    dugme.setAttribute('aria-controls', alan.id);
    const ingilizce = document.documentElement.lang === 'en';
    const simgeli = true;
    alan.dataset.sifreGoster = 'simge';
    if (simgeli) {
        const kapsayici = document.createElement('div');
        kapsayici.className = 'sifre-simgeli';
        alan.before(kapsayici);
        kapsayici.append(alan);
        dugme.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/><path class="sifre-simge-cizgi" d="M4 4l16 16"/></svg>';
    }

    const guncelle = (goster) => {
        alan.type = goster ? 'text' : 'password';
        const etiket = ingilizce
            ? (goster ? 'Hide password' : 'Show password')
            : (goster ? 'Şifreyi gizle' : 'Şifreyi göster');
        if (simgeli) {
            dugme.setAttribute('aria-label', etiket);
            dugme.title = etiket;
            dugme.classList.toggle('sifre-acik', goster);
        } else {
            dugme.textContent = etiket;
        }
    };
    guncelle(false);
    dugme.addEventListener('click', () => guncelle(alan.type === 'password'));
    alan.after(dugme);
});
