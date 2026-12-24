
# 🐾 ARİS Pati Yuvası

### Hayvan Sahiplendirme ve Yönetim Sistemi

**Her can dostuna bir yuva.**

ARİS Pati Yuvası, yuva arayan hayvanlar ile hayvan sahiplenmek isteyen kişileri bir araya getirmek amacıyla geliştirilen web tabanlı bir hayvan sahiplendirme platformudur.

![Ana Sayfa](docs/ekran-goruntuleri/ana-sayfa.jpg)

## 🎬 Proje Tanıtım Videosu


https://github.com/user-attachments/assets/9b767cd7-505c-497d-b7b0-b782bf47ecd4



## 🎯 Projenin Amacı

- Sahiplendirilmeyi bekleyen hayvanlara yuva bulmak.
- Hayvan sahiplenme süreçlerini dijital ortamda kolaylaştırmak.
- Kullanıcılar arasında iletişim sağlamak.
- İlan ve başvuru süreçlerini yönetici denetimine sunmak.
- Sorumlu hayvan sahiplenme konusunda farkındalık oluşturmak.

## 👤 Kullanıcı Özellikleri

- Üyelik ve güvenli giriş sistemi
- E-posta doğrulama
- Hayvan ilanı oluşturma ve düzenleme
- İlan arama, filtreleme ve sıralama
- Favori ilanlar
- Sahiplenme başvurusu oluşturma
- Başvuru durumu takibi
- Kullanıcılar arası mesajlaşma
- İlan şikâyet sistemi
- Profil ve şifre yönetimi
- Şifre sıfırlama
- Hesap silme
- Blog ve hayvan bakım bilgileri
- Türkçe ve İngilizce dil desteği

## 🛡️ Yönetici Paneli

- Genel bakış ve sistem istatistikleri
- İlan onaylama, reddetme ve silme
- Sahiplenme başvurularını yönetme
- Üye yönetimi ve engelleme işlemleri
- Ana sayfa içerik yönetimi
- Blog yönetimi
- Şikâyet ve iletişim mesajlarının yönetimi
- E-posta ile yönetici doğrulama

## 📸 Proje Ekran Görüntüleri

### İlanlar

![İlanlar](docs/ekran-goruntuleri/ilanlar.jpg)

### İlan Detayı

![İlan Detayı](docs/ekran-goruntuleri/ilan-detay.jpg)

### İlan Verme

![İlan Verme](docs/ekran-goruntuleri/ilan-ver.jpg)

### Kullanıcı Profili

![Kullanıcı Profili](docs/ekran-goruntuleri/profil.jpg)

### Mesajlaşma

![Mesajlaşma](docs/ekran-goruntuleri/mesajlar.jpg)

### Yönetici Genel Bakış

![Genel Bakış](docs/ekran-goruntuleri/admin-genel-bakis.jpg)

### İlan Yönetimi

![İlan Yönetimi](docs/ekran-goruntuleri/admin-ilan-yonetimi.jpg)

### Sahiplenme Başvuruları

![Başvurular](docs/ekran-goruntuleri/admin-basvuru-yonetimi.jpg)

### Üye Yönetimi

![Üye Yönetimi](docs/ekran-goruntuleri/admin-uye-yonetimi.jpg)

## 💻 Kullanılan Teknolojiler

| Teknoloji | Kullanım Amacı |
|---|---|
| HTML5 | Web sayfası yapısı |
| CSS3 | Arayüz tasarımı |
| JavaScript | Dinamik kullanıcı işlemleri |
| PHP | Sunucu taraflı programlama |
| MySQL / MariaDB | Veritabanı yönetimi |
| XAMPP | Yerel sunucu ortamı |
| phpMyAdmin | Veritabanı işlemleri |
| PHPMailer | E-posta gönderimi ve doğrulama |
| Composer | PHP bağımlılık yönetimi |
| GitHub | Sürüm kontrolü ve ekip çalışması |

## 🗄️ Veritabanı

Veritabanı adı: `hayvan_sahiplendirme`

Başlıca tablolar:

- uyeler
- admin
- ilanlar
- sahiplenme_basvurulari
- favoriler
- ilan_mesajlari
- ilan_sikayetleri
- aris_blog
- anasayfa_icerik
- aris_uye_engel

## ⚙️ Kurulum ve Çalıştırma

1. XAMPP programını bilgisayarınıza kurunuz.
2. Apache ve MySQL servislerini başlatınız.
3. Proje dosyalarını `C:\xampp\htdocs\hayvan` klasörüne kopyalayınız.
4. phpMyAdmin üzerinden `hayvan_sahiplendirme` adlı veritabanını oluşturunuz.
5. Yetkili SQL yedeğini içe aktarınız.
6. `baglanti.php` dosyasındaki veritabanı bağlantısını kontrol ediniz.
7. E-posta işlevleri için güvenli yerel SMTP yapılandırmasını tamamlayınız.
8. Tarayıcı üzerinden `http://localhost/hayvan/` adresini açınız.

Yönetici giriş adresi:

`http://localhost/hayvan/admin/admin-giris.php`

## 🔐 Güvenlik

- Parola hashleme
- Oturum ve yetki kontrolü
- E-posta doğrulama
- CSRF koruması
- Güvenli dosya yükleme kontrolleri
- Giriş denemelerinin sınırlandırılması
- KVKK bilgilendirmesi

Ekran görüntülerinde kişisel bilgiler gizlenmiştir. Gerçek kullanıcı verileri ve e-posta şifreleri herkese açık depoda paylaşılmamalıdır.

## 📚 Görsel Kaynakları

Hayvan fotoğraflarına ait kaynak ve lisans bilgileri `fotograf-kaynaklari.html` dosyasında bulunmaktadır.

## 🎓 Proje Hakkında

SAT 2026 kapsamında geliştirilen üniversite projesidir.

---

## 👩‍💻 Proje Ekibi

Yozgat Bozok Üniversitesi – Bilgisayar Programcılığı

SAT 2026 Final Projesi kapsamında ekip çalışmasıyla geliştirilmiştir.

## 💚 Teşekkür

Projemizin geliştirilmesi sürecinde katkı sağlayan, destek olan ve değerli geri bildirimleriyle bize yol gösteren herkese teşekkür ederiz.

---

<div align="center">

### 🐾 ARİS PATİ YUVASI

**Bir yuva, bir umut, bir ömür dostluk.**

*Satın alma, sahiplen.*

© 2026 ARİS Pati Yuvası – Tüm hakları saklıdır.

</div>
