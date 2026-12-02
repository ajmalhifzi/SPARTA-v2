# SPARTA

**Sistem Pengurusan Projek Tahun Akhir** is a local Laravel preview for KVSP1 students and supervisors. It uses Blade, Tailwind CSS, Alpine.js, and a session-backed demonstration repository.

The preview includes a student profile, a 13-section project proposal, separate PTA 1 and PTA 2 meeting logs, supervisor-only PTA 1 evaluation, and a Slaid page for PPTX, PDF, image pages, or Canva links. Laporan includes the template front matter, PTA 1 chapters 1–3, PTA 2 chapters 4–5, attachments, and print output. Supervisors can annotate proposal/report text; meeting approvals and signatures follow the student/supervisor workflow. Uploaded files are kept on the local private disk and served through assigned-project checks.

## Run locally

Requires PHP 8.2+, Composer, and Node.js.

```powershell
composer install
npm ci
Copy-Item .env.example .env
php artisan key:generate
npm run build
composer run serve:sparta
```

Open <http://127.0.0.1:8000>. The `serve:sparta` command sets the PHP upload limits needed for slide files up to 25 MB each. The login page supplies demonstration accounts.

```powershell
php artisan test
```

This is a **local preview**, not a production deployment. The current repository uses synthetic records stored in the session; it does not connect its forms to the already completed PostgreSQL schema. Demo authentication, signatures, and assessment rubric details require verified production integration. Keep `.env`, uploaded files, and session data private; they are excluded by `.gitignore`.

Project notes are in [PRODUCT.md](PRODUCT.md) and [docs](docs).

## Vercel hosted preview

Vercel detects Dockerfile.vercel as a Container deployment. The image builds
Vite assets and installs production Composer dependencies. Only public/ is
served by FrankenPHP; local secrets, uploads, sessions, and dependencies are
excluded from the build context.

Set a fresh APP_KEY in Vercel's Production and Preview environment variables
before deploying. Never commit the key. The container opts into APP_ENV=preview,
LOGBOOK_DEMO=true, and LOGBOOK_HOSTED_PREVIEW=true; the demo remains blocked
in the normal production application environment. Debug output is disabled and
session cookies use HTTPS.

This deployment is a demonstration, not a student records service. Drafts,
signatures, feedback, and uploaded files use temporary container storage and may
disappear on restart or when requests reach another instance. Demo records are
isolated per browser session; signing out and switching roles in that same
session retains its demonstration records. Separate browsers do not share data.
Use synthetic information only.

Real use requires identity authentication, a repository connected to the existing
PostgreSQL schema, shared persistent sessions, and durable private upload storage.
No migrations or changes to that schema are performed by this deployment.
Vercel request/upload limits also apply independently of the PHP upload settings.

Deployment reference: https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker
