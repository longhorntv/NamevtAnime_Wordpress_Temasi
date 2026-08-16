# Namevt Anime Özellikleri ve Kullanım Rehberi

Bu belge **Namevt Anime tema 1.4.2**, **Namevt Anime Core 1.4.2** ve isteğe bağlı **Premium Sunucu tarayıcı eklentisi 1.2.5** için hazırlanmıştır.

Namevt Anime; WordPress üzerinde anime kataloğu, sezon/bölüm yapısı, gelişmiş izleme sayfası ve kullanıcı kütüphanesi oluşturur. Tema görünümü yönetir; Core eklentisi içerik modelini, yönetim alanlarını ve kullanıcı verisini taşır. Bu ayrım sayesinde tema değişse bile anime kayıtları ve hesap listeleri Core tarafında korunur.

## Gereksinimler

- WordPress 6.4 veya üzeri
- PHP 7.4 veya üzeri
- Tema ile aynı sürümde Namevt Anime Core
- Standart WordPress kalıcı bağlantı desteği
- Harici medya ve iframe kaynakları için HTTPS
- HLS akışlarında sitenize izin veren CORS yanıtları
- İsteğe bağlı: ayrıca kurulup yapılandırılan `hCaptcha for WP`

## Hızlı kurulum ve ilk kullanım

1. Önce `namevt-anime-core-1.4.2.zip` dosyasını eklenti olarak yükleyip etkinleştirin.
2. Ardından `namevt-anime-1.4.2.zip` dosyasını tema olarak yükleyip etkinleştirin.
3. `Görünüm > Menüler` bölümünde Ana Menü ve Footer Menü konumlarını atayın.
4. `Görünüm > Özelleştir > Namevt Anime Ayarları` bölümünden görünümü düzenleyin.
5. `Animeler > Video ve Veri Ayarları` bölümünden medya izinlerini kontrol edin.
6. İçerikleri **Anime → Sezon → Bölüm → Video Kaynakları** sırasıyla oluşturun.
7. Bölüm adresleri 404 verirse `Ayarlar > Kalıcı Bağlantılar` ekranında **Değişiklikleri Kaydet** düğmesine basın.

Kurulumdan sonra `/animeler/`, `/profil/`, `/iletisim/` ve `/eklenti-gizlilik-politikasi/` adreslerini kontrol edin.

## İçerik ve veri modeli

Core üç temel içerik türü oluşturur:

| İçerik | Kullanım |
|---|---|
| Anime | Seri bilgileri, kapak, arka plan, puan, sınıflandırmalar ve sezonların üst kaydı |
| Sezon | Bir animeye bağlı sezon numarası, adı, sırası ve yayın durumu |
| Bölüm | Anime ve sezona bağlı bölüm numarası, süre, kaynaklar, altyazılar ve izleme bilgileri |

Desteklenen sınıflandırmalar tür, stüdyo, yapım yılı, yayın durumu, içerik türü, dil, dublaj/altyazı durumu ve platformdur.

### Anime oluşturma

`Animeler > Yeni Ekle` ekranında:

- WordPress başlığını Türkçe anime adı olarak yazın.
- Editöre açıklamayı, öne çıkan görsele dikey kapağı ekleyin.
- Anime Bilgileri kutusundan özgün/alternatif adları, arka planı, geniş bölüm kartı görselini, fragmanı, tarihleri, bölüm sayısını, süreyi, yapımcıyı, kaynak türünü, yaş sınırını ve dış puanı doldurun.
- Tür, stüdyo, yıl, durum, format, dil, ses ve platform sınıflandırmalarını seçin.
- Hero sırasına, ayrıca mevcut otomatik sorguda **Editörün Seçtikleri** ve **Sezonun Öne Çıkanları** sıralarına aday yapmak için **Ana sayfa hero ve editör seçkilerinde öne çıkar** seçeneğini işaretleyin.

### Sezon oluşturma

`Sezonlar > Yeni Ekle` ekranında bağlı animeyi, sezon numarasını, sezon adını, sıralama değerini ve yayın durumunu belirleyin.

### Bölüm oluşturma

`Bölümler > Yeni Ekle` ekranında:

- WordPress başlığını bölüm başlığı olarak kullanın.
- Anime ve sezon ilişkisini seçin.
- `12` veya `12.5` gibi bölüm numarasını, yayın tarihini ve süreyi girin.
- Gerekirse bölüm videosundaki opening sonunu **Intro Bitişi (sn)**, ending başlangıcını **Ending Başlangıcı (sn)** olarak işaretleyin.
- Önceki/sonraki bölümü boş bırakırsanız tema ilişkileri bölüm sırasından hesaplar.
- Video Kaynakları kutusundan bir veya daha fazla kaynak ekleyin.

Yayımlanmış ve ilişkileri tutarlı bir bölümün adresi şu biçimdedir:

```text
/izle/{anime-slug}/sezon-{sezon-no}/bolum-{bolum-no}/
```

Eski düz `/izle/{bolum-slug}/` adresleri uygun olduğunda 301 ile yeni adrese yönlenir. Aynı anime/sezon/bölüm ilişkisi yinelenmiş veya eksikse Core rastgele bir kayıt seçmez.

### Görsel önerileri

| Görsel | Önerilen en düşük ölçü |
|---|---:|
| Anime kapağı | 480×680, dikey |
| Anime arka planı | 1600×750, yatay |
| Geniş bölüm kartı | 640×360, 16:9 |
| Bölüm küçük görseli | 640×360, 16:9 |
| Oynatıcı başlangıç görseli | 16:9 |

Geniş bölüm kartı boşsa bölüm görseli ve anime kapağı yedek olarak kullanılır. Anime detayındaki bölüm satırlarında anime arka planı, ardından kapak ve yatay yer tutucu sırası izlenir.

## Site başlığı, gezinme ve görünüm

- Masaüstü header; logo, iki seviyeli Ana Menü, anime araması, koyu/açık tema düğmesi ve hesap bağlantısı içerir.
- Özel WordPress logosu seçilmezse paketli NamevtAnime logosu ve marka yazısı gösterilir.
- Mobilde Ana Menü’yü kullanan erişilebilir çekmece açılır.
- Küçük ekranlarda Ana Sayfa, Animeler, Ara ve Profil bağlantılarından oluşan sabit alt çubuk görünür.
- WordPress menü konumlarında **Mobil Alt Menü** adı da görünür; ancak 1.4.2’de sabit alt çubuk otomatik bağlantılar kullanır ve bu konuma atanan özel menüyü okumaz.
- Ziyaretçinin koyu/açık tercihi tarayıcıda saklanır.
- İçeriğe atlama bağlantısı, görünür odak stilleri, ARIA durumları, klavye ile kapanan paneller ve `prefers-reduced-motion` desteği bulunur.

## Ana sayfa

### Hero alanı

Hero slider şu kaynaklardan beslenebilir:

- Öne çıkarılmış animeler
- Çok izlenen animeler
- Yeni animeler
- Virgülle ayrılmış manuel anime kimlikleri

Gösterilecek slayt sayısı 1–10 arasında ayarlanabilir. Slaytta anime başlığı, kısa açıklama, puan, yaş, yıl, süre, türler ve uygun izleme/detay düğmeleri gösterilir. Otomatik geçiş, kullanıcı etkileşiminde durur ve hareket azaltma tercihini dikkate alır.

### İçerik sıraları

- Kaldığın Yerden Devam Et
- Son Eklenen Bölümler
- Yeni Animeler
- Popüler Animeler
- Çok İzlenenler
- Editörün Seçtikleri
- Sezonun Öne Çıkanları
- Sana Özel Öneriler

Yönetici sıraları açıp kapatabilir, yerlerini değiştirebilir ve uygun sıralarda manuel anime kimlikleri kullanabilir. Manuel kimlik girilmezse mevcut 1.4.2 otomatik sorgusunda **Popüler Animeler** ile **Çok İzlenenler** aynı görüntülenme sayısı sıralamasını; **Editörün Seçtikleri** ile **Sezonun Öne Çıkanları** aynı öne çıkarma bayrağını kullanır. **Sana Özel Öneriler** de ayrı bir kişiselleştirme algoritması değil, popüler içerik sorgusudur.

Anime ve bölüm görüntülenmesi aynı sekme oturumunda içerik başına bir kez gönderilir. Sunucu, giriş yapan kullanıcı veya ziyaretçi IP’si ile içerik kimliği birleşimi için sayacı saatte en fazla bir kez artırır; popüler/çok izlenen otomatik sıraları bu `_nva_views` değerini kullanır.

