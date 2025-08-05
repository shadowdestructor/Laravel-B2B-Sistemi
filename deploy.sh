#!/bin/bash

# Laravel B2B Admin Panel Deployment Script

echo "🚀 Starting Laravel B2B Admin Panel Deployment..."

# Check if .env file exists
if [ ! -f .env ]; then
    echo "❌ .env file not found. Please create one from .env.example"
    exit 1
fi

# Install PHP dependencies
echo "📦 Installing PHP dependencies..."
composer install --optimize-autoloader --no-dev

# Install Node dependencies
echo "📦 Installing Node dependencies..."
npm install

# Generate application key if not exists
if ! grep -q "APP_KEY=" .env || [ -z "$(grep APP_KEY= .env | cut -d '=' -f2)" ]; then
    echo "🔑 Generating application key..."
    php artisan key:generate
fi

# Run database migrations
echo "🗄️ Running database migrations..."
php artisan migrate --force

# Seed the database
echo "🌱 Seeding database..."
php artisan db:seed --force

# Clear and cache config
echo "⚙️ Optimizing configuration..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Build assets
echo "🎨 Building assets..."
npm run production

# Create storage symlink
echo "🔗 Creating storage symlink..."
php artisan storage:link

# Set proper permissions
echo "🔒 Setting permissions..."
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Clear application cache
echo "🧹 Clearing caches..."
php artisan cache:clear
php artisan view:clear
php artisan config:clear

# Start queue workers (if using supervisor)
echo "⚡ Starting queue workers..."
php artisan queue:restart

echo "✅ Deployment completed successfully!"
echo ""
echo "🌐 Your Laravel B2B Admin Panel is ready!"
echo ""
echo "📋 Default Login Credentials:"
echo "   Super Admin: admin@b2bsystem.com / password"
echo "   Supplier: ahmet@abctedarik.com / password"
echo "   Dealer: fatma@xyzbayi.com / password"
echo ""
echo "🔧 Next Steps:"
echo "   1. Configure your web server (Apache/Nginx)"
echo "   2. Set up SSL certificate"
echo "   3. Configure queue workers with Supervisor"
echo "   4. Set up scheduled tasks (cron jobs)"
echo "   5. Configure backup strategy"
echo ""
echo "📚 Documentation: Check README.md for detailed setup instructions"