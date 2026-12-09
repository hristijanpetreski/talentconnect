# TalentConnect

TalentConnect is a small job board. Employers post jobs and review applications. Candidates browse jobs, keep one PDF CV, and apply. Both roles share one login. After sign-in, `/dashboard` sends an employer to the employer dashboard and a candidate to the candidate dashboard.

## Requirements

- PHP 8.4 or newer, with `pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, and `intl`
- Composer
- Node.js 22
- PostgreSQL listening on `127.0.0.1:5432`
- [Laravel Herd](https://herd.laravel.com) serving the site at `https://talentconnect.test`
- [Mailpit](https://mailpit.axllent.org) for local mail (SMTP `127.0.0.1:1025`, web UI `http://localhost:8025`)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the Postgres database named in `.env` (`talentconnect`, user `postgres`, password `postgres`). The values that matter:

```
APP_URL=https://talentconnect.test

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=talentconnect
DB_USERNAME=postgres
DB_PASSWORD=postgres

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="no-reply@talentconnect.test"
MAIL_FROM_NAME="${APP_NAME}"
```

`MAIL_SCHEME` is empty so Mailpit receives plain SMTP. Point Herd at this directory for `https://talentconnect.test`, then:

```bash
npm install
npm run build
php artisan migrate:fresh --seed
```

Use `npm run dev` instead of `npm run build` while you are changing CSS or JavaScript. Herd serves the PHP app either way.

CVs are stored on the private `local` disk at `storage/app/private` (`cvs/` for the current file, `applications/` for the copy taken at apply time). They are not publicly reachable, and `php artisan storage:link` is not part of CV downloads. The directory only needs to be writable. `migrate:fresh --seed` copies `database/seeders/files/sample-cv.pdf` there for the demo accounts.

## Tests

`composer ci:check` runs Pint, PHPStan, and the Pest suite. Tests use an in-memory SQLite database, so Postgres does not need to be running.

```bash
composer ci:check
php artisan test
```

## Demo logins

`php artisan migrate:fresh --seed` rebuilds the demo. Every account is verified. The password for every account is `password`.

| Name | Email | Role | Company | Preferred category |
|---|---|---|---|---|
| Elena Kostova | elena@talentconnect.test | Employer | Horizon Labs | |
| Marko Nikolov | marko@talentconnect.test | Employer | Vardar Studio | |
| Ivana Trajkovska | ivana@talentconnect.test | Candidate | | IT |
| Petar Dimitrov | petar@talentconnect.test | Candidate | | Marketing |
| Sara Ilieska | sara@talentconnect.test | Candidate | | Design |

`docs/demo-accounts.md` lists their jobs, applications, and CVs. The seminar walkthrough is [docs/spec.md](docs/spec.md) §10a: home, Elena's dashboard, a guest view, Ivana applying, the two Mailpit messages, shortlist, close, archive, restore, and withdraw.

## Screenshots

Home:

![Home](docs/screenshots/home.png)

Job board:

![Job board](docs/screenshots/job-board.png)

Candidate dashboard:

![Candidate dashboard](docs/screenshots/candidate-dashboard.png)

Employer applicants:

![Employer applicants](docs/screenshots/employer-applicants.png)

Application email, rendered the way Mailpit shows it:

![Application email](docs/screenshots/application-email.png)
