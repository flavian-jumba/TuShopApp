# TuShop - Laravel Multi-Vendor Marketplace

## Architecture Overview

TuShop is a multi-vendor e-commerce platform built on Laravel 12 with a hierarchical vendor structure:
- **Users** can become **Vendors** (one-to-one via `user_id`)
- **Vendors** own multiple **Shops** (one-to-many)
- **Shops** sell **Products** organized by **Categories**
- **Orders** contain **OrderItems** that reference both products and shops
- **Payments** are linked one-to-one with orders

Key design decision: OrderItems denormalize `shop_id` alongside `product_id` to enable per-shop order processing and reporting without joins.

## Authentication & Authorization

- **Filament-based authentication** for Admins and Vendors via Filament panels
- **Role-based access** via `role` column on users table (admin, vendor, customer)
- **Single source of truth**: `users` table for all authentication
- **Customer auth** will be custom frontend (future phase)
- **NO Breeze, Jetstream, or Sanctum** - do not introduce unless explicitly requested
- Vendors are scoped to their own shops/products only - never expose cross-vendor data

## Development Workflow

### Quick Start
```bash
composer setup      # Install deps, generate key, migrate, build assets
composer dev        # Run server + queue + logs + Vite (uses concurrently)
composer test       # Clear config and run Pest tests
```

**Note**: Queue listener runs in dev mode but queues/jobs are not implemented yet. Avoid creating queue jobs unless explicitly requested.

### Artisan Commands
```bash
php artisan make:model Product -m              # Create model + migration
php artisan migrate                            # Run migrations
php artisan tinker                             # REPL for testing models
php artisan pail --timeout=0                   # Live log streaming
```

### Testing with Pest
- Use Pest (not PHPUnit) for all tests - see [tests/Pest.php](tests/Pest.php)
- Feature tests extend `Tests\TestCase` and use SQLite in-memory database
- RefreshDatabase is commented out by default - uncomment when writing DB tests
- Run specific test: `php artisan test --filter=TestName`

## Code Conventions

### Models ([app/Models/](app/Models/))
- Always define `$fillable` for mass assignment protection
- Use `$casts` for type safety: `'is_active' => 'boolean'`, `'price' => 'decimal:2'`
- Define all Eloquent relationships explicitly (example: [Vendor.php](app/Models/Vendor.php) has `user()` and `shops()`)
- Model naming: singular PascalCase (Product, OrderItem)

### Migrations ([database/migrations/](database/migrations/))
- Use anonymous class syntax: `return new class extends Migration`
- Foreign keys use `foreignId()->constrained()->cascadeOnDelete()`
- Add indexes on commonly queried fields: `->index()` on status, phone, market_name
- Migration naming: `YYYY_MM_DD_HHMMSS_create_table_name_table.php`

### Status Fields
- Orders: `status` (pending/paid/delivered/cancelled) and `payment_status` (unpaid/paid)
- Products/Shops/Vendors: `is_active` or `is_verified` booleans
- Always index status columns for filtering queries

### Vendor Verification
- `vendors.is_verified` is a simple boolean flag (not a workflow)
- Manually controlled by admins via Filament panel
- Only verified vendors can activate shops or sell products
- Do not add approval tables or complex verification workflows

## Project Structure

```
app/Models/          # Eloquent models with relationships
database/migrations/ # Schema definitions (timestamped)
routes/web.php       # Web routes (currently minimal)
resources/views/     # Blade templates (using welcome.blade.php)
resources/js/        # Frontend assets (Vite + Tailwind CSS 4)
tests/Feature/       # Integration tests with Pest
tests/Unit/          # Unit tests with Pest
```

## Frontend Stack

- **Vite 7** for asset compilation ([vite.config.js](vite.config.js))
- **Tailwind CSS 4** via @tailwindcss/vite plugin
- Hot reload configured, ignoring `storage/framework/views`
- Entry points: `resources/css/app.css`, `resources/js/app.js`

## File Uploads & Media

- Use Laravel's default filesystem (`storage/app/public`)
- Public access via `php artisan storage:link`
- **Do NOT assume Spatie Media Library** - it's not installed
- Simple file uploads only - avoid introducing media packages unless requested

## Global Architecture Rules

- **Multi-vendor marketplace**: Vendors MUST only see their own data (shop-scoped)
- **OrderItems are source of truth** for vendor orders and shop-level reporting
- **Never expose cross-vendor data** in queries, views, or APIs
- **Always respect foreign keys** and cascading delete rules
- **Prefer simple, explicit Eloquent relationships** over abstractions
- **No API layer yet** - this is web-only (do not create API routes/controllers)
- **Avoid premature optimization** - keep code straightforward

## Important Notes

- PHP 8.2+ required with strict types enabled in models
- Uses SQLite in-memory for testing (`:memory:` in phpunit.xml)
- Laravel 12 framework - check for breaking changes from v11
- Database uses cascading deletes - be cautious when deleting users/vendors
- Migrations are dated 2026 (future-dated) - run in chronological order
- **Web-only application** - no REST/GraphQL API (do not introduce Sanctum)

## Next Steps for AI Agents

When implementing features:
1. **Filament resources** for admin/vendor panels (preferred approach)
2. Create controllers in `app/Http/Controllers/` for customer-facing features only
3. Add routes to [routes/web.php](routes/web.php) (web routes only, no API routes)
4. Write Pest tests in `tests/Feature/` with RefreshDatabase trait enabled
5. Update models' `$fillable` arrays when adding new fields
6. Create corresponding migrations with proper indexes and foreign keys
7. Always scope vendor queries to their own shops/products
8. Use simple file uploads - no media library packages
