# NovaBlog

NovaBlog is a multi-author journal built with Laravel 13 and Blade. Writers can preview a draft, publish it under a stable URL, and follow its readership from a personal dashboard. Readers can explore topics, join discussions, and save stories for later.

[Install locally](#local-installation) · [Demo account](#demo-account) · [Screenshots](#screenshots) · [Architecture](#architecture) · [Database ERD](#database-erd) · [Testing](#testing) · [Railway](#railway-with-persistent-sqlite)

![NovaBlog desktop homepage showing the featured article, trending stories, topics and search filters](resources/images/screenshots/desktop.jpg)

## Features

- **Discovery** — Search titles and article text, combine author, category and tag filters, and sort by date, views or likes. Pagination preserves the query.
- **Publishing** — Write plain text with a live preview, cover image, excerpt, tags and SEO metadata. Authors can revise an article, return it to drafts or delete it.
- **Community** — Like, bookmark and share published stories. Readers can reply to top-level comments. Comment authors and article owners can remove comments.
- **Identity** — Register, verify an email address, reset a password and edit a public profile with a username, avatar and biography.
- **Reading experience** — Switch between persistent light and dark themes. The responsive grid adapts from one to three columns. Forms include keyboard focus indicators and inline validation.

The most-viewed story leads the homepage. Trending stories rank by likes, then comments. Views count requests for published articles, including repeat visits. Reading time assumes 220 words per minute.

## Technology

| Layer | Tools |
| --- | --- |
| Server | PHP, Laravel 13, Laravel Breeze, Eloquent |
| Interface | Blade, Tailwind CSS 3, Alpine.js 3, Vite 7 |
| Local data | SQLite, migrations, model factories and seeders |
| Development | PHPUnit 12, Laravel Pint, Laravel Boost |

## Local installation

The locked dependencies require **PHP 8.4.1 or later**. Development was verified on PHP 8.5. Install Composer 2, Node.js 22.12+ and npm. Enable PDO SQLite, SQLite3, mbstring, fileinfo, GD, DOM/XML, OpenSSL and curl. Check the active PHP installation with `php --ini` and `php -m`.

### Windows PowerShell

Clone or download the repository, then open PowerShell in the project root. These commands install the locked packages and create missing local configuration and database files.

~~~powershell
composer install
composer check-platform-reqs
npm ci

if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File database/database.sqlite
}
php artisan migrate
npm run build
~~~

For an existing checkout, check the connection in `.env` before migrating. Keep the existing application key. For a **new, empty local database**, run the optional seed command once to create the demo accounts, categories, tags and articles.

~~~powershell
php artisan db:seed
~~~

Start the application with the following command.

~~~powershell
php artisan serve --host=127.0.0.1 --port=8138
~~~