Kart satırları ok düğmeleri, fareyle sürükleme ve dokunmatik kaydırmayla gezilebilir. Anime ve bölüm kartlarında uygun olduğunda puan, tür, durum, sezon/bölüm, süre, yayın zamanı ve ilerleme bilgisi görünür.

## Anime arşivi ve arama

`/animeler/` arşivi JavaScript açıkken AJAX, kapalıyken normal GET formu ile çalışır.

Filtreler:

- Metin araması
- Tür
- Yıl
- Yayın durumu
- İçerik türü
- Dil
- Dublaj/altyazı
- Platform

Sıralama seçenekleri en yeni, popüler, puana göre ve alfabetik A–Z’dir. Aktif filtreler kaldırılabilir etiketler olarak görünür; sorgu URL’ye yazıldığı için sonuç sayfası paylaşılabilir, yer imlerine eklenebilir ve tarayıcı geri/ileri düğmeleriyle kullanılabilir. Mobilde filtreler ayrı panelde açılır.

Header araması anime arşivine gider. WordPress genel arama şablonu animeyi anime kartı, bölümü bölüm kartı, diğer içerikleri standart özet olarak gösterebilir.

## Anime ayrıntı sayfası

Uygun veri bulunduğunda şu alanlar gösterilir:

- Arka plan, kapak, Türkçe/orijinal/alternatif adlar ve açıklama
- Puan, yaş sınırı, süre ve görüntülenme
- Tür, stüdyo, yıl, format, dil, ses, durum, yapımcı ve kaynak bilgileri
- Başlangıç/bitiş tarihleri ve harici fragman bağlantısı
- Sezon sekmeleri ve bölüm satırları
- İlk bölümü açma, favori, daha sonra izle ve 1–10 puan verme işlemleri
- X/Facebook paylaşımı ve bağlantıyı kopyalama
- Ortak türe göre benzer animeler ve WordPress yorumları

Parolalı veya yayınlanmamış üst kayda bağlı içerikler herkese açık detay, arama ve ilişki yüzeylerinde gizli tutulur.

## Bölüm izleme sayfası

- Kırıntı yolu, kaynak seçici ve aktif oynatıcı
- Oynatıcı içi sezon/bölüm çekmecesi
- Işıkları kapat ve tam ekran kontrolleri
- İsteğe bağlı kaynak hata bildirimi
- Önceki/sonraki bölüm bağlantıları
- Bölüm açıklaması, meta bilgileri, favori/listeler ve izlendi işlemi
- Sıradaki bölüm, yan bölüm listesi, yeni animeler ve yorumlar

Geçerli kaynak yoksa bozuk bir oynatıcı yerine anlaşılır boş durum gösterilir. Yönetimdeki teknik premium sağlayıcı adları ziyaretçiye genel kaynak etiketleriyle sunulabilir.

## Video kaynakları

Her bölümde en fazla 30 kaynak satırı; her kaynakta en fazla 10 WebVTT izi tutulabilir.

| Tür | Kullanım | Yerleşik oynatıcı özellikleri |
|---|---|---|
| Doğrudan MP4/WebM | `.mp4`, `.m4v`, `.webm`, `.ogv`, `.ogg` gibi yetkili doğrudan dosyalar | Tam kontrol, ilerleme ve altyazı |
| HLS | Doğrudan `.m3u8` manifesti | hls.js, kalite/ses ve ilerleme |
| Güvenli Embed | YouTube/Vimeo ve izinli gerçek embed URL’leri | Sağlayıcının iframe oynatıcısı |

**Premium**, yönetimde seçilen dördüncü bir tür değildir. Tür alanında yalnız yukarıdaki üç seçenek bulunur; Premium Sunucu desteği açıksa desteklenen sağlayıcı URL’si Core tarafından otomatik algılanır ve isteğe bağlı tarayıcı eklentisi akışına çevrilir.

Kaynak satırında yönetici etiketi, URL, tür, dil, ses/altyazı etiketi ve WebVTT kayıtları bulunur. İlk geçerli satır varsayılan kaynaktır; hata halinde kullanıcı sonraki kaynağı deneyebilir.

### Alan adı ve CORS ayarları

`Animeler > Video ve Veri Ayarları` ekranında harici medya hostlarını her satıra bir alan adı gelecek şekilde izin listesine ekleyin. Aynı WordPress alanındaki medya için **Yerel Medya** seçeneği açık olmalıdır.

