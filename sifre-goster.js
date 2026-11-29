document.querySelectorAll('input[type="password"][data-sifre-goster]').forEach((alan) => {
    const dugme = document.createElement('button');
    dugme.type = 'button';
    dugme.className = 'sifre-goster';
    dugme.setAttribute('aria-controls', alan.id);
    const ingilizce = document.documentElement.lang === 'en';
    const guncelle = (goster) => {
        alan.type = goster ? 'text' : 'password';
        dugme.textContent = ingilizce
            ? (goster ? 'Hide password' : 'Show password')
            : (goster ? 'Şifreyi gizle' : 'Şifreyi göster');
    };
    guncelle(false);
    dugme.addEventListener('click', () => guncelle(alan.type === 'password'));
    alan.after(dugme);
});
