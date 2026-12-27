# Düğün Organizasyon — Web Sitesi + Yönetim Paneli

Düğün / nişan / özel gün organizasyon firması için tanıtım sitesi. Yaptığınız işlerin
görsellerini kategorilere göre sergiler; müşteri kendi yönetim panelinden görsel yükleyip
silebilir, hizmet ve iletişim bilgilerini düzenleyebilir.

## Özellikler
- **Tek sayfa tanıtım sitesi:** Hero, hizmetler, kategorili galeri (lightbox'lı), hakkımızda, iletişim formu.
- **Kategoriler:** Arka plan & fon, sahne, zemin kaplama, masa dekoru, sandalye, ışık, çiçek, genel.
- **Yönetim paneli (`/admin`):** Görsel yükle/sil (çoklu), hizmet düzenle, gelen mesajlar, tüm site metin ve iletişim ayarları.
- **İletişim formu:** Talepler veritabanına kaydedilir; e-posta (Brevo/SMTP) ayarlanırsa bildirim de gider.
- PHP 8.2 + MySQL 8 + Apache, Docker. Tablolar ilk açılışta otomatik kurulur.

## Teknoloji
- `html/` — site + yönetim paneli (saf PHP, framework yok)
- `database/schema.sql` — tablolar + varsayılan içerik
- `Dockerfile`, `docker-compose.yml` — PHP/Apache + MySQL

## Lokal çalıştırma
```bash
docker compose up --build
```
- Site: http://localhost:3000
- Yönetim: http://localhost:3000/admin  (şifre: `ADMIN_PASSWORD`, en az 10 karakter; ayarlı değilse giriş kapalıdır)

## Coolify ile yayına alma
1. Bu klasörü bir GitHub reposuna gönderin (kendi ayrı reposu — abdurrahmankaya.com'dan bağımsız).
2. Coolify'da **Docker Compose** uygulaması oluşturup bu repoyu bağlayın.
3. Aşağıdaki **Environment Variables**'ı tanımlayın (`.env.example` örnektir):
   - `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_ROOT_PASS`
   - `ADMIN_PASSWORD` — yönetim paneli şifresi
   - `SITE_URL` — alan adınız (örn. `https://alanadiniz.com`)
   - (ops.) `CONTACT_EMAIL`, `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`
4. **Volumes:** `uploads_data` (görseller) ve `db_data` (veritabanı) kalıcı olmalı.
5. Alan adını Coolify'da domaine bağlayın, SSL'i açın.

## Yönetim panelinden yapılabilenler
| Menü | İşlev |
|------|-------|
| Panel | Özet sayılar, son mesajlar |
| Galeri | Kategori seçip çoklu görsel yükleme, başlık, öne çıkar (hero), silme |
| Hizmetler | Hizmet ekle / düzenle / sil |
| Mesajlar | İletişim formundan gelen talepler, okundu/sil |
| Site Ayarları | Firma adı, metinler, telefon, WhatsApp, Instagram, adres, harita, Analytics |

İlk iş: **Site Ayarları**ndan firma adı, telefon, WhatsApp ve Instagram bilgilerini girin;
**Galeri**den iş fotoğraflarını yükleyin.
