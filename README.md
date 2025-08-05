# Laravel B2B Admin Panel System

Modern, çoklu firma (multi-tenant) destekli B2B ticaret platformu. Laravel 8+ framework'ü üzerine inşa edilmiş, enterprise-level özelliklere sahip kapsamlı bir admin paneli sistemi.

## 🚀 Özellikler

### 🏢 Firma Yönetimi

-   Çoklu firma desteği (Tedarikçi, Bayi, Müşteri)
-   Firma bazlı veri izolasyonu
-   Firma durumu yönetimi (Aktif/Pasif/Askıya Alınmış)

### 👥 Kullanıcı & Rol Yönetimi

-   Firma bazlı kullanıcı yönetimi
-   Rol tabanlı erişim kontrolü (RBAC)
-   Çok faktörlü kimlik doğrulama (MFA)
-   Detaylı izin sistemi

### 📦 Ürün Katalog Yönetimi

-   Hiyerarşik kategori yapısı
-   Toplu ürün yükleme (CSV/Excel)
-   Stok ve fiyat yönetimi
-   Gelişmiş arama ve filtreleme

### 📋 Sipariş & Teklif Yönetimi

-   Sipariş oluşturma ve takip
-   Onay/Red süreçleri
-   Teklif talep ve yanıt sistemi
-   Durum bazlı bildirimler

### 💰 Finansal Yönetim

-   Otomatik fatura oluşturma
-   Ödeme takibi
-   Gecikme uyarıları
-   Taksitlendirme desteği

### 🔔 Bildirim & Mesajlaşma

-   Gerçek zamanlı bildirimler
-   Firma arası mesajlaşma
-   E-posta ve SMS entegrasyonu
-   Bildirim geçmişi

### 📊 Raporlama & Dashboard

-   KPI dashboard'u
-   Satış ve finansal raporlar
-   Kullanıcı aktivite logları
-   Excel/PDF export

## 🛠️ Teknoloji Stack'i

-   **Backend**: Laravel 8+
-   **Database**: MySQL 8.0+
-   **Authentication**: Laravel Sanctum + MFA
-   **Frontend**: Livewire + Alpine.js + TailwindCSS
-   **Admin Panel**: Filament Admin Panel
-   **Queue**: Redis + Laravel Horizon
-   **Cache**: Redis
-   **Permissions**: Spatie Laravel Permission
-   **Activity Log**: Spatie Laravel Activity Log

## 📋 Kurulum

### Gereksinimler

-   PHP 8.0+
-   MySQL 8.0+
-   Redis
-   Composer
-   Node.js & NPM

### Kurulum Adımları

1. **Projeyi klonlayın**

```bash
git clone <repository-url>
cd laravel-b2b-admin-panel
```

2. **Bağımlılıkları yükleyin**

```bash
composer install
npm install
```

3. **Ortam dosyasını yapılandırın**

```bash
cp .env.example .env
php artisan key:generate
```

4. **Veritabanı ayarlarını yapın**

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_b2b
DB_USERNAME=root
DB_PASSWORD=
```

5. **Redis ayarlarını yapın**

```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

6. **Veritabanını oluşturun ve migrate edin**

```bash
php artisan migrate
php artisan db:seed
```

7. **Asset'leri derleyin**

```bash
npm run dev
```

8. **Uygulamayı başlatın**

```bash
php artisan serve
```

## 👤 Varsayılan Kullanıcılar

Sistem kurulumu sonrası aşağıdaki kullanıcılar ile giriş yapabilirsiniz:

### Super Admin

-   **Email**: admin@b2bsystem.com
-   **Password**: password
-   **Yetki**: Tüm sistem yönetimi

### Tedarikçi Admin

-   **Email**: ahmet@abctedarik.com
-   **Password**: password
-   **Firma**: ABC Tedarik Ltd.

### Bayi Admin

-   **Email**: fatma@xyzbayi.com
-   **Password**: password
-   **Firma**: XYZ Bayi A.Ş.

## 🔐 Güvenlik Özellikleri

-   **Multi-Tenant Isolation**: Firma bazlı veri izolasyonu
-   **Role-Based Access Control**: Detaylı yetki yönetimi
-   **Two-Factor Authentication**: Google Authenticator desteği
-   **Activity Logging**: Tüm kritik işlemler loglanır
-   **CSRF Protection**: Cross-site request forgery koruması
-   **XSS Prevention**: Cross-site scripting koruması

## 📚 API Dokümantasyonu

### Authentication

Tüm API endpoint'leri Laravel Sanctum ile korunmaktadır.

```bash
# Login
POST /api/login
{
    "email": "user@example.com",
    "password": "password"
}

# Get User Info
GET /api/user
Authorization: Bearer {token}
```

### Companies

```bash
# List Companies (Super Admin only)
GET /api/companies

# Create Company
POST /api/companies
{
    "name": "Company Name",
    "type": "supplier",
    "tax_number": "1234567890",
    "email": "info@company.com"
}
```

### Orders

```bash
# List Orders
GET /api/orders?status=pending

# Create Order
POST /api/orders
{
    "buyer_company_id": 1,
    "items": [
        {
            "product_id": 1,
            "quantity": 5
        }
    ]
}

# Approve Order
POST /api/orders/{id}/approve
```

## 🧪 Testing

```bash
# Unit testleri çalıştır
php artisan test --testsuite=Unit

# Feature testleri çalıştır
php artisan test --testsuite=Feature

# Tüm testleri çalıştır
php artisan test
```

## 📈 Performance

### Caching Strategy

-   **Query Caching**: Sık kullanılan sorgular Redis'te cache'lenir
-   **User Permissions**: Kullanıcı izinleri cache'lenir
-   **Product Catalog**: Ürün kataloğu cache'lenir

### Queue Jobs

-   **Order Processing**: Sipariş işlemleri background'da çalışır
-   **Email Notifications**: E-posta gönderimi queue'da işlenir
-   **Bulk Operations**: Toplu işlemler asenkron çalışır

## 🚀 Deployment

### Production Checklist

-   [ ] Environment variables ayarlandı
-   [ ] Database optimize edildi
-   [ ] Redis yapılandırıldı
-   [ ] Queue worker'lar başlatıldı
-   [ ] SSL sertifikası kuruldu
-   [ ] Backup stratejisi oluşturuldu

### Queue Workers

```bash
# Horizon başlat (production)
php artisan horizon

# Veya manuel queue worker
php artisan queue:work --sleep=3 --tries=3
```

## 🤝 Katkıda Bulunma

1. Fork edin
2. Feature branch oluşturun (`git checkout -b feature/amazing-feature`)
3. Commit edin (`git commit -m 'Add amazing feature'`)
4. Push edin (`git push origin feature/amazing-feature`)
5. Pull Request oluşturun

## 📄 Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Detaylar için [LICENSE](LICENSE) dosyasına bakın.

## 📞 Destek

Herhangi bir sorun veya öneriniz için:

-   Issue açın
-   E-posta gönderin: support@b2bsystem.com

## 🔄 Changelog

### v1.0.0 (2024-01-01)

-   ✨ İlk sürüm yayınlandı
-   🏢 Multi-tenant firma yönetimi
-   👥 Kullanıcı ve rol yönetimi
-   📦 Ürün katalog sistemi
-   📋 Sipariş yönetimi
-   💰 Finansal yönetim
-   🔔 Bildirim sistemi
-   📊 Raporlama dashboard'u
