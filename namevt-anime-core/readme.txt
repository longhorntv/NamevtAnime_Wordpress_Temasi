=== Namevt Anime Core ===
Contributors: namevt
Tags: anime, video, watchlist, progress, custom post type
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.4.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Namevt Anime temasının taşınabilir içerik ve kullanıcı veri katmanıdır.

== Description ==

Anime, sezon ve bölüm içerik türlerini; sınıflandırmaları; güvenli video kaynaklarını; favori, izleme listesi, izlenenler, puan, geçmiş ve ilerleme verilerini WordPress kullanıcı sistemi üzerinde saklar. Ayrıca tarayıcı eklentisi gizlilik sayfasını ve herkese kapalı iletişim mesajı kayıtlarını yönetir.

İçerik modelleri temadan ayrı tutulduğu için tema değiştirildiğinde kayıtlar kaybolmaz.

Video ve Veri Ayarları ekranından yapılandırılan isteğe bağlı global MP4 intro; yalnız doğrudan HTTPS `.mp4`, aynı site/izin listesi hostları ve Namevt native oynatıcıyla sınırlandırılır. İlerleme ve devam konumu introdan bağımsız olarak bölüm içeriğinin zamanını saklar.

== Installation ==

1. `namevt-anime-core-1.4.2.zip` dosyasını Eklentiler > Yeni Ekle > Eklenti Yükle ekranından yükleyin.
2. Eklentiyi etkinleştirin.
3. Animeler > Video ve Veri Ayarları ekranından izin verilen video alan adlarını ve isteğe bağlı Video introsunu etkinleştir / Intro MP4 URL’si ayarlarını kontrol edin.
4. İsterseniz Animeler > Demo İçerik ekranından özgün yer tutucu verileri oluşturun.
5. Sayfalar altında otomatik oluşturulan NamevtAnime Tarayıcı Eklentisi Gizlilik Politikası sayfasını; tema da etkinse `/iletisim/` sayfasını kontrol edin.

`hCaptcha for WP` zorunlu değildir ve bu pakete dahil edilmez. Ayrı olarak etkinleştirildiğinde Namevt iletişim formu widget'ı yalnız mevcut API algılandığında gösterir ve mesaj kaydından önce sunucu tarafında doğrular.

== Changelog ==

= 1.4.2 =
* Bölüm bağlantıları anime ve sezon bağlamını taşıyan `/izle/{anime}/sezon-{no}/bolum-{no}/` yapısına geçirildi.
* Eski düz bölüm bağlantıları ve türetilmiş embed/yorum/feed yolları kalıcı olarak yeni canonical adrese yönlendirilir.
* Yinelenen veya tutarsız anime, sezon ve bölüm ilişkileri rastgele bir canonical bağlantıya bağlanmadan güvenli biçimde eski düz URL'de kalır.
* Canonical çözümleme; query-var ezme girişimlerine, yanlış attachment parent yollarına ve Multisite istek içi önbellek çakışmalarına karşı sıkılaştırıldı.

= 1.4.1 =
* Doğrudan veya anime/sezon üstünden parolalı içerikler; tekil şablon, REST tekil/koleksiyon/include, arama, feed, oEmbed, yorum, medya, sitemap ve sınıflandırma keşif yüzeylerinde aynı görünürlük sınırına alındı.
* Yerel Medya Kütüphanesi kaynakları; attachment ilişkisi, kapak/arka plan kimliği, video/fragman URL'si, WebVTT kaydı ve içerikteki yerel upload URL'si üzerinden tersine bulunarak yetkisiz REST ve attachment keşfinden çıkarıldı. Dosya baytlarının gerçek gizliliği için korumalı depolama/proxy gerektiği ayrıca belgelenmiştir.
* Yayındaki bir bölümün taslak, özel, silinmiş veya yanlış türde anime/sezon üst ilişkisini anonim ziyaretçiye açması engellendi; REST, HTML, feed, yorum ve kullanıcı kütüphanesi aynı fail-closed politikayı kullanır.
* Puan toplama işlemi kanonik kullanıcı haritası, yarış güvenli kilitler, doğrulanmış aggregate yazımları ve idempotent kullanıcı silme akışıyla sağlamlaştırıldı. `wp nva ratings reconcile --dry-run` ve `wp nva ratings reconcile` komutları mevcut kanonik puanlardan denetim/onarım sağlar.
* Multisite kullanıcı kütüphanesi anahtarları site bazına ayrıldı; ilerleme, geçmiş, favori, izleme ve puan okuma/yazma yolları yayın/parola görünürlüğünü birlikte uygular.
* Giriş, kayıt, iletişim, kaynak bildirimi ve görüntülenme hız sınırları sabit pencereli, bounded, kapsamları ayrılmış ve yarış güvenli hale getirildi.
* Video kaynakları, premium tarayıcı köprüsü ve paket üretim zinciri ek URL, ağ, mesaj korelasyonu ve arşiv bütünlüğü kontrolleriyle sıkılaştırıldı.

= 1.4.0 =
* Tema 1.4.0 ile sürüm eşleşmesi sağlandı.
* İletişim sayfasının açıklaması telif hakları başvurularını kapsayacak biçimde yenilendi; sayfa içindeki gizlilik politikası bağlantıları ve mesaj silme bilgilendirme maddesi kaldırıldı. Zorunlu veri saklama onayı linksiz olarak korunur.

= 1.3.9 =
* Tema 1.3.9 ile sürüm eşleşmesi sağlandı.
* Core etkinleştirme/yükseltme akışı, herkese açık `/eklenti-gizlilik-politikasi/` sayfasını yinelenen kayıt oluşturmadan hazırlar ve yönetici düzenlemelerini korur.
* `/iletisim/` formundan gelen kayıtlar herkese ve REST API'ye kapalı `nva_contact_message` kayıtları olarak yalnız `manage_options` yetkili İletişim Mesajları ekranında listelenir, görüntülenir ve silinebilir. WordPress içinde yanıt gönderme arayüzü eklenmemiştir.
* `hCaptcha for WP` mevcutsa iletişim formu sunucuda doğrulanır; eklenti yoksa form nonce, honeypot, alan doğrulama, tekrar ve hız sınırlarıyla kullanılabilir kalır.
* WordPress kişisel veri dışa aktarma ve silme araçları iletişim mesajlarıyla bütünleştirildi.
* Anime öne çıkarma alanının checkbox'ı yönetim formundaki tam genişlik kuralından ayrılarak normal kontrol boyutuna getirildi.
* Tema tarafındaki varsayılan header marka görseli yenilendi; özel WordPress logosu önceliği korunur.

= 1.3.8 =
* Tema 1.3.8 ile sürüm eşleşmesi sağlandı.
* Anime arka plan görseli meta kaydı yalnız doğrulanmış görsel attachment kimliklerini kabul edecek biçimde sıkılaştırıldı.

= 1.3.7 =
* WebVTT `line:0` ve baştaki `{\an8}` işaretli cue'lar ayrı üst-orta altyazı bölgesinde gösterilir; işaret görünür metinden kaldırılır ve eşzamanlı normal cue'lar alt bölgede korunur.

= 1.3.6 =
* Pencere görünümünde oynatıcı kontrolleri yalnız fare player üzerindeyken, klavye odağında veya geçici dokunma etkileşiminde görünür.
* Kullanıcının tam ekran için seçtiği altyazı boyutu, pencere görünümünde player alanına orantılı olarak küçültülür.
* Anime düzenleme ekranına Kaldığın Yerden Devam Et ve Son Eklenen Bölümler için isteğe bağlı geniş kart görseli eklendi; boşsa mevcut bölüm görseli veya anime kapağı kullanılır.

= 1.3.5 =
* Tema 1.3.5 ile sürüm eşleşmesi sağlandı.
* Kaynak düğmeleri masaüstünde içerik genişliğine göre alt satıra sarılır; araçlar sağdaki dikey sütunda kalır ve 760 piksel altında kaynaklar ikişerli görünür.

= 1.3.4 =
* Tema 1.3.4 ile sürüm eşleşmesi sağlandı.
* Kontrol paneli gizlendiğinde WebVTT altyazısının ekran altına inmesi ve tam ekranda 3 saniyelik hareketsizlikten sonra kontrollerin kapanması desteklendi.

= 1.3.3 =
* Tema 1.3.3 ile sürüm eşleşmesi ve responsive oynatıcı kaynak ızgarası uyumluluğu sağlandı.
* 1.3.2 ile eklenen sıfır uzak oEmbed keşfi ve güvenli iframe üretimi korunur.

= 1.3.2 =
* Bölüm sayfası oluşturulurken genel embed kaynakları için yapılan senkron uzak oEmbed keşfi kaldırıldı; izinli HTTPS embed URL'leri artık doğrudan lazy, sandbox'lı iframe olarak üretilir.
* Bilinen YouTube, Vimeo, Dailymotion ve Streamable URL normalizasyonları korunur.

= 1.3.1 =
* WordPress'in varsayılan medya yükleme akışında MIME listesi boş iletildiğinde geçerli, BOM içerebilen WebVTT dosyalarının yanlışlıkla reddedilmesi düzeltildi.
* Özel MIME kısıtlamaları ile `.vtt`, `text/vtt` ve `WEBVTT` imza doğrulaması korunarak geniş dosya yükleme izni verilmesi önlendi.

= 1.3.0 =
* Gelişmiş oynatıcı ayarları, sezon ve bölüm çekmecesi, video filtreleri, altyazı görünümü ve özelleştirilebilir sarma aralığı eklendi.
* WebVTT altyazıları yalnızca Ortam Kütüphanesi üzerinden doğrulanmış .vtt dosya eki olarak seçilecek biçimde yenilendi; eski URL tabanlı altyazı satırları artık desteklenmez.
* Oynatma hızı seçenekleri 1.05, 1.10, 1.15 ve 1.20 ile genişletildi; 3x seçeneği kaldırıldı.
* Native MP4/WebM, HLS ve çözümlenmiş premium-native kaynaklar için strict HTTPS/allowlist korumalı global MP4 intro, sonlu VOD’da birleşik görünür zaman ve content-local ilerleme/devam akışı eklendi; iframe kapsam dışında bırakıldı, canlı HLS’te sabit birleşik toplam/seek varsayılmadı.
* Zaman çizgisi, buffered alanı ve kontrol metinlerindeki gereksiz DOM güncellemeleri azaltıldı; kaynak değişimi ve intro geçişi temizliği daha düşük işlem yükü için sıkılaştırıldı.
* HLS bağlanmasından sonra Ortam Kütüphanesi WebVTT izleri güvenli biçimde yeniden bağlanarak cue gösterimi korundu.
* Sezon/bölüm sıralaması eksik isteğe bağlı sıra metasında numara yedeği kullanacak, önceki/sonraki bağlantıları sezon sınırını geçecek biçimde sağlamlaştırıldı.

= 1.2.0 =
* Tema 1.2.0 ile sürüm eşleşmesi ve yenilenen izleme, hesap ve ziyaretçi kimlik doğrulama akışları için uyumluluk paketi hazırlandı.
* Premium kaynakların yönetici etiketleri korunurken ziyaretçi çıktılarında sağlayıcıdan bağımsız adlandırma sözleşmesi sürdürüldü.

= 1.1.4 =
* Sağlayıcıya özel kaynak adları yalnız yönetim ekranında korunup ziyaretçi oynatıcısında genel etiketle gösterilmeye başlandı.
* Native oynatıcı ve iframe erişilebilir adlarında sağlayıcı ismi sızıntısı engellendi.

= 1.1.3 =
* Premium kapalıyken Dailymotion sayfa URL’lerinin sessizce elenmesi yerine güvenli iframe geri dönüşü eklendi.
* Premium izin baypası yalnızca premium kaynak türüyle sınırlandırıldı.
* Dailymotion kayıt→okuma→markup zinciri gerçek bölüm save hook testiyle kapsandı.

= 1.1.2 =
* Premium Dailymotion ve DoodStream sağlayıcı doğrulaması tek, güvenli host eşleştiricisinde birleştirildi.
* DoodStream alan adı kapsamı tarayıcı eklentisi manifestiyle eşitlendi.
* Sahte alt/üst alan adlarının ve HTTP premium kaynakların kabul edilmesi engellendi.

= 1.1.0 =
* Namevt kontrollü MP4/WebM ve HLS oynatıcı eklendi.
* HLS kalite, alternatif ses ve altyazı seçimi eklendi.
* Tekrarlanabilir güvenli WebVTT alanları ve kaynak hata durumu geliştirildi.

= 1.0.0 =
* İlk kararlı sürüm.