İzin listesi yalnız yöneticinin girdiği URL’yi doğrular; sağlayıcının gizli medya adresini çözmez, erişim hakkı vermez ve karşı sunucunun CORS politikasını değiştirmez. HLS hostu manifest, parça, anahtar ve altyazı isteklerinde uygun CORS yanıtı vermelidir.

### WebVTT altyazıları

1. Bölümde kaynak satırını açın.
2. **Altyazı Ekle** düğmesini kullanın.
3. Etiket ve dil kodunu girin.
4. **Dosya Seç** ile Ortam Kütüphanesi’ndeki `.vtt` dosyasını seçin veya yükleyin.
5. Gerekirse yalnız bir izi varsayılan yapın.

Uzak altyazı URL’si elle girilemez. Core gerçek WordPress attachment kimliğini, `.vtt` uzantısını, `text/vtt` MIME türünü ve isteğe bağlı UTF-8 BOM sonrasında `WEBVTT` imzasını birlikte doğrular.

WebVTT zaman satırındaki `line:0` veya cue metninin başındaki `{\an8}` işareti üst-orta altyazı olarak işlenir. İşaret ziyaretçiye metin olarak gösterilmez; aynı anda çalışan normal cue’lar alt bölgede kalır.

## Yerleşik video oynatıcı

### Temel kontroller

- Oynat/duraklat ve büyük merkezi oynatma düğmesi
- Ayarlanabilir geri/ileri sarma
- Zaman çizgisi ve tamponlanan alan
- Ses kapatma ve ses düzeyi
- Geçen/toplam süre
- Sezon/bölüm çekmecesi
- Ayarlar ve tam ekran
- Hata halinde sonraki kaynağı deneme

Pencere görünümünde kontroller kullanıcı etkileşiminde görünür. Tam ekranda ayar veya bölüm paneli açık değilse yaklaşık üç saniyelik hareketsizlikten sonra gizlenir.

### Oynatıcı tercihleri

- Görüntü oranı: varsayılan, 4:3, 16:9
- Hız: 0.5×, 0.75×, 1×, 1.05×, 1.10×, 1.15×, 1.20×, 1.25×, 1.5×, 2×
- HLS kalite ve alternatif ses parçası
- 5–30 saniye geri/ileri aralığı
- Sayı tuşlarıyla yüzdeye atlama
- Intro/ending otomatik atlama
- Otomatik sonraki bölüm ve otomatik tam ekran
- Altyazı aç/kapat, parça, 18–72 px boyut, konum, renk, arka plan, yazı tipi, gölge ve kalınlık
- Hollywood, Film Noir, Blockbuster, Old Film, VHS, Romance, Anime, Comic, Cartoon, Warm ve High Contrast video filtreleri

Oynatıcı tercihleri ilgili tarayıcıda saklanır. Altyazı boyutu pencere görünümünde oynatıcı alanına göre otomatik küçültülür; tam ekranda seçilen değer uygulanır.

### Klavye kısayolları

| Tuş | İşlem |
|---|---|
| `Space` veya `K` | Oynat/duraklat |
| `←` / `→` | Ayarlanan süre kadar geri/ileri |
| `M` | Sesi kapat/aç |
| `F` | Tam ekran |
| `C` | Altyazıyı aç/kapat |
| `0`–`9` | Etkinse videonun yüzdelik konumuna git |
| `Escape` | Açık ayar veya bölüm panelini kapat |

Videoya çift tıklamak da tam ekranı değiştirebilir.

### HLS

Tema `hls.js 1.6.16` dosyasını yerel paketler; çalışma zamanında CDN’den indirme yapmaz. Uygun Safari benzeri tarayıcılarda yerel HLS yolu kullanılabilir. Kalite ve alternatif ses seçenekleri manifestte bulunduğunda açılır.

### Global MP4 intro

`Animeler > Video ve Veri Ayarları` ekranında **Video introsunu etkinleştir** seçeneğini açıp doğrudan HTTPS `.mp4` adresi girin. URL aynı site/izinli host kurallarından geçmelidir.

- Native MP4/WebM, HLS ve çözümlenmiş premium-native kaynaklardan önce oynar.
- Genel iframe kaynaklarına uygulanmaz.
- Aynı izleme sayfası oturumunda bir kez oynar; kaynak değişiminde tekrarlanmaz.
- Yüklenemezse ana bölüme geçilir.
- Sonlu VOD’da intro ve bölüm birleşik görünür zaman çizgisi kullanabilir.
- Canlı HLS için sabit toplam süre ve birleşik seek varsayılmaz.
- İlerleme ve WebVTT zamanı yalnız bölüm videosuna göre tutulur; altyazıya intro offset’i eklenmez.

