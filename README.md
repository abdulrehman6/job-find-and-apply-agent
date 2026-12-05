# JobPilot

JobPilot finds matching jobs once a day, scores them with an LLM, and emails you a draft cover letter. It applies only after you approve. Dry-run is on until you turn it off.

It never submits LinkedIn, Indeed, or any other web form.

## Stack

Laravel 11, PHP 8.2, MySQL, Blade, and Tailwind compiled into `public/build`. Shared hosting uses the database queue, cache, and session drivers. One cron entry runs `php artisan schedule:run`. There is no Redis, Docker, or queue daemon.

Postings are stored in `job_listings`. The `jobs` table belongs to the database queue.

```mermaid
flowchart TD
    cron[Every-minute cron] --> schedule[schedule:run]
    schedule --> discover[jobpilot:run batches of 5]
    schedule --> worker["queue:work --stop-when-empty --max-time=50"]
    discover --> sources[JSearch, Remotive, Remote OK, WWR, Adzuna, Indeed, LinkedIn]
    sources --> filter[Posting age in weeks and days, keywords, deal-breakers]
    filter --> llm[Gemini, Groq fallback]
    llm --> mail[Approval email and dashboard]
    mail --> decision{Approve?}
    decision -->|Email job| employer[SMTP to the employer with CV]
    decision -->|Web form| manual[Ready to submit email]
    decision -->|Decline or 48h silence| stop[No application]
```

## Features

- API and RSS discovery. A failing source does not stop the run.
- Deduped by a hash of the job link.
- Scores and an honest cover letter from `resources/prompts/job_match_v1.md`.
- Signed, single-use approval links. The decision is saved on POST.
- Email apply, or a manual handoff when the employer uses a form.
- Dashboard for jobs, letters, the CV, settings, and run logs.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

For a quick trial, point `.env` at SQLite:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

```bash
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Log in with `ADMIN_EMAIL` and `ADMIN_PASSWORD` from `.env`.

MySQL works the same way: fill in `DB_*` and run `php artisan migrate --seed`.

## Environment

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Public https address. Approval links are signed with it. |
| `DB_*` | MySQL on the server, or sqlite locally. |
| `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE` | Keep these on `database` for shared hosting. |
| `MAIL_*` | SMTP. Hostinger uses port 465 and `ssl`. |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | The only login. Seeded once. |
| `AI_PROVIDER` | `gemini` or `groq`. |
| `GEMINI_API_KEY`, `GEMINI_MODEL` | Primary model, default `gemini-2.5-flash`. |
| `GROQ_API_KEY`, `GROQ_MODEL` | Fallback model. |
| `JSEARCH_API_KEY` | RapidAPI JSearch. |
| `ADZUNA_APP_ID`, `ADZUNA_APP_KEY`, `ADZUNA_COUNTRIES` | Optional UAE and Saudi search. |

Comments for every variable are in `.env.example`.

## Tests

```bash
php artisan test
```

HTTP calls are faked. The suite covers normalizers, dedupe, deal-breakers, the score gate, malformed model JSON, signed approval links, dry-run, and the rule that nothing is sent without approval.

## Docs

- [Hostinger deployment](docs/DEPLOYMENT_HOSTINGER.md)
- [Deploy checklist](scripts/deploy-checklist.md)
- [User manual](docs/USER_MANUAL.md)
- [Short printable manual](docs/USER_MANUAL_SHORT.md)

## Commands

| Command | What it does |
| --- | --- |
| `php artisan jobpilot:run` | Discover and score until the current run finishes. |
| `php artisan jobpilot:run --dry-run` | Same, and this run will not email employers. |
| `php artisan jobpilot:run --source=jsearch` | One source. |
| `php artisan jobpilot:run --once` | A single batch of 5. The cron uses this. |
| `php artisan jobpilot:test-mail` | Send a test message. |
| `php artisan jobpilot:test-ai` | Ask the model for a tiny JSON reply. |
| `php artisan jobpilot:expire-approvals` | Decline links older than 48 hours. |
| `php artisan jobpilot:digest` | Send the daily summary. |
| `php artisan jobpilot:backup` | Write a SQL file under `storage/app/private/backups`. |

## Roadmap

- More Gulf job APIs if a stable key becomes available.
- A weekly review of letters you edited, so the prompt can quote your wording.
- Optional digest of jobs that scored just under the minimum.
