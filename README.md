# Namevt Anime

Namevt Anime, WordPress üzerinde anime kataloğu ve izleme sitesi kurmak için geliştirilen açık kaynak bir tema paketidir. Proje; görünümü sağlayan **Namevt Anime tema**, anime/sezon/bölüm verilerini yöneten **Namevt Anime Core** ve isteğe bağlı **Premium Sunucu tarayıcı eklentisi** kaynaklarından oluşur.

![Namevt Anime tema görünümü](namevt-anime/screenshot.png)

| Bileşen | Güncel sürüm | Zorunluluk |
|---|---:|---|
| Namevt Anime tema | 1.4.2 | Zorunlu |
| Namevt Anime Core | 1.4.2 | Zorunlu; temadan önce kurulur |
| Premium Sunucu tarayıcı eklentisi | 1.2.5 | İsteğe bağlı |

## Öne çıkan özellikler

- Anime, sezon ve bölüm için ayrı içerik modeli; tür, stüdyo, yıl, durum, format, dil, ses ve platform sınıflandırmaları.
- Koyu/açık görünüm, responsive header, mobil çekmece ve sabit mobil hızlı menü.
- Hero slider; devam et, yeni bölüm, yeni anime, popüler, çok izlenen, editör ve sezon sıraları.
- Anlık arama, paylaşılabilir URL’ler, AJAX destekli anime filtreleri ve sayfalama.
- Doğrudan MP4/WebM ve HLS için yerleşik oynatıcı; kalite, ses, hız, WebVTT, video filtreleri, intro/ending atlama ve sezon/bölüm çekmecesi.
- Favoriler, daha sonra izle, izlenenler, geçmiş, puan ve kaldığı yerden devam desteği.
- Misafir verisini tarayıcıda saklama; giriş sonrasında desteklenen listeleri kullanıcı hesabıyla birleştirme.
- Profil, iletişim ve tarayıcı eklentisi gizlilik sayfalarını hazırlayan WordPress yerel akışları.
- HTTPS, medya türü ve alan adı izin listesine dayalı kaynak doğrulaması.

Tüm özelliklerin ayrıntısı ve kullanım adımları için [OZELLIKLER.md](namevt-anime/OZELLIKLER.md) dosyasına bakın.

## Gereksinimler

- WordPress 6.4 veya üzeri
- PHP 7.4 veya üzeri
- Standart WordPress kalıcı bağlantı desteği
- Harici medya ve embed kaynakları için HTTPS
- HLS kaynaklarında uygun CORS yanıtları
- İsteğe bağlı: giriş, kayıt ve iletişim formlarında doğrulama için ayrıca kurulan `hCaptcha for WP`

Doğrulanan yerel paket ortamı WordPress 7.0.4, PHP 7.4.33 ve PHP 8.3.32’dir.

## Kurulum

> GitHub’ın otomatik oluşturduğu **Source code (zip)** arşivi WordPress kurulum paketi değildir. Releases alanındaki ayrı Core ve tema ZIP dosyalarını kullanın.

1. Releases alanından `namevt-anime-core-1.4.2.zip` ve `namevt-anime-1.4.2.zip` dosyalarını indirin.
2. WordPress panelinde `Eklentiler > Yeni Ekle > Eklenti Yükle` yolundan Core ZIP’ini yükleyip etkinleştirin.
3. `Görünüm > Temalar > Yeni Tema Ekle > Tema Yükle` yolundan tema ZIP’ini yükleyip etkinleştirin.
4. Bölüm sayfaları 404 verirse `Ayarlar > Kalıcı Bağlantılar` ekranında **Değişiklikleri Kaydet** düğmesine bir kez basın.
5. `Görünüm > Menüler` bölümünde **Ana Menü** ve **Footer Menü** konumlarını atayın. Mobil çekmece Ana Menü’yü kullanır; mobil alt çubuk tema tarafından otomatik hazırlanır.
6. `Görünüm > Özelleştir > Namevt Anime Ayarları` bölümünden renkleri, ana sayfayı, oynatıcı başlangıç görselini ve footer’ı düzenleyin.
7. `Animeler > Video ve Veri Ayarları` bölümünden izin verilen medya alan adlarını ve diğer video ayarlarını kontrol edin.

İlk içeriği şu sırayla oluşturun: **Anime → Sezon → Bölüm → Video Kaynakları**. İsterseniz `Animeler > Demo İçerik` ekranından özgün örnek verileri bir kez oluşturabilirsiniz.

Ayrıntılı kurulum için [Kurulum rehberini](docs/KURULUM.md), içerik girişi için [İçerik ekleme rehberini](docs/ICERIK-EKLEME.md) izleyin.

## Paketler

| Dosya | Amaç |
|---|---|
| `namevt-anime-core-1.4.2.zip` | WordPress eklentisi; veri modeli, yönetim alanları ve kullanıcı kütüphanesi |
| `namevt-anime-1.4.2.zip` | WordPress teması; ön yüz, şablonlar ve oynatıcı arayüzü |
| `namevt-anime-premium-extension-chrome-1.2.5.zip` | Chrome Web Store paketi |
| `namevt-anime-premium-extension-firefox-1.2.5.zip` | Firefox AMO paketi |
| `namevt-anime-premium-extension-firefox-1.2.5.xpi` | Yerel Firefox çıktısı; mağaza imzalı değildir |
| `namevt-anime-premium-extension-opera-1.2.5.zip` | Opera mağaza paketi |
| `namevt-anime-premium-extension-1.2.5.zip` | Genel Chromium geliştirme paketi |

Tarayıcı eklentisi normal tema kullanımı için zorunlu değildir. Doğrudan MP4/WebM, HLS ve güvenli iframe kaynakları eklentisiz çalışır.

## Kaynaktan paketleme

Windows PowerShell’de proje kökünden çalıştırın:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\build-packages.ps1
```

Betik yedi dağıtım paketini atomik biçimde `dist/` klasörüne üretir ve `SHA256SUMS.txt` dosyasını yeniler. Tema, Core ve tarayıcı eklentisi paketlerini kısmi değil, birlikte doğrular.

## Belgeler

### Kullanıcı ve yönetici rehberleri

- [Tüm özellikler ve kullanım](namevt-anime/OZELLIKLER.md)
- [Kurulum](docs/KURULUM.md)
- [Yönetim kullanımı](docs/YONETIM-KULLANIM.md)
- [İçerik ekleme](docs/ICERIK-EKLEME.md)
- [Video kaynakları](docs/VIDEO-KAYNAKLARI.md)

### Teknik ve doğrulama belgeleri

- [Test sonuçları](docs/TEST-SONUCLARI.md)
- [Doğrulanamayan noktalar](docs/DOGRULANAMAYANLAR.md)
- [Güvenlik denetimi](docs/GUVENLIK-DENETIMI-2026-08-15.md)
- [Açık kaynak bağımlılıklar](docs/ACIK-KAYNAK-VE-LISANSLAR.md)
- [Referans ve özellik envanteri](docs/REFERANS-VE-OZELLIK-ENVANTERI.md)

Güncel 1.4.2 paketleri yerel WordPress ve tarayıcı testlerinden geçmiştir; canlı üretim kurulumu, gerçek mağaza imzalı premium akışlar ve üretim CDN/WAF yapılandırması ayrıca doğrulanmalıdır. Ayrıntılı sınırlar için `DOGRULANAMAYANLAR.md` esas alınmalıdır.

## Lisans ve atıf

Proje **GNU General Public License v3.0 veya daha yeni bir sürüm** altında yayımlanır. Kaynakları kullanabilir, değiştirebilir ve dağıtabilirsiniz; dağıtılan türev çalışmalar GPL koşullarını ve mevcut telif/lisans bildirimlerini korumalıdır.

Copyright © 2026 **Namevt**.

Tam koşullar için [LICENSE](LICENSE), proje atıf bilgisi için [NOTICE.md](NOTICE.md) dosyasına bakın. Üçüncü taraf bağımlılıkların kendi lisansları ayrıca korunur.