Global MP4 intro ile bölümdeki **Intro Bitişi (sn)** aynı özellik değildir. İlki ayrı bir video, ikincisi bölüm videosundaki opening atlama işaretidir.

### İlerleme ve otomatik sonraki

Native oynatıcı yaklaşık 12 saniyede bir, sayfadan ayrılırken, kaynak değişirken ve video bittiğinde ilerlemeyi kaydeder. Uygun eski konum metadata yüklendiğinde geri getirilir; tamamlanan bölüm izlendi olarak işaretlenebilir.

Genel çapraz kaynak iframe içinde gerçek video zamanı ve bitiş olayı okunamadığından ayrıntılı ilerleme, filtre, özel altyazı ve güvenilir otomatik sonraki davranışı garanti edilmez.

## Kullanıcı hesapları ve kütüphane

Desteklenen veriler:

- Favoriler
- Daha Sonra İzle
- İzlenen bölümler
- İzleme geçmişi
- Bölüm ilerlemesi
- Anime puanları

Misafir verisi `localStorage` içinde tutulur. Giriş sonrasında favoriler, izleme listesi, izlenenler ve ilerleme hesapla birleştirilir; aynı bölümde daha yeni ilerleme korunur. Yerel geçmiş ve misafir puanları mevcut birleştirme uç noktasıyla hesaba aktarılmaz.

### Profil sayfası

`/profil/` sayfası misafirde yerel profil, giriş yapan kullanıcıda hesap profili olarak çalışır.

- Favoriler, Daha Sonra İzle, İzlenenler ve Geçmiş sekmeleri
- Liste sayaçları ve yalnız açık listeyi temizleme
- Son onaylanmış yorumlar
- Yerel kütüphane/izleme verisini temizleme; bu işlem `nva-library-v1` kaydını sıfırlar, koyu/açık görünüm ve oynatıcı tercihlerini korur
- Gizlilik politikası bağlantısı
- Görünen ad, e-posta, biyografi ve parola güncelleme

Kullanıcı adı değiştirilemez. E-posta veya parola değişikliğinde mevcut parola gerekir; yeni parola en az 12 karakter olmalıdır.

### Giriş ve kayıt

Tema sayfadan ayrılmadan açılan giriş/kayıt pencereleri sunar. Kayıt, WordPress’te **Herkes kayıt olabilir** açıkken ve tek site kurulumunda kullanılabilir. Kayıtta en az 12 karakter parola, eşleşen doğrulama alanı ve görünmez honeypot bulunur. Abone düzeyindeki kullanıcıların ön yüzde WordPress yönetim çubuğu gizlenir.

## Yorum, iletişim ve gizlilik

- Tema WordPress’in yerel iç içe yorum sistemini ve standart `comments_template()` entegrasyonunu kullanır.
- wpDiscuz benzeri eklentiler bu standart noktaya bağlanabilir; gerçek wpDiscuz çalışma zamanı ayrıca doğrulanmalıdır.
- Tema `/iletisim/` sayfasını, Core `/eklenti-gizlilik-politikasi/` sayfasını hazırlar.
- İletişim formu ad, e-posta, konu, mesaj ve veri saklama onayı ister.
- İletişim mesajı e-posta göndermez; REST ve ön yüze kapalı WordPress kaydı olarak saklanır.
- Yalnız yöneticiler **İletişim Mesajları** ekranından kaydı görüntüleyebilir ve WordPress çöp kutusu/kalıcı silme işlemlerini kullanabilir.
- Yönetim panelinde mesaj yanıtlama arayüzü yoktur.
- İletişim kayıtları WordPress Kişisel Verileri Dışa Aktar/Sil araçlarına bağlıdır.

`hCaptcha for WP` ayrıca kurulu ve yapılandırılmışsa giriş, kayıt ve iletişim formuna koşullu olarak bağlanır. Eklenti yoksa boş alan ya da bağımlılık hatası gösterilmez. Gerçek Site Key/Secret Key ile uçtan uca challenge akışı bu teslimde doğrulanmamıştır.

## Tema Özelleştirici

`Görünüm > Özelleştir > Namevt Anime Ayarları` altında:

### Renkler ve Görünüm

- Varsayılan koyu, açık veya sistem görünümü
- Vurgu ve hover rengi
- Koyu/açık arka plan, yüzey, kart, metin, başlık, soluk metin ve border renkleri
- Varsayılan kapak görseli
- WordPress Site Kimliği üzerinden özel logo ve site simgesi

### Ana Sayfa

- Hero kaynağı, manuel kimlikler ve 1–10 slayt sayısı
- Bölüm sırası ve her bölümü açma/kapatma
- Uygun sıralarda manuel anime kimlikleri
- Ana sayfa ve arşiv kart sayıları

### İzleme Sayfası

- Ortak oynatıcı başlangıç görseli
- Otomatik sonraki varsayılanı
- Işıkları kapat düğmesi
- İzlendi düğmesi
- Kaynak hata bildirimi

Tam ekran düğmesi oynatıcıda bulunur; bunu açıp kapatan ayrı bir Özelleştirici ayarı yoktur.

### Footer

- Açıklama
- Instagram, YouTube, Discord ve X bağlantıları
- `{year}` değerini geçerli yıla çeviren telif satırı
- `Görünüm > Bileşenler` altında üç footer sütunu

## Video ve veri ayarları

`Animeler > Video ve Veri Ayarları` yalnız yönetici yetkisiyle açılır:

- İzin verilen video alan adları
- Aynı sitedeki yerel medyaya izin
- Global intro aç/kapat ve MP4 URL’si
- Kaynak hata bildirim e-postası
- Hesap geçmişi sınırı: 20–500
- Premium Sunucu desteği
- Chrome, Firefox ve Opera eklenti bağlantıları

Kaynak hata formu yapılandırılan adrese `wp_mail()` gönderir; gerçek SMTP teslimatı ayrıca sınanmalıdır.

## Demo içerik

`Animeler > Demo İçerik > Demo İçeriği Oluştur` işlemi yönetici isteğiyle bir kez:

- 6 özgün anime
- Her anime için 1 sezon
- Toplam 24 bölüm
- Bölüm başına 2 HTTPS demo kaynağı
- Örnek tür, durum, dil, ses ve platform terimleri
- Eksikse profil sayfası

oluşturur. Lisanslı anime görseli kopyalamaz, yinelenen içe aktarmayı kilitler ve demo içeriğini otomatik silmez.

## SEO, performans ve responsive davranış

- Desteklenen harici SEO eklentisi yoksa Open Graph ve Twitter Card etiketleri üretir.
- Anime için `TVSeries`, bölüm için `TVEpisode` JSON-LD verisi oluşturabilir.
- Parolalı içerikte sosyal meta ve şema verisi üretilmez.
- WordPress responsive görselleri, özel görsel boyutları ve tembel yükleme kullanılır.
- Sayfaya özgü JavaScript yüklenir; `hls.js` yalnız gerektiğinde eklenir.
- 1080 px altında header mobil çekmeceye, 960 px altında arşiv filtreleri mobil panele dönüşür.
- 1240 px altında izleme sayfası dikey düzene geçer; 760 px altında mobil alt menü ve kompakt oynatıcı görünür.

## İsteğe bağlı Premium Sunucu tarayıcı eklentisi

Tarayıcı eklentisi normal tema kullanımı için zorunlu değildir. Anime arşivi, profil, doğrudan MP4/WebM, normal HLS, güvenli iframe, yorum ve iletişim özellikleri eklentisiz çalışır.

Eklenti yalnız yönetici Premium Sunucu desteğini açtığında ve desteklenen, kullanım yetkisi bulunan sağlayıcı sayfasının yerleşik oynatıcı için doğrudan akışa dönüştürülmesi gerektiğinde devreye girer.

- Chrome/Firefox/genel paketler Dailymotion ve tanımlı DoodStream alan adı ailesini destekler.
- Opera paketi yalnız Dailymotion yolunu içerir.
- Sayfa içerik betiği yalnız `https://anime.namevt.com/*` üzerinde çalışır.
- Dinamik medya hostu gerekiyorsa Chrome/Firefox’ta yalnız açık kullanıcı tıklamasıyla tam ilgili köken için izin istenir; kalıcı tüm-siteler izni alınmaz.
- CAPTCHA veya bot kontrolü çözülmez ve erişim hakkı aşılmaz.
- Filemoon, VOE ve diğer sağlayıcılar genel amaçlı çözümlenmez.

