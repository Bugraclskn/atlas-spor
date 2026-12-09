# Atlas Spor Kompleksi — WordPress Sitesi

WordPress 7.0.1 · Özel tema **atlas-spor** · Özel eklenti **atlas-spor** (Atlas Spor Çekirdek) · PHP 7.4+ / MariaDB-MySQL

## Paket içeriği
| Klasör / dosya | Açıklama |
|---|---|
| `wordpress/` | Çalışır durumda tam WordPress klasörü (çekirdek + tema + eklenti + yüklenmiş görseller + `wp-config.php`) |
| `veritabani/atlas_spor.sql` | Tüm içerikle birlikte veritabanı dökümü |
| `wordpress-export/atlas-spor.WordPress.xml` | WordPress "Dışa Aktar" (WXR) dosyası — Araçlar → İçe Aktar ile yüklenir |
| `araclar/` | `seed.php` (örnek içerik yükleyici), `gorsel-uret.py` (örnek görsel üretici) |
| `OLCEK-ESLEME.md` | Değerlendirme ölçeğindeki her maddenin sitedeki karşılığı |

## Kurulum (XAMPP / Laragon / MAMP)
1. `wordpress/` klasörünü `htdocs/wordpress` (veya `www/wordpress`) içine kopyalayın.
2. phpMyAdmin'de `atlas_spor` adında, **utf8mb4_unicode_ci** harmanlamalı veritabanı oluşturun ve `veritabani/atlas_spor.sql` dosyasını içe aktarın.
3. Veritabanı kullanıcısı: `atlas` / parola: `atlas_pass` (ya da `wordpress/wp-config.php` içinde kendi bilgilerinizi yazın).
4. Siteyi açın: **http://localhost/wordpress/** — Yönetim: `/wordpress/wp-admin/`
5. Farklı bir adres kullanacaksanız: `wp search-replace http://localhost/wordpress https://sizin-adresiniz --all-tables`

### Yalnızca XML ile kurulum (alternatif)
Boş bir WordPress'e `atlas-spor` temasını ve eklentisini kopyalayıp etkinleştirin → Araçlar → İçe Aktar → WordPress → `atlas-spor.WordPress.xml` (ekleri indir seçeneğini işaretleyin) → Ayarlar → Kalıcı bağlantılar: "Yazı adı" → Görünüm → Menüler'de "Ana Menü"yü *Ana Menü* konumuna atayın.

## Hesaplar (örnek — yayına almadan önce değiştirin)
| Rol | Kullanıcı | Parola |
|---|---|---|
| Yönetici | `admin` | `Atlas.2026!` |
| Üye (demo) | `demo.uye@atlasspor.example` | `Demo.2026!` |

> Tüm kişiler, belgeler, fiyatlar ve rezervasyonlar **örnek veridir**. KVKK metni örnektir; yayından önce hukuk danışmanıyla gözden geçirin.

## Site haritası (3 seviyeli menü)
- **PT Eğitmenleri** → Bireysel Antrenman → *(3 program)* · Grupsal Antrenman → *(5 program)* · PT Paketleri & Seans Ücretleri · Eğitim Detayları · Antrenör Seçimi · Online Randevu & Rezervasyon
- **Antrenörlerimiz** → 6 antrenör profili · Hedefe Göre Antrenörler → *(6 hedef)*
- **Salon & Kiralama** → 4 salon · Salon Rezervasyonu · Kiralama Koşulları
- **Tesis Olanakları** → Soyunma Odaları · Duşlar · Otopark · Kafe
- **Üyelik** → Kayıt Ol · Giriş Yap · Üye Paneli
- **Atlas Lab** (farklılık) → Akıllı Eşleştirme · Sağlık Hesaplayıcıları
- **Hakkımızda** → İletişim · Erişilebilirlik Beyanı · Gizlilik ve KVKK

## Teknik notlar
- Randevu/rezervasyon motoru: REST API (`/wp-json/atlas/v1/slots|range|reserve`); çifte rezervasyon sunucuda engellenir, grup derslerinde kontenjan sayılır.
- Rezervasyonlar yönetimde **Rezervasyonlar** menüsünde; satır bağlantılarıyla Onayla / İptal.
- Üyelik planı seçildiğinde durum "ödeme bekleniyor" olur; yönetici Kullanıcılar → profil ekranından **Aktif** yapar (çevrimiçi ödeme entegrasyonu yoktur).
- E-postalar `wp_mail` ile gider; yerelde çalışması için SMTP eklentisi gerekir.
- Tema yönetimden ayrı çalışır; eklenti kapatılırsa tema hata vermez (içerik alanları boş kalır).

## Git
```bash
cd atlas-spor-sitesi
git remote add origin https://github.com/<kullanici-adiniz>/atlas-spor.git
git push -u origin main
```
Ödeve **depo bağlantınızı** ekleyin (ölçekte "Envato Market / Git hesabı linki" 10 puan).
