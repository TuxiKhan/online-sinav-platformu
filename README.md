# Basit Online Sınav Platformu

PHP 8.2, MySQL, saf CSS ve JavaScript ile hazırlanmış iki öğrenci, iki öğretmen ve iki sınavlık örnek uygulamadır.

## Özellikler

- Her sınavda beş adet, dört şıklı soru ve 8 dakika süre bulunur.
- Matematik ve sosyal bilgiler sınavlarında her doğru cevap 20 puandır.
- Öğrenci yalnızca kendisine atanan sınava girebilir ve yalnızca kendi sonucunu görebilir.
- Öğretmen yalnızca sorumlu olduğu sınavın öğrenci sonucunu ve cevaplarını görebilir.
- Bir öğrenci aynı sınava yalnızca bir kez girebilir.
- Cevaplar seçildiğinde sunucuya otomatik kaydedilir.
- Sınav sırasında doğru cevaplar tarayıcıdaki HTML veya JavaScript verisine gönderilmez.
- Sınav bitince öğrenciye puanı, doğru/yanlış/boş sayıları, işaretlediği cevaplar ve doğru cevaplar gösterilir.
- Öğrenci erken bitirebilir; süre dolarsa açık sayfa sınavı otomatik gönderir.
- Tarayıcı kapalıyken süre dolarsa deneme, sonraki yetkili öğrenci/öğretmen isteğinde otomatik tamamlanır ve puanlanır. Süre dolduktan sonra ulaşan cevaplar kabul edilmez.

## Kurulum (XAMPP)

1. Proje klasörünü `C:\xampp\htdocs\online_sinav` konumuna kopyalayın.
2. XAMPP Control Panel üzerinden **Apache** ve **MySQL** servislerini başlatın.
3. `http://localhost/phpmyadmin` adresini açın.
4. phpMyAdmin ana sayfasında **İçe Aktar / Import** bölümünden proje kökündeki `database.sql` dosyasını seçip çalıştırın. Dosya `online_sinav` veritabanını ve bütün tabloları kendisi oluşturur.
5. XAMPP varsayılanından farklı bir MySQL kullanıcısı kullanıyorsanız `config.php` içindeki bağlantı bilgilerini değiştirin. Hazır yapılandırma:
   - Sunucu: `127.0.0.1`
   - Bağlantı noktası: `3306`
   - Veritabanı: `online_sinav`
   - Kullanıcı: `root`
   - Parola: boş
6. `http://localhost/online_sinav/` adresini açın.

> **Önemli:** `database.sql` dosyasını yeniden içe aktarmak uygulamanın tablolarını silip yeniden oluşturur ve mevcut sınav/sonuç kayıtlarını sıfırlar.

## Demo hesapları

| Rol | Görünen ad | Kullanıcı adı | Parola | Atama |
|---|---|---|---|---|
| Öğretmen | nesibe aydın | `nesibe_aydın` | `nesibe123` | Matematik sınavı |
| Öğretmen | ali fuat başgil | `ali_fuat_başgil` | `fuat123` | Sosyal bilgiler sınavı |
| Öğrenci | Ruhi Subaşı | `Ruhi_Subaşı` | `ruhi123` | Yalnızca matematik sınavı |
| Öğrenci | Kaan Bilgeç | `Kaan_Bİlgeç` | `kaan123` | Yalnızca sosyal bilgiler sınavı |

Kullanıcı adlarında Türkçe karakterler ve verilen büyük/küçük harfler korunmuştur. Veritabanı karakter kümesi `utf8mb4_turkish_ci` olduğundan girişte kullanıcı adı büyük/küçük harfe duyarlı değildir; parola doğrulaması ise büyük/küçük harfe duyarlıdır.

## Kullanım

### Öğrenci

1. Öğrenci hesabıyla giriş yapın.
2. Panelde **Sınavı başlat** düğmesine basın. Bu işlem 8 dakikalık sunucu süresini başlatır.
3. Beş sorudan istediklerinizi işaretleyin. Her seçim ayrıca sunucuya kaydedilir.
4. Erken bitirmek için **Sınavı Bitir** düğmesine basıp onaylayın. Boş soru varsa onay penceresinde belirtilir.
5. Sonuç sayfasında puanı ve her sorunun doğru/işaretlenmiş cevabını inceleyin.

### Öğretmen

1. Öğretmen hesabıyla giriş yapın.
2. Sorumlu olunan sınavın öğrenci durumunu panelde görüntüleyin.
3. Tamamlanan sınav için **Cevapları incele** düğmesiyle puanı, öğrencinin seçimlerini ve doğru cevapları görüntüleyin.

## Üç temel güvenlik/ kontrol mekanizması

### 1. Zamanlayıcı kontrolü

`attempts.started_at` ve `attempts.ends_at` değerleri sunucunun Unix zaman damgalarıdır. Öğrenci sınava ilk başladığında oluşturulur; sayfa yenilendiğinde değişmez. JavaScript sayacı yalnızca görüntüleme içindir. Cevap kaydetme ve sınav bitirme işlemleri PHP tarafında bitiş zamanını yeniden denetler. Süresi geçen istekteki yeni cevaplar kaydedilmez.

### 2. Oturum ve yetki güvenliği

- Parolaların düz metni yerine `password_hash` ile oluşturulmuş bcrypt karmaları saklanır.
- PDO hazırlanmış sorguları SQL enjeksiyonuna karşı kullanılır.
- Oturum çerezleri `HttpOnly`, `SameSite=Strict`; HTTPS varsa `Secure` özelliklidir.
- Girişte oturum kimliği yeniden üretilir ve bütün POST işlemlerinde CSRF belirteci doğrulanır.
- Rol, kullanıcıdan gelen bir form/URL değeriyle belirlenmez; her istekte veritabanındaki kullanıcı kaydından alınır.
- Sınav denemesi sorgularında öğrenci kimliği veya sınavın öğretmen kimliği zorunlu koşuldur.

### 3. Otomatik puanlama

Bitirme işlemi veritabanı işlemi (transaction) ve satır kilidiyle yapılır. Her sınavın doğru seçenekleri sunucuda karşılaştırılır. Beş soruda her doğru `100 / 5 = 20` puan üretir. Yanlış, boş ve toplam puan `attempts` tablosuna kaydedilir; sonuç tekrar açıldığında aynı kayıt gösterilir.

## Dosya yapısı

- `index.php`: Sayfalar ve form işlemleri
- `api.php`: Otomatik cevap kaydı ve sunucuyla süre eşitleme
- `includes/exam_service.php`: Sınav, cevap, süre ve puanlama iş kuralları
- `includes/auth.php`: Oturum ve rol denetimleri
- `assets/js/exam.js`: Sayaç ve otomatik kayıt arayüzü
- `assets/css/style.css`: Mobil uyumlu arayüz
- `views/`: Öğrenci/öğretmen ekranları
- `database.sql`: Veritabanı şeması, iki sınavın içeriği ve dört hazır hesap

## Gerçek kullanıma alma notu

Bu proje istenildiği gibi yerel bir okul demosudur. İnternete açılacak gerçek bir sistemde HTTPS zorunlu tutulmalı, güçlü ve kullanıcıya özel parolalar kullanılmalı, MySQL `root`/boş parola yerine sınırlı yetkili bir veritabanı kullanıcısı oluşturulmalı ve giriş denemelerine oran sınırı eklenmelidir.
