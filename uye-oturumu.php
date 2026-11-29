<?php

function uye_oturumunu_temizle(): void
{
    unset(
        $_SESSION['uye_id'],
        $_SESSION['uye_adsoyad'],
        $_SESSION['uye_email'],
        $_SESSION['bekleyen_uye_eposta'],
        $_SESSION['bekleyen_uye_kaydi'],
        $_SESSION['uye_eposta_gonderim'],
        $_SESSION['profil_csrf'],
        $_SESSION['profil_basari'],
        $_SESSION['hesap_silindi'],
        $_SESSION['giris_token'],
        $_SESSION['kayit_token'],
        $_SESSION['ilan_token'],
        $_SESSION['ilan_duzenle_token'],
        $_SESSION['ilan_sil_token'],
        $_SESSION['iletisim_token'],
        $_SESSION['sahiplen_token'],
        $_SESSION['sohbet_token'],
        $_SESSION['sifirlama_csrf'],
        $_SESSION['sifirlama_sonuc'],
        $_SESSION['sifirlama_baglantisi']
    );
}