Open [NovaBlog locally](http://127.0.0.1:8138/). For live asset updates, run `npm run dev` in a second terminal. Rebuild with `npm run build` when finished.

## Demo account

Use these credentials **only with seeded development data**.

| Email | Password |
| --- | --- |
| `maya@example.com` | `password` |

The local seeder creates five writers, eight categories, fifteen tags, 46 published articles, four drafts, 100 comments, likes and bookmarks. Engagement totals and rankings vary by seed.

1. Visit [Maya’s public profile](http://127.0.0.1:8138/authors/maya) to see her published articles.
2. [Sign in](http://127.0.0.1:8138/login) and open the [writing desk](http://127.0.0.1:8138/dashboard) to see private drafts, statistics and bookmarks.
3. Open the [editor](http://127.0.0.1:8138/posts/create), preview a story and save it as a draft. Only the author can open the preview and uploaded cover.

## Screenshots

These screenshots show a seeded development instance. The desktop homepage appears above.

| Mobile homepage | Tablet article |
| --- | --- |
| <img src="resources/images/screenshots/mobile.jpg" alt="Mobile homepage in dark mode with compact navigation" width="300"> | <img src="resources/images/screenshots/tablet.jpg" alt="Tablet reading view in dark mode with byline and cover" width="510"> |

![Author dashboard with publication counts, views, likes, comments and article actions](resources/images/screenshots/desk.jpg)

## Architecture

Laravel serves HTML through Blade. Alpine.js handles interactions such as the mobile menu, theme switch and editor preview. Vite compiles the styles and scripts.

~~~mermaid
flowchart TD
    Browser[Reader or writer] -->|HTTP request| Web[Laravel web routes]
    Web --> Guard[Sessions, CSRF and route middleware]
    Guard --> Access[Validation and policies]
    Access --> Journal[JournalController]
    Access --> Write[PostController and EngagementController]
    Access --> Account[Breeze and ProfileController]
    Journal --> Models[Eloquent models]
    Write --> Models
    Account --> Models
    Models --> DB[(SQLite)]
    Write --> Disk[Private uploads]
    Account --> Disk
    Account --> Mail[Verification and reset notifications]
    Journal --> Views[Blade views]
    Account --> Views
    Write -->|Redirect after save| Web
    Assets[Vite, Tailwind and Alpine.js] --> Views
    Views -->|HTML| Browser
~~~

- [Web routes](routes/web.php) and [authentication routes](routes/auth.php) define the application entry points. State changes use CSRF-protected forms. Comment and reaction routes have separate rate limits.
- [Policies](app/Policies) enforce ownership. The [Post model](app/Models/Post.php) scopes public listings to published articles whose publication date has arrived. Card queries eager-load author and category data.
- [Form Requests](app/Http/Requests) validate submitted data. [PostController](app/Http/Controllers/PostController.php) saves each article and its tag associations in one database transaction.
- [Blade components](resources/views/components) share form controls and error messages. Blade escapes article and comment text.

## Database ERD

The diagram shows the publishing tables and key constraints. The [migrations](database/migrations) also create Laravel’s session, cache, queue and password reset tables.

~~~mermaid
erDiagram
    USERS ||--o{ POSTS : writes
    CATEGORIES ||--o{ POSTS : groups
    POSTS ||--o{ POST_TAG : has
    TAGS ||--o{ POST_TAG : labels
    USERS ||--o{ COMMENTS : writes
    POSTS ||--o{ COMMENTS : receives
    COMMENTS o|--o{ COMMENTS : parents
    USERS ||--o{ LIKES : gives
    POSTS ||--o{ LIKES : receives
    USERS ||--o{ BOOKMARKS : saves
    POSTS ||--o{ BOOKMARKS : appears_in

    USERS {
        bigint id PK
        string username UK
        string email UK
        string name
    }
    POSTS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        string slug UK
        string title
        string status
        datetime published_at
        bigint views_count
    }
    CATEGORIES {
        bigint id PK
        string slug UK
        string name UK
    }
    TAGS {
        bigint id PK
        string slug UK
        string name UK
    }
    POST_TAG {
        bigint post_id PK, FK
        bigint tag_id PK, FK
    }
    COMMENTS {
        bigint id PK
        bigint post_id FK
        bigint user_id FK
        bigint parent_id FK
        text content
    }
    LIKES {
        bigint post_id PK, FK
        bigint user_id PK, FK
    }
    BOOKMARKS {
        bigint post_id PK, FK
        bigint user_id PK, FK
    }
~~~

Composite primary keys prevent duplicate reactions and tag associations. Removing a parent comment promotes its replies to top-level comments. An index on status and publication date supports public listings.

## Configuration

| Setting | Local behavior |
| --- | --- |
| `APP_ENV`, `APP_URL` | `local` and `http://127.0.0.1:8138` |
| `APP_KEY` | Generate once per installation. Keep it private and stable. |
| `DB_CONNECTION` | Use `sqlite`. Leave `DB_DATABASE` unset to use `database/database.sqlite`. |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Database-backed by default. The required tables come from migrations. |
| `MAIL_MAILER` | `log` writes verification and reset links to `storage/logs/laravel.log`. Keep these logs private. |

Uploaded JPEG, PNG and WebP files are limited to 2 MB. Covers and avatars live under `storage/app/private` and are served through Laravel routes. No public storage link is required. Demo covers use seeded [Picsum](https://picsum.photos/) URLs with a local fallback illustration.

Use [.env.example](.env.example) as a template. Keep local credentials, database files, uploads, logs and build output out of source control. Only expose public values through variables prefixed with `VITE_`.

## Testing

Build the frontend before running feature tests that render Blade views. PHPUnit uses in-memory SQLite and an array mailer. The suite covers authentication, ownership, drafts, uploads, filtering, feedback, comments, reactions and database constraints.

~~~powershell
npm run build
php artisan test
php artisan test --filter=FormFeedbackTest
php vendor/laravel/pint/builds/pint --test app database routes tests
composer validate --no-check-publish
composer audit --locked
npm audit
~~~

Laravel Boost is a development dependency. Its project conventions live in [AGENTS.md](AGENTS.md). An MCP client can start the local server with `php artisan boost:mcp`.

## Deployment

1. Install dependencies from the lock files and run tests in CI. Build assets with `npm ci` and `npm run build`. Include `public/build` in the release.
2. Use `composer install --no-dev --optimize-autoloader` for runtime dependencies. Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, an HTTPS application URL, a persistent application key, database credentials and a working mail transport.
3. Serve only the `public` directory over HTTPS. Grant the application write access to `storage` and `bootstrap/cache`. Persist the database and private uploads across deployments.
4. Back up data before applying `php artisan migrate --force`. Run `php artisan optimize` and supervise workers if using queued jobs. Keep the local demo accounts out of production.
5. Check `/up`, sign-in, mail delivery, publication, draft permissions and uploads. Test database migrations on the target engine before changing from SQLite.

### Railway with persistent SQLite

The production portfolio is a separate, optional import. The default `DatabaseSeeder` remains restricted to local and testing environments. Running `php artisan db:seed --force` without a class still refuses to load the local demo accounts in production.

1. Back up the Railway volume before migrating. Keep the existing production environment, debug settings and application key unchanged. Use PHP 8.4.1 or later with PDO SQLite enabled. The portfolio seeder works without Faker or development dependencies.
2. Deploy the revision containing [PortfolioSeeder](database/seeders/PortfolioSeeder.php) and its [tracking migration](database/migrations/2026_01_02_000001_create_portfolio_seed_runs_table.php). Keep the existing persistent volume and database path. For example, a volume mounted at `/data` can hold `DB_DATABASE=/data/database.sqlite` with `DB_CONNECTION=sqlite`.
3. Open [Railway SSH](https://docs.railway.com/cli/ssh) for the running service in the intended environment. From a linked local project, run `railway ssh` and select the service. Railway mounts [persistent volumes](https://docs.railway.com/volumes) at runtime, so run SQLite commands inside the deployed container. Build and pre-deploy steps cannot access the mounted database.
4. From the application directory in that shell, confirm the configured path matches the existing database on the volume. Check that the expected migrations are present. Stop if the path is different or the database appears unexpectedly empty.

~~~sh
php -v
php artisan config:show database.default
php artisan config:show database.connections.sqlite.database
php artisan migrate:status
~~~

After reviewing pending migrations, run the following commands in the same shell.

~~~sh
php artisan migrate --force
php artisan db:seed --class=PortfolioSeeder --force
~~~

The first import publishes 50 articles by five fictional authors across eight categories and 15 tags, with 100 comments including replies and 123 likes. Check the homepage and an author profile. Existing category or tag names are reused without edits. Conflicting author identities and slugs receive numeric suffixes. No existing user, article or interaction is updated or deleted.

Each author receives an independently generated random password stored only as a hash and a non-deliverable address under `portfolio.invalid`. No login credentials are printed. There is no demo-login route. The local credentials above do not grant access to these authors.

The import and its unique `portfolio_seed_runs` record share a transaction. A failed import rolls back and can be retried. After success, repeat runs report that the portfolio was already imported and leave subsequent edits and removals alone. Preserve the tracking table when backing up and restoring the database.
