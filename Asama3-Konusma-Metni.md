# Aşama 3 sunum konuşma metni

Her slaytın konuşmacı notlarında da aynı metin var. Kendi cümlelerinizle söyleyebilirsiniz.

## Slayt 1 (Figen)

Merhaba, biz Vampir Köylü ekibiyiz. Projenin 3. aşaması, oyunun verilerini JSON dosyalarından MySQL veritabanına taşımaktı. Biz MySQL'in uyumlu çatalı olan MariaDB 11.4.9 kullandık. Bu sunumda göreceğiniz bütün komutları ve çıktıları bugün gerçekten çalıştırarak aldık. Önce ben başlıyorum, sonra Melek, Zeynep Çakmak ve Zeynep Tunç devam edecek.

## Slayt 2 (Figen)

İlk iş sunucuyu başlatıp ona bağlanmaktı. Üstte mariadbd komutuyla sunucuyu 3307 portunda açtık, 'ready for connections' yazısı hazır olduğunu gösteriyor. Altta mysql komutuyla bağlandık: tire h sunucu adresi, büyük P port, tire u kullanıcı. Sürüm 11.4.9, port 3307. Veritabanı sütunu boş çünkü henüz bir veritabanı seçmedik. Bunu yaptık çünkü uygulama sunucuya ağ üzerinden bağlanır, önce ayakta olduğunu kanıtlamak istedik. Test raporumuzda da 3307 kullandığımız için aynı portu seçtik.

## Slayt 3 (Figen)

Soldaki dosyada depolama ayarını mysql yaptık. Bu tek satır sayesinde kontrol ve servis kodlarımız hiç değişmeden MySQL katmanı devreye giriyor, 3. aşamanın ana fikri bu. Sağda kurulum betiğimiz var. Şemayı ve örnek veriyi tek komutla yüklüyor, sonda her tablonun satır sayısını yazıyor: 10 kullanıcı, 4 oyun, 24 oyuncu, 19 faz, 21 eylem, 31 oy ve 64 günlük kaydı. Bu sayılarla yüklemenin eksiksiz olduğunu görüyoruz.

## Slayt 4 (Figen)

Burada kurulumun gerçekten çalıştığına bakıyoruz. Solda SHOW DATABASES: vampir_koylu bizim veritabanımız, diğerleri MariaDB'nin kendi sistem veritabanları. Sağda SHOW TABLES: dokuz tablomuz var. Roller, kullanıcılar, oyunlar, fazlar, oyuncular, eylemler, oylar, oyun günlüğü ve mesajlar.

## Slayt 5 (Figen)

Burada games tablosunun yapısına bakıyoruz. Oda kodu benzersiz, yani aynı koda iki oda açılamaz. Durum, kazanan takım gibi alanlar var. En önemlisi version sütunu: birkaç slayt sonra göreceğimiz eşzamanlılık deneyinde faz geçişini bu sütun koruyor. Şimdi sözü Melek'e veriyorum.

## Slayt 6 (Melek)

Şimdi veriyi sorguluyoruz. Bu, örnek veri dosyasıyla yüklenen kullanıcılar. Türkçe karakterler, yani ç, ş, ğ ve ı bozulmadan görünüyor, yani karakter ayarımız utf8mb4 doğru çalışıyor. Şifre sütununu bilerek seçmedik, onu birkaç slayt sonra ayrı göstereceğiz.

## Slayt 7 (Melek)

Burada ilişkisel veritabanının asıl gücünü gösteriyoruz: tabloları birleştirmek. Soldaki sorgu dört tabloyu birleştirip 1. oyunun oyuncularını ve rollerini listeliyor. Örneğin Figen Arslan bu oyunda vampirdi ve hayatta kaldı. Sağ üstte kazanan takıma göre biten oyunlar: vampirler 2, köylüler 1 oyun kazanmış. Sağ altta en çok kazanan beş oyuncu var. Yönetim panelimizdeki istatistikler bu tür sorgularla hesaplanıyor.

## Slayt 8 (Melek)

Burada veritabanının hatalı veriyi reddettiğini gösteriyoruz. Üç deneme yaptık. Birincisi aynı e-postayla ikinci kullanıcı eklemek, benzersizlik kuralı hata verdi. İkincisi geçersiz bir hesap rolü yazmak, kontrol kuralı hata verdi. Üçüncüsü olmayan bir oyuna oyuncu eklemek, dış anahtar kuralı hata verdi. Sonunda kullanıcı sayısı hâlâ 10. Bunu yaptık çünkü kodda bir hata olsa bile veri bütünlüğünü veritabanının kendisi korusun istiyoruz.

## Slayt 9 (Melek)

Burada şifrelerin nasıl saklandığına bakıyoruz. Tabloda düz şifre yok, sadece bcrypt ile üretilmiş uzun bir özet var, dolar iki y dolar on ile başlayan metin. Uygulama şifreyi kaydederken password_hash ile özetliyor, girişte password_verify ile karşılaştırıyor. Böylece veritabanı ya da yedeği sızsa bile şifreler okunamaz. Sözü Zeynep Çakmak'a veriyorum.

## Slayt 10 (Zeynep Çakmak)

Şimdi testlere bakalım. composer test:mysql komutu bütün testleri gerçek MariaDB sunucusuna karşı çalıştırıyor. Her test kendine geçici bir veritabanı kuruyor ve üretimdeki şema dosyasını yüklüyor. Sonuç: 193 test, 714 doğrulama, hepsi geçti, yalnızca bir test bilerek atlandı, çünkü Windows'ta dosya kimliği denetimi güvenilir değil. Aynı testler JSON depolamada da geçiyor. Yani depolamayı değiştirmek uygulamanın davranışını değiştirmedi.

## Slayt 11 (Zeynep Çakmak)

Sıradaki deney için devam eden bir oyun gerekiyordu. Oyunu elle SQL ile yazmak yerine uygulamanın kendi servislerini kullandık. Betik bir oda kurdu, dört kişi katıldı ve oyun başladı. Oda kodu JLGT9D, oyun numarası 6. Sağdaki çıktı deneyden önceki durumu gösteriyor: oyun devam ediyor, sürüm sıfır ve tek faz var, birinci gece.

## Slayt 12 (Zeynep Çakmak)

Bu, eşzamanlılık gereksinimimizi yani NFR-6'yı ölçen deney. On ayrı süreç aynı anda aynı fazı ilerletmeye çalışıyor. Sonuç her turda aynı: bir süreç fazı ilerletti, dokuzu etkisiz kaldı. Üç turun üçü de başarılı. Deneyden sonra oyunun sürümü 0'dan 3'e, faz sayısı 1'den 4'e çıktı. Bunu sağlayan kural: güncelleme sadece sürüm hâlâ eskisiyse çalışıyor. Böylece aynı faz iki kez ilerleyemiyor.

## Slayt 13 (Zeynep Çakmak)

Son olarak uygulamayı çalıştırıp web üzerinden denedik. Giriş sayfası 200 yani açılıyor. Oturum açmadan yönetim sayfasını istediğimizde 302 ile giriş sayfasına yönlendiriliyoruz. Çerez HttpOnly ve SameSite Lax ayarlı, güvenlik başlıkları da var. Bunu yaptık çünkü uygulamanın MySQL ile gerçekten ayakta olduğunu ve yetkisiz erişimin engellendiğini görmek istedik. Sözü Zeynep Tunç'a veriyorum.

## Slayt 14 (Zeynep Tunç)

Burada MariaDB'nin kendisine bakıyoruz. Solda kısıt sayıları: 15 dış anahtar, 9 birincil anahtar, 7 benzersizlik ve 7 kontrol kuralı. Yani veri bütünlüğü veritabanında. Sağda tüm tabloların InnoDB motorunu kullandığı görünüyor, bu transaction ve dış anahtar için şart. Altta EXPLAIN var: oy tablosunda faz numarasıyla arama yapınca MariaDB indeks kullanıyor, tek satır tarıyor. Oy tekrarını engelleyen benzersiz indeks aynı zamanda bu aramayı da hızlandırıyor.

## Slayt 15 (Zeynep Tunç)

Veri artık dosyada değil sunucuda olduğu için yedeği standart araçla almamız gerekiyor. mysqldump komutuyla bütün veritabanını tek bir SQL dosyasına yazdık. Dosya 25.824 bayt, içinde hem tablo yapıları hem veriler var. Bir şey bozulursa bu dosyadan geri yükleyebiliriz. Geri yükleme komutunu slaytta gösterdik ama çalıştırmadık.

## Slayt 16 (Zeynep Tunç)

Burada MariaDB tarafına neler eklenebileceğini yazdık. Dikkat: bunlar öneri, hiçbirini uygulamadık. Birincisi uygulama şu an root ile bağlanıyor, sadece gereken yetkilere sahip ayrı bir kullanıcı daha güvenli olur. İkincisi giriş denemesi sınırı yok. Üçüncüsü düzenli yedek. Dördüncüsü yük testi ve gerekirse indeks.

## Slayt 17 (Zeynep Tunç)

Docker konusunu açıkça söylemek istiyoruz: bu projede Docker kullanmadık, MariaDB'yi bilgisayardaki WAMP kurulumundan çalıştırdık. Docker'lı demo başka bir projeye ait. Bugün denediğimizde Docker Desktop kapalıydı, çıktıyı da slaytta gösterdik. Sağdaki kurulum dosyası sadece bir taslak, çalıştırmadık. Çalıştırırsak konteyneri ve içindeki MariaDB'yi görebiliriz. Sözü Figen'e veriyorum.

## Slayt 18 (Figen)

Şimdi yapay zekâyla çalışmamızı anlatacağım. Yapay zekâ bir öneri verdi, biz değerlendirip uyguladık. Birinci öneri: kurulum betiği sormadan veritabanını siliyordu. Soldaki çıktıda eski hâl var. Ortada yeni hâl: önce kaç kullanıcı ve oyun silineceğini yazıyor, 'evet' yazılmazsa vazgeçiyor ve hiçbir şey silinmiyor. Sağda ise betikten çalıştırırken takılmasın diye eklediğimiz tire tire evet seçeneği.

## Slayt 19 (Figen)

İkinci öneri: eşzamanlılık deneyini on yerine elli süreçle denemek. Çünkü on süreç az olabilir diye düşündük. Sonuç değişmedi: her turda bir süreç fazı ilerletti, kırk dokuzu etkisiz kaldı. İki turun ikisi de başarılı. Sınırımızı da söylüyoruz: deney tek bilgisayarda ve sadece MariaDB'de yapıldı, bu gerçek bir yük testi değil.

## Slayt 20 (Figen)

Burada yapay zekânın yanıldığı yerler var. Soldaki gerçek fark çıktısına bakın: yapılandırma dosyasında en az oyuncu sayısı 3 olarak kalmıştı, oysa gereksinimlerimiz 5 ile 12 oyuncu diyor. Düzelttik. Varsayılan depolama da JSON'du, teslim için MySQL yaptık. Ayrıca ilk oyun botu oylama alanlarını yanlış varsaymıştı, durum verisine bakarak düzelttik. Oylama sonucu sıralanırken de bir hata çıkmıştı, testler yakaladı. Yani yapay zekânın çıktısını doğrudan kabul etmedik, testlerle ve gereksinimlerle kontrol ettik.

## Slayt 21 (Figen)

Son slaytta yapay zekânın önerip henüz uygulamadığımız şeyler var: yetkisi kısıtlı veritabanı kullanıcısı, örnek şifrelerin değiştirilmesi, giriş denemesi sınırı, kod kapsama ve yük testi, bir de satır sonu ayarı. Bunları bilerek eksik olarak yazdık. Dinlediğiniz için teşekkürler, sorularınızı alabiliriz.
