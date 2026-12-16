# Vampir Köylü – Güvenlik Kontrol Listesi

Tarih: 2026-12-15 · Kapsam: Aşama 3 (MySQL/MariaDB ile çalışan ürün)

Her madde için kodda nerede uygulandığı ve nasıl doğrulandığı yazılmıştır. Durum sütunu: **Var** (uygulandı ve test edildi), **Kısmen** (uygulandı, sınırı var), **Yok** (yapılmadı; bölüm 3'te açıklandı).

## 1. Kontrol listesi

| # | Konu | Durum | Uygulama (kod) | Nasıl doğrulandı |
| --- | --- | --- | --- | --- |
| 1 | SQL enjeksiyonu: kullanıcı verisi SQL metnine eklenmez | Var | Tüm sorgular PDO hazırlıklı ifadesi (`?`); `PDO::ATTR_EMULATE_PREPARES => false` (`src/Repositories/Pdo/PdoRepositoryFactory.php`) | `RepositoryTest`; kullanıcı adı/arama kutusuna `' OR 1=1 --` yazılarak elle denendi (bölüm 2) |
| 2 | Şifreler düz metin saklanmaz | Var | `password_hash(..., PASSWORD_DEFAULT)` / `password_verify` (`AuthService`); veritabanında yalnızca `password_hash` sütunu vardır | `AuthServiceTest::testRegisterStoresAHashedPassword` |
| 3 | Şifre kuralı | Var | En az 8 karakter, harf ve rakam (`AuthService`) | `AuthServiceTest::testRegisterRejectsInvalidInput` |
| 4 | Yanlış e-posta ve yanlış şifre aynı mesajı verir (hesap sızıntısı yok) | Var | `AuthService::login` | `AuthServiceTest::testLoginRejectsWrongCredentialsWithTheSameMessage` |
| 5 | XSS: ekrana basılan her veri kaçırılır | Var | `$e()` = `htmlspecialchars(ENT_QUOTES, UTF-8)` (`src/Http/View.php`); tüm görünümler bunu kullanır | `HttpTest::testPlayerNamesAreEscaped`, `ChatServiceTest::testHtmlIsStoredAsPlainText`; sohbette `<script>` elle denendi |
| 6 | CSRF: durum değiştiren her istek POST ve belirteçli | Var | `src/Http/Csrf.php` (`hash_equals`); belirteç oturuma bağlı, formlarda gizli alan | `HttpTest::testPostWithoutCsrfTokenIsRejected` |
| 7 | Oturum sabitleme | Var | Girişte ve çıkışta `session_regenerate_id(true)` (`src/Http/Session.php`) | `HttpTest::testSessionIdIsRegeneratedOnLogin` |
| 8 | Oturum çerezi | Var | `HttpOnly`, `SameSite=Lax`; 1800 sn hareketsizlikte oturum kapanır (`oturum_zaman_asimi`) | `Session.php` incelendi; zaman aşımı ayarı `config/config.php` |
| 9 | Yetkilendirme (rota düzeyi) | Var | `auth` / `guest` / `admin` ara katmanları (`config/routes.php`) | `HttpTest::testAdminPagesRequireTheAdminRole` |
| 10 | Yetkilendirme (nesne düzeyi): oyuncu yalnızca üyesi olduğu oyunu görür | Var | Oyun, parça ve durum adreslerinde üyelik denetimi (`GameController`, `GameAwareController`) | `GameStateTest`, `HttpTest` |
| 11 | Yalnızca kurucu: oyun başlatma, rol ayarı, oyuncu atma, oda silme | Var | `LobbyService` kurucu denetimi | `GameStartTest::testOnlyTheHostCanStartTheGame`, `LobbyServiceTest::testOnlyTheHostCanChangeTheRoleSettings` |
| 12 | Rol gizliliği: kimse başkasının rolünü göremez (vampirler birbirini tanımaz) | Var | Tek süzgeç: `GameStateBuilder`; istemciden gelen faz/süre bilgisi yok sayılır | `GameStateTest::testNoRoleLeaksDuringAFullGame` (sızan rol 0), `HttpTest::testStateEndpointReturnsDifferentDataForEachPlayer` |
| 13 | Sunucu kontrollü süre: faz ve süre istemciden alınmaz | Var | `PhaseManager` sunucu saatini kullanır | `HttpTest::testFragmentEndpointReturnsOnlyTheSectionAndIgnoresClientState` |
| 14 | Yarış durumu: aynı faz iki kez ilerlemez | Var | Koşullu `UPDATE games SET version = version + 1 WHERE id = ? AND version = ?` | `PhaseManagerTest` (10 istek) ve gerçek MariaDB'de 10 ayrı süreçle paralel deney (`docs/test-raporu.md` bölüm 5) |
| 15 | Aynı oyuncu bir oylamada ikinci kez oy veremez | Var | `votes` tablosunda `UNIQUE (phase_id, voter_player_id)` + servis denetimi | `VotingTest::testSecondVoteFromTheSamePlayerIsRejected`, `RepositoryTest::testVoteCanBeCastOnlyOncePerVoterAndPhase` |
| 16 | Veri bütünlüğü: dış anahtar ve CHECK kısıtları | Var | `database/schema.sql` | `SeedFileTest`; şema gerçek MariaDB'ye hatasız yüklendi |
| 17 | Sohbet mesajı uzunluğu ve yetkisi (300 karakter; gece kapalı; elenen yazamaz) | Var | `ChatService`; `messages.body VARCHAR(300)` | `ChatServiceTest` (13 test) |
| 18 | Güvenlik başlıkları | Kısmen | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin` (`src/Http/Response.php`) | Yanıt başlıkları incelendi. `Content-Security-Policy` ve HSTS yok |
| 19 | Hata ayrıntısı kullanıcıya gösterilmez | Var | `uygulama.hata_ayrintisi` varsayılan `false` | `HttpTest` (404 ve hata sayfası) |
| 20 | Gizli bilgi repoya girmez | Var | `config/config.local.php` ve `storage/veri/` `.gitignore` içindedir; depoda yalnızca `config.local.example.php` vardır | `git check-ignore config/config.local.php` |
| 21 | JSON depolamada güvenli yazma | Var | Kilit dosyası + geçici dosyaya yaz + `rename` (`JsonTable`) | `JsonTableTest` (8 test) |
| 22 | Giriş denemesi sınırı (brute force) | **Yok** | – | Bölüm 3 |
| 23 | HTTPS / `Secure` çerez | **Yok** | Geliştirme sunucusu HTTP'dir; canlıda HTTPS ve `Secure` çerez açılmalıdır | Bölüm 3 |
| 24 | Veritabanı kullanıcısı en az yetkiyle | **Yok** | Örnek ayar `root` kullanır (yerel geliştirme) | Bölüm 3 |

## 2. Elle yapılan güvenlik denemeleri (2026-12-15)

Uygulama MariaDB 11.4.9 üzerinde çalışırken gerçek HTTP istekleriyle yapıldı (sonuçlar bölüm 4).

## 3. Bilinen eksikler ve riskler

- **Giriş denemesi sınırı yok.** Bir saldırgan şifreleri sınırsız deneyebilir. Çözüm: IP ve hesap başına başarısız deneme sayacı ve bekleme süresi.
- **HTTPS yok.** `php -S` ve XAMPP varsayılanı HTTP'dir. Canlıya alınırsa HTTPS zorunlu olmalı; oturum çerezine `Secure` eklenmeli.
- **Örnek veri şifreleri herkesçe bilinir** (`Admin1234`, `Parola123`). Bu hesaplar yalnızca gösterim içindir; canlıda silinmelidir.
- **Veritabanı kullanıcısı `root`** (yalnızca yerel geliştirme için). Canlıda yalnızca `vampir_koylu` üzerinde yetkili ayrı bir kullanıcı açılmalıdır:
  `CREATE USER 'vk'@'localhost' IDENTIFIED BY '...'; GRANT SELECT, INSERT, UPDATE, DELETE ON vampir_koylu.* TO 'vk'@'localhost';`
- **Bootstrap CDN'den yüklenir** (alt kaynak bütünlüğü `integrity` ile sabitlenmemiştir).
- **Fazı ilerleten, durum isteği atan oyuncudur;** arka plan işi yoktur (güvenlik değil, kullanılabilirlik sınırı).
- Otomatik güvenlik tarayıcısı (OWASP ZAP vb.) ve bağımlılık açığı taraması **çalıştırılmadı**.

## 4. Elle deneme sonuçları

| Deneme | Beklenen | Gerçekleşen |
| --- | --- | --- |
| Girişte `' OR 1=1 --` e-postası | Giriş yapılamaz | HTTP 422, giriş sayfasında kaldı |
| Oyun geçmişi aramasında `' OR 1=1 --` ve `'; DROP TABLE users; --` | Hata yok, tablo durur | HTTP 200, tablolar yerinde |
| Belirteçsiz ve yanlış belirteçli POST (`/oda`) | Reddedilir | HTTP 419 (ikisi de) |
| Oturumsuz `/oyunlarim` ve `/yonetim` | Girişe yönlenir | `/giris` adresine yönlendi |
| Oyuncu hesabıyla `/yonetim` ve `/yonetim/kullanicilar` | Yasak | HTTP 403 (ikisi de) |
| Üye olmayan oyuncu, başkasının oyun sayfası ve `/durum` JSON'u | Erişemez, rol görmez | Sayfa: ana sayfaya yönlendi, "Bu oyunun oyuncusu değilsiniz."; JSON: HTTP 403 |
| Kayıtta ad olarak `<script>alert(1)</script>` | Kaçırılır | Sayfada ham `<script>` yok, `&lt;script&gt;` var |
| Yanıt başlıkları | Başlıklar var | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin`, çerez `HttpOnly; SameSite=Lax` |
| Zayıf şifre (`abc`) ile kayıt | Reddedilir | Kayıt sayfasında kaldı |
| Var olan e-postayla kayıt | Reddedilir | Kayıt sayfasında kaldı |
| Yanlış şifre ve olmayan e-posta | Aynı mesaj | İkisinde de "E-posta veya şifre hatalı." |