Yalnız yayınlama hakkınız ve sağlayıcı izniniz bulunan içerikte kullanın.

## Güvenlik sınırları

- Yönetim kayıtları nonce, yetki, autosave ve revision kontrolleriyle korunur.
- Harici doğrudan medya/HLS kaynaklarında HTTPS, tam host/alt host eşleşmesi ve desteklenen medya uzantısı aranır; embed kaynaklarında uzantı şartı yoktur, Premium sağlayıcılar sabit sağlayıcı alan adı ve alt alan adı listesiyle algılanır.
- Kullanıcı bilgisi ve IP-literal özel ağ hedefi taşıyan medya URL’leri reddedilir. 1.4.2 genel medya doğrulayıcısı, izinli bir hostu yalnız standart dışı port kullandığı için ayrıca reddetmez; böyle bir sınır gerekiyorsa ters proxy/CDN ve sunucu politikasıyla uygulanmalıdır.
- Embed çıktısı filtrelenmiş, lazy ve sandbox’lı iframe kullanır; HTML üretirken uzak oEmbed keşfi yapılmaz.
- WebVTT yalnız doğrulanmış WordPress attachment kaydı üzerinden gösterilir.
- Parolalı, taslak, özel veya geçersiz üst ilişkiye bağlı içerik REST, arama, feed, oEmbed, yorum, medya keşfi, sitemap ve kullanıcı kütüphanesi yüzeylerinde kapalı tutulur.

Önceden bilinen herkese açık `wp-content/uploads` dosya URL’sinin baytlarını WordPress hook’ları tek başına gizleyemez. Gerçek özel medya için kimlik doğrulayan proxy, korumalı nesne depolama veya eşdeğer CDN politikası gerekir.

## Bakım ve sorun giderme

- Bölüm adresleri 404: `Ayarlar > Kalıcı Bağlantılar > Değişiklikleri Kaydet`.
- HLS açılmıyor: HTTPS, izin listesi, `.m3u8` yolu, CORS, manifest/parça/anahtar isteklerini kontrol edin.
- Altyazı görünmüyor: attachment’ın varlığını, `.vtt`, `text/vtt` ve `WEBVTT` imzasını kontrol edin.
- İframe özellikleri sınırlı: mümkünse sağlayıcının gerçek embed URL’sini kullanın; çapraz kaynak zaman/kalite bilgisi okunamaz.
- İletişim mesajı yok: Core’un etkin, formun nonce/onay/hCaptcha kontrollerinin geçerli olduğunu kontrol edin.
- Puan toplamı bakımı: önce `wp nva ratings reconcile --dry-run`, yedek aldıktan sonra gerekirse `wp nva ratings reconcile` çalıştırın.

## Doğrulama kapsamı ve belgeler

Güncel paketler yerel WordPress 7.0.4 üzerinde PHP 7.4.33 ve 8.3.32 ile kurulmuş ve test edilmiştir. Bununla birlikte canlı 1.4.2 üretim kurulumu, gerçek mağaza imzalı premium oynatım, gerçek hCaptcha anahtarları, gerçek SMTP, Safari/iOS ve üretim CDN/WAF koşulları ayrıca doğrulanmalıdır.

Kaynak deponun kökünde ayrıca `docs/KURULUM.md`, `docs/YONETIM-KULLANIM.md`, `docs/ICERIK-EKLEME.md`, `docs/VIDEO-KAYNAKLARI.md`, `docs/TEST-SONUCLARI.md`, `docs/DOGRULANAMAYANLAR.md` ve `docs/ACIK-KAYNAK-VE-LISANSLAR.md` bulunur. Bu teknik depo belgeleri WordPress tema ZIP’ine tekrar kopyalanmaz; kurulabilir pakette bağımsız kullanım rehberi olarak bu `OZELLIKLER.md` dosyası yer alır.

## Lisans ve atıf

Namevt Anime, GNU GPL v3.0 veya daha yeni bir sürüm altında dağıtılır. Kaynakları değiştirebilir ve yeniden dağıtabilirsiniz; dağıtılan kopyalarda geçerli telif ve lisans bildirimleri korunmalıdır.

Copyright © 2026 **Namevt**. Ayrıntılar için bu klasördeki `LICENSE` ve `NOTICE.md` dosyalarına bakın.
