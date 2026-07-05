# Multi-Tenant Authentication — Laravel 12

Master DB + per-tenant DB (IBM / HCL / Infosys) architecture with Laravel Sanctum token-based login.

The full detailed step-by-step guide (with complete code for every file) is in
**`laravel12-multitenant-auth-guide.md`**. This README is just for quick setup/run instructions.

---

## Requirements

- PHP >= 8.2
- Composer
- MySQL >= 8.0
- Laravel 12

---

## Setup Instructions

### 1. Clone / create project & install dependencies

```bash
composer install
composer require laravel/sanctum
php artisan install:api
```

### 2. Environment file

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env`:

```env
DB_CONNECTION=master

MASTER_DB_HOST=127.0.0.1
MASTER_DB_PORT=3306
MASTER_DB_DATABASE=master_db
MASTER_DB_USERNAME=root
MASTER_DB_PASSWORD=
```

### 3. Create the 4 databases

```sql
CREATE DATABASE master_db;
CREATE DATABASE ibm_db;
CREATE DATABASE hcl_db;
CREATE DATABASE infosys_db;
```

### 4. Run master migrations (creates the `clients` table)

```bash
php artisan migrate
```

### 5. Seed tenant/client records into the master DB

```bash
php artisan db:seed --class=ClientSeeder
```

> This inserts the IBM / HCL / INFY DB connection details into the `clients` table.
> Update your actual DB host/user/password in `database/seeders/ClientSeeder.php`.

### 6. Create tables inside each tenant database

```bash
php artisan tenants:migrate
```

> This custom command creates the `users` and `personal_access_tokens` tables inside each
> tenant DB (ibm_db, hcl_db, infosys_db).

### 7. Seed sample users into each tenant database

```bash
php artisan tenants:seed-users
```

Creates:

| Client Code | Email                | Password   |
|-------------|-----------------------|------------|
| IBM         | ibmuser@gmail.com     | password   |
| HCL         | hcluser@gmail.com     | password   |
| INFY        | infyuser@gmail.com    | password   |

### 8. Clear cache & run the server

```bash
php artisan optimize:clear
php artisan serve
```

The app will run at: `http://127.0.0.1:8000`

---

## API Endpoints

| Method | Endpoint       | Auth required | Headers                                   | Body                                          |
|--------|----------------|----------------|--------------------------------------------|------------------------------------------------|
| POST   | `/api/login`   | No             | `Content-Type: application/json`           | `client_code`, `email`, `password`             |
| GET    | `/api/me`      | Yes (Sanctum)  | `Authorization: Bearer <token>`, `X-Client-Code` | —                                        |
| POST   | `/api/logout`  | Yes (Sanctum)  | `Authorization: Bearer <token>`, `X-Client-Code` | —                                        |

### Example — Login

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"client_code":"IBM","email":"ibmuser@gmail.com","password":"password"}'
```

### Example — Authenticated request

```bash
curl -X GET http://127.0.0.1:8000/api/me \
  -H "Authorization: Bearer <token>" \
  -H "X-Client-Code: IBM"
```

### Example — Logout

```bash
curl -X POST http://127.0.0.1:8000/api/logout \
  -H "Authorization: Bearer <token>" \
  -H "X-Client-Code: IBM"
```

---

## How Tenant Resolution Works

1. The `/api/login` request comes with `client_code` + `email` + `password`.
2. `TenantService::configure($client_code)` looks up that tenant's DB details
   (host/port/db/user/password) from the master DB's `clients` table and configures the
   `tenant` connection at runtime.
3. The user is authenticated through the `tenant` connection.
4. A Sanctum token is generated, which is also saved into **that same tenant DB's**
   `personal_access_tokens` table.
5. Every protected request must include the `X-Client-Code` header — because to verify
   the token, Laravel first needs to set up the same tenant connection again
   (the `EnsureTenantConnection` middleware does this automatically).

---

## Common Issues

**Error: `Database hosts array is empty. (Connection: tenant...)`**
→ This means the `tenant.connection` middleware isn't running before `auth:sanctum`.
Fix: in `bootstrap/app.php`, put `EnsureTenantConnection::class` first in the
`$middleware->priority([...])` list (see Step 16 of the guide file), then run:

```bash
php artisan optimize:clear
```

**Error: `X-Client-Code header is required`**
→ You forgot to send the `X-Client-Code` header when calling a protected route.

**Error: `Invalid client code`**
→ The `client_code` value doesn't exactly match what's in the `clients` table
(case: `IBM`, `HCL`, `INFY`).

---

## Project Structure (key files)

```
app/
  Console/Commands/
    MigrateTenants.php        # tenants:migrate
    SeedTenantUsers.php       # tenants:seed-users
  Http/
    Controllers/Api/AuthController.php
    Middleware/EnsureTenantConnection.php
  Models/
    Client.php                # master connection
    User.php                  # tenant connection
    PersonalAccessToken.php   # tenant connection
  Services/
    TenantService.php         # dynamic DB switching logic
database/
  migrations/..._create_clients_table.php
  seeders/ClientSeeder.php
routes/api.php
bootstrap/app.php              # middleware alias + priority
```