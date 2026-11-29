const adAlani = document.querySelector('#adsoyad, #ad_soyad');
adAlani?.addEventListener('input', () => {
    const temizAd = adAlani.value.replace(/\p{N}/gu, '');
    if (adAlani.value !== temizAd) {
        adAlani.value = temizAd;
    }
});

const telefonAlani = document.getElementById('telefon');
const ulkeKodu = document.getElementById('telefon-kodu');

const kodGorunumu = document.getElementById('telefon-kodu-gorunum');

if (telefonAlani) {
    telefonAlani.addEventListener('input', () => {
        const ulke = ulkeKodu?.value;
        let deger = telefonAlani.value.trimStart();
        const tamNumara = deger.startsWith('+');
        if (ulke && ulke !== 'diger' && tamNumara) {
            const bosluksuz = deger.replace(/[\s().-]/g, '');
            if (bosluksuz.startsWith(ulke)) {
                deger = bosluksuz.slice(ulke.length);
            }
        }

        if (ulke === '+90' && deger.startsWith('5')) {
            deger = '0' + deger;
        }

        let sinir;
        if (deger.startsWith('+')) {
            sinir = deger.replace(/[\s().-]/g, '').startsWith('+90') ? 12 : 15;
        } else if (ulke === '+1') {
            sinir = 10;
        } else if (!ulke || ulke === '+90') {
            sinir = deger.startsWith('0') ? 11 : 10;
        } else {
            sinir = ulke === 'diger' ? 15 : 16 - ulke.length;
        }

        let sayi = 0;
        let bitis = deger.length;
        for (let i = 0; i < deger.length; i++) {
            if (/[0-9]/.test(deger[i]) && ++sayi > sinir) {
                bitis = i;
                break;
            }
        }

        const sonuc = deger.slice(0, bitis);
        if (telefonAlani.value !== sonuc) {
            telefonAlani.value = sonuc;
        }
    });
}

if (telefonAlani && ulkeKodu && kodGorunumu) {
    function telefonIpucunuGuncelle() {
        kodGorunumu.textContent = ulkeKodu.value === 'diger' ? '+' : ulkeKodu.value;
        telefonAlani.placeholder = {
            '+90': '05XXXXXXXXX',
            '+1': '202 555 0123',
            diger: '+61 412 345 678',
        }[ulkeKodu.value] || '';
    }

    ulkeKodu.addEventListener('change', () => {
        if (telefonAlani.value === '' || telefonAlani.value === '0') {
            telefonAlani.value = ulkeKodu.value === '+90' ? '0' : '';
        }
        telefonIpucunuGuncelle();
    });

    telefonIpucunuGuncelle();
}
