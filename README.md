<p align="center">
  <a href="https://laravel.com" target="_blank">
    <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo">
  </a>
</p>

<p align="center">
  <a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
  <img src="https://img.shields.io/badge/PHP-8.4-blue.svg" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/Laravel-11.x-red.svg" alt="Laravel 11">
  <img src="https://img.shields.io/badge/Livewire-3.x-orange.svg" alt="Livewire 3">
</p>

---

## About Task Manager

**Task Manager** is a real-time collaborative project management application featuring sprints, Kanban boards, role-based access control, full-text search, direct messaging with file attachments, and real-time notifications.

> **Status**: MVP — core features work end-to-end; several enhancements are planned (see [Roadmap](#-roadmap--planned-features)).

---

## ✅ Working Features

| Domain | Features |
| :--- | :--- |
| **Projects** | Create and edit projects with deadlines and role-based access |
| **Sprints** | Create and edit sprints with start and end dates |
| **Tasks** | Create, edit, and delete tasks with priorities, assignees, and sprint assignments |
| **Kanban Board** | Tasks organized by project-specific statuses |
| **Team & Roles** | Add members directly to projects with role-based permissions (`Admin` for project creator, `Member` for added users) |
| **Real-time Messaging** | Direct 1-on-1 conversations with typing indicators, file attachments, and instant message notifications via WebSockets |
| **Task Comments** | Real-time comments on tasks with instant WebSocket updates |
| **Full-text Search** | Instant search across projects and tasks powered by Laravel Scout and Meilisearch |
| **File Attachments** | Direct browser-to-S3 file uploads served via signed temporary URLs |

---

## 🚧 Roadmap / Planned Features

| Feature | Status |
|---------|--------|
| Public project discovery & listing | 🔜 Planned |
| Custom statuses per project (UI) | 🔜 Planned — backend ready (`project_status` pivot with `sort_order`, `color`) |
| Group conversations | 🔜 Planned (schema simplified — only direct conversations implemented) |
| Comment mentions & notifications | 🔜 Planned |
| Team invitations (email + acceptance flow) | 🔜 Planned |
| Email notifications (Mailpit in dev) | 🔜 Planned |
| Task comments UI in modal | 🔜 Partial — backend events exist |

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| **Backend** | Laravel 11, PHP 8.4 |
| **Frontend** | Livewire 3, Alpine.js, Tailwind CSS, Vite |
| **Real-time** | Laravel Reverb (WebSockets), Laravel Echo, Pusher JS |
| **Search** | Laravel Scout + Meilisearch |
| **Queues** | Redis + Laravel Horizon (supervises `chats`, `comments`, `scout`) |
| **Database** | MySQL (production), SQLite (CI) |
| **Storage** | AWS S3 / MinIO (S3-compatible) |
| **Email (dev)** | Mailpit |
| **CI/CD** | GitHub Actions → EC2 (SSH/SCP deploy) |
| **Code Style** | Laravel Pint |
| **Testing** | PHPUnit / Pest |

---

## 🐳 Quick Start with Laravel Sail (No Local PHP/Composer/Node Required)

> Your `.env.example` is already configured for Sail (Docker hostnames: `mysql`, `redis`, `meilisearch`, `mailpit`).

### 1. Clone & Install Dependencies (First Time Only)

Since the repo doesn't include `vendor/`, use Docker to install Composer dependencies:

```bash
# Linux / macOS / WSL
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  laravelsail/php84-composer:latest \
  composer install --ignore-platform-reqs

# Windows (PowerShell)
docker run --rm -v "${PWD}:/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

This uses the official `laravelsail/php84-composer` image (matches your PHP 8.4 requirement).

### 2. Configure Shell Alias (Recommended)

Add to your `~/.bashrc`, `~/.zshrc`, or `~/.config/fish/config.fish`:

```bash
# Bash / Zsh
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'

# Fish
alias sail='sh (test -f sail && echo sail || echo vendor/bin/sail)'
```

Reload your shell: `source ~/.bashrc` (or restart terminal). Now you can run `sail` instead of `./vendor/bin/sail`.

### 3. Environment Setup

```bash
cp .env.example .env
sail artisan key:generate
```

### 4. Start All Services

```bash
sail up -d
```

This starts: `laravel.test` (app + port 8080 for Reverb), `mysql` (port **3307** — note non-standard), `redis` (port **6380**), `meilisearch` (port 7700), `mailpit` (1025/8025), `localstack` (S3-compatible, port 4566).

### 5. Database & Search Index

```bash
sail artisan migrate --seed
sail artisan scout:import "App\Models\Project"
sail artisan scout:import "App\Models\Task"
sail artisan scout:import "App\Models\User"
```

> **Test User**: After seeding, log in with:
> - **Email**: `developer@example.com`
> - **Password**: `password`
>
> This user owns a "Developer Sandbox" project, is admin on all other seeded projects, and has direct conversations with all other users — ready to test every feature immediately.

### 6. Start Queue Workers (Horizon)

```bash
sail artisan horizon
```

Horizon will supervise workers for **`chats`**, **`comments`**, and **`scout`** queues. Access the dashboard at: **http://localhost/horizon**

### 7. Compile Frontend Assets

```bash
sail npm run dev   # development (with HMR)
# or
sail npm run build # production build
```

### 8. Visit the App

Open **http://localhost** in your browser.

---

## ⚙️ Configuration Highlights

### Horizon Queues (Fixed)

`config/horizon.php` now supervises the exact queues your app uses:

```php
'queue' => ['chats', 'comments', 'scout'],
```

| Queue | Consumers |
|-------|-----------|
| `chats` | `MessageNotification`, `MessageSent`, `UserTyping` (Reverb broadcasting) |
| `comments` | `CommentPosted` (task comment broadcasting) |
| `scout` | Meilisearch indexing for Project, Task, User |

Run `sail artisan horizon` — no separate `queue:work` commands needed.

### Meilisearch

- Host: `http://meilisearch:7700` (internal) / `http://localhost:7700` (browser admin UI)
- Indexes: `projects_index`, `tasks_index`, `users_index`
- Queue: `scout` (configured via `SCOUT_QUEUE=scout`)

### Reverb (WebSockets)

- Runs inside the `laravel.test` container on port **8080** (exposed to host via `docker-compose.yml`)
- Public: `localhost:8080` (configure `REVERB_HOST=localhost`, `REVERB_PORT=8080` in `.env`)
- App key/secret: generate via `sail artisan reverb:install` or set manually in `.env`

### S3-Compatible Storage (LocalStack)

LocalStack is included in `docker-compose.yml` (port 4566). Configure:

```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=test
AWS_SECRET_ACCESS_KEY=test
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=local
AWS_ENDPOINT=http://localstack:4566
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_URL=http://localhost:4566/local
```

Create the bucket: `sail artisan tinker --execute="Storage::disk('s3')->makeDirectory('local');"`

---

## 🧪 Testing & Code Quality

```bash
# Run tests (uses dedicated `testing` database)
sail artisan test
# or
sail test

# Check code style (runs in CI)
sail pint --test

# Fix code style locally
sail pint
```

**CI Pipeline** (`.github/workflows/main.yml`):
1. `composer install`
2. `pint --test` (code style)
3. `php artisan migrate` (SQLite in-memory)
4. `php artisan test`
5. `npm ci && npm run build`
6. On push to `master`: deploy to EC2 via SSH/SCP

---

## 📁 Project Structure (Key Directories)

```
app/
├── Enums/              # TaskPriority, AttachmentType
├── Events/             # MessageNotification, MessageSent, UserTyping, CommentPosted
├── Livewire/           # Dashboard, ProjectDetails, ChatManager, TaskModal, etc.
├── Models/             # Project, Task, Sprint, User, Conversation, Message, Comment, Status, Attachment
├── Observers/          # ProjectObserver (reindexes tasks on title change)
├── Policies/           # ProjectPolicy, ConversationPolicy
└── Providers/          # HorizonServiceProvider
config/
├── horizon.php         # Queue supervision (chats, comments, scout)
├── queue.php           # Redis connection + failed job config
├── scout.php           # Meilisearch indexes
└── reverb.php          # WebSocket server config
database/
├── factories/          # TaskFactory, ProjectFactory, SprintFactory, ...
├── migrations/         # Projects, sprints, tasks, statuses, conversations, messages, comments, attachments
└── seeders/            # (Add DatabaseSeeder.php to enable --seed)
resources/views/
├── livewire/components/  # All Livewire component Blade views
└── layouts/app.blade.php
routes/
└── web.php             # Web routes + Reverb broadcasting routes
```

---

## 🚀 Deployment

Your GitHub Actions workflow (`.github/workflows/main.yml`) handles production deployment to EC2:

1. **CI job**: Runs tests, Pint, builds assets, uploads `public/build/` artifact
2. **Deploy job** (on `master` push):
   - Downloads built assets
   - SSH to EC2: `php artisan down`, remove old `public/build`
   - SCP new assets to server
   - `git pull`, `composer install --no-dev --optimize-autoloader`
   - `php artisan migrate --force`
   - `php artisan optimize`
   - `php artisan up`

Required GitHub Secrets: `EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY`.

---

## 🔧 Useful Commands

```bash
# Horizon
sail artisan horizon              # Start workers (foreground)
sail artisan horizon:terminate    # Graceful shutdown
sail artisan horizon:pause        # Pause processing
sail artisan horizon:continue     # Resume

# Search
sail artisan scout:import "App\Models\Project"
sail artisan scout:flush "App\Models\Task"

# Reverb
sail artisan reverb:start         # Start WebSocket server

# Database
sail artisan migrate:fresh --seed # Reset & seed
sail shell                        # Bash in app container
sail root-shell                   # Root bash in app container

# Logs
sail logs -f laravel.test         # Follow app container logs
```

---

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## 🙏 Acknowledgments

- [Laravel](https://laravel.com) — The PHP framework for web artisans
- [Livewire](https://livewire.laravel.com) — Full-stack framework for Laravel
- [Laravel Reverb](https://reverb.laravel.com) — First-party WebSocket server
- [Meilisearch](https://meilisearch.com) — Open-source search engine
- [Laravel Horizon](https://laravel.com/docs/horizon) — Queue monitoring & management
- [Tailwind CSS](https://tailwindcss.com) — Utility-first CSS framework