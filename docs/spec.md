# TalentConnect — Implementation Spec

> Seminar project for the FEIT course "WEB апликации" (individual work, author: Hristijan Petreski).
> This file is the single source of truth. An implementing agent should be able to start from this file alone.
> **Scope rule:** seminar-sized. No extra frameworks, packages, or services beyond what is listed here. When in doubt, pick the simplest option.

This spec matches the Laravel Livewire starter kit already in this repository (Laravel 13, Livewire 4, Fortify, Flux UI, Tailwind 4). Older drafts that mention MySQL, class-based Livewire components, or `MAIL_ENCRYPTION` are obsolete.

---

## 1. Overview

TalentConnect is a small job board. **Employers** post jobs and review applications. **Candidates** (job seekers) browse jobs and apply with a PDF CV. Both roles use **one shared login**.

Fortify always sends a signed-in user to `/dashboard`. That route is only a dispatcher:

- An employer is redirected to the employer dashboard.
- A candidate is redirected to the candidate dashboard.

There is no third role. "Candidate" is the job seeker.

## 2. Fixed decisions (do not change)

| Topic | Decision |
|---|---|
| Framework | The app already in this repo. Laravel 13, PHP 8.3+, Livewire 4, Fortify, Flux UI, Tailwind 4. Use the APIs of the installed versions. |
| Local environment | Laravel Herd. The site is served at `https://talentconnect.test`. `APP_URL=https://talentconnect.test` in `.env` and `.env.example`. |
| Starting point | Official **Laravel Livewire starter kit** (Blade, Livewire, Tailwind, Flux). Authentication already exists: login, register, password reset, email verification, and settings. Do not re-scaffold auth. Sign-in is email and password only. Two-factor authentication is not used. |
| UI components | **Livewire 4 single-file components**, the starter kit's default. New pages go in `resources/views/pages/` as `⚡*.blade.php` files and are registered with `Route::livewire()`, following `pages::settings.profile`. Do not add class-based components under `app/Livewire/`. Use a plain controller only for a file download or a small form POST where that is simpler than a Livewire action. |
| Email | **Mailpit**, local only, already running in a container. Nothing is sent to a real inbox. No Resend or other cloud mail service. Web UI: `http://localhost:8025`. |
| Database | **PostgreSQL**. Laravel's connection name is `pgsql`. Eloquent migrations only. Feature tests keep the starter kit's SQLite in-memory database from `phpunit.xml`. |
| Enum storage | PHP string-backed enums, cast on the model, stored in `string` columns. Do not use native PostgreSQL enum types, so SQLite tests and Postgres stay the same. Validate with `Rule::enum(...)`. |
| Language | **English only.** No localization setup. |
| File storage | Laravel `local` disk (`storage/app/private`). CVs are never stored under `public/`. |
| Extra packages | None. No admin panel, no roles package, no search engine. |

### Environment

Mail uses Laravel 13's `MAIL_SCHEME` key. An empty scheme means plain SMTP, which Mailpit expects.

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

`APP_NAME` is already `TalentConnect`.

## 3. Roles and access

- `employer`: creates and manages their own job postings, sees how those postings are doing, and reviews applications.
- `candidate`: browses jobs, keeps a profile and CV, applies, and sees a short personal dashboard.

The role is chosen **at registration** (radio buttons: "I'm hiring" or "I'm looking for a job") and stored on `users.role`. It cannot be changed from the UI.

`App\Enums\Role` is a string-backed enum with cases `employer` and `candidate`. The column is a non-nullable string. The `User` model casts `role` to that enum. `CreateNewUser` is the only place that writes `role`. The profile form must not be able to change it.

Helpers: `isEmployer()`, `isCandidate()`.

Role checks use middleware `EnsureRole` (`role:employer`, `role:candidate`), registered in `bootstrap/app.php`, plus Laravel Policies for ownership. A user who hits the other role's pages gets **403**.

### Email verification

Fortify already requires email verification (`MustVerifyEmail` and the email verification feature). Keep that. Do not rebuild it.

Product pages (both dashboards, job applications, employer tools) use the `auth` and `verified` middleware, same as today's `/dashboard`. Settings routes stay as the starter kit defines them.

Fortify's home path stays `/dashboard`. Behavior:

- Login with a verified account goes to `/dashboard`, then the dispatcher sends the user to their role dashboard.
- Registration creates an unverified user. Fortify shows the existing verification notice. The verification email goes to Mailpit. After the user verifies, they reach `/dashboard` and then their role dashboard.
- Seeded demo users have `email_verified_at` set, so the presentation skips the verification screen.

### Company name

`company_name` is optional at registration and is the company shown on job listings. When it is empty, listings show the employer's name. There is no later screen to edit it. `CreateNewUser` is the only writer.

## 4. Data models

### User (extends the starter kit's model)

| Column | Type | Notes |
|---|---|---|
| id | bigint | existing |
| name | string | existing |
| email | string, unique | existing |
| password | string | hashed, existing |
| role | string | **new**, required, cast to `App\Enums\Role` |
| phone | string, nullable | **new**, candidate profile |
| company_name | string, nullable | **new**, employers only |
| preferred_category | string, nullable | **new**, candidates only, value from `config/talentconnect.php` |
| timestamps | | existing |

Relations: `jobs()` hasMany Job (employer). `applications()` hasMany Application (candidate). `cv()` hasOne Cv (candidate).

The current `#[Fillable(['name', 'email', 'password'])]` list must not grow in a way that lets the profile update set `role` or `company_name`. Phone and preferred category are saved only by the profile action that validates them.

### Job

The model class is `Job`. The table is **`job_listings`** (`protected $table = 'job_listings'`), because Laravel already uses a `jobs` table for the queue.

| Column | Type | Notes |
|---|---|---|
| id | bigint | |
| user_id | FK users | owner (employer) |
| title | string | |
| description | text | |
| location | string | e.g. "Skopje" or "Remote" |
| category | string | value from `config/talentconnect.php` |
| employment_type | string | cast to `App\Enums\EmploymentType`: `full_time`, `part_time`, `internship`, `contract` |
| salary | string, nullable | free text, e.g. "40.000–60.000 MKD" |
| views | unsigned integer, default 0 | **new**. See the view rule below |
| closed_at | timestamp, nullable | set when the employer closes the posting |
| deleted_at | timestamp, nullable | `SoftDeletes` (archive) |
| timestamps | | |

Scope: `open()` means `closed_at` is null and the row is not soft-deleted. Relations: `employer()` belongsTo User, `applications()` hasMany.

**View rule.** Opening the public job detail page increments `views` by 1 when the visitor is a guest or a candidate. The owning employer's visit does not increment it.

### Cv

One current CV per candidate. Uploading a new one replaces the old file.

| Column | Type | Notes |
|---|---|---|
| id | bigint | |
| user_id | FK users, unique | candidate |
| path | string | path on the private disk, e.g. `cvs/{uuid}.pdf` |
| original_name | string | shown to users and used as the download filename |
| size | integer | bytes |
| timestamps | | |

Replacing a CV deletes the previous private file after the new row has been saved.

### Application

| Column | Type | Notes |
|---|---|---|
| id | bigint | |
| job_id | FK job_listings | |
| user_id | FK users | candidate |
| cv_path | string | **copy** of the CV file at apply time, so a later CV change does not alter this application |
| cover_letter | text, nullable | optional short message |
| status | string, default `new` | cast to `App\Enums\ApplicationStatus`: `new`, `reviewed`, `shortlisted`, `rejected` |
| withdrawn_at | timestamp, nullable | set when the candidate withdraws |
| timestamps | | |

Unique index on (`job_id`, `user_id`). A candidate can apply only once per job, including after a withdrawal. A second apply returns a validation error, not a database exception.

## 5. Features and acceptance criteria

### F1. Shared job board (both roles and guests)

- `/jobs` lists **open** jobs, newest first, **10 per page**.
- **Search and filters** live in the query string through Livewire `#[Url]` properties: keyword (title or description, `LIKE`), location (text, `LIKE`), category (dropdown). Pagination keeps the filters.
- `/jobs/{job}` shows title, company, location, category, type, salary, description, and posted date. Company is `company_name`, or the employer's name when that is empty.
- On the detail page:
  - Guests see "Log in to apply".
  - A candidate with no CV sees an Apply link to the profile page with a message asking them to upload a CV.
  - A candidate with a CV sees an apply form: optional cover letter and a submit button. If they already applied, the page shows "You applied on {date}" and no form.
  - Employers see no apply form. The owner sees an "Edit" link.
- A closed or archived job returns 404 on the public board.
- Applying to a closed or archived job is rejected on the server. No Application row is created.
- Eager-load the employer. Do not query the employer once per card.

**Acceptance:** a guest can browse and filter jobs. Category plus keyword narrows the results. Pagination keeps the filters. Closed and archived jobs never appear. A direct apply POST to a closed job does not create an application.

### F2. Employer dashboard

`/employer/dashboard` is one page with statistics and the job table.

Statistics, for this employer's jobs only:

- open jobs
- closed jobs (not archived)
- applicants, excluding withdrawn applications
- applicants whose status is `new`, excluding withdrawn applications

The table lists each job with title, status (Open or Closed), **views**, **applicant count** (excluding withdrawn), **new applicant count**, created date, and actions. Eager-load those counts. Withdrawn applications are not in either count.

An archived filter uses the query string (`?filter=archived`) and lists soft-deleted jobs with a Restore button.

Create and edit validate: title required, max 150; description required; location required, max 100; category in the config list; employment type is a valid enum; salary optional, max 100.

**Close** sets `closed_at = now()` (hidden from the board, still on the dashboard). **Reopen** clears `closed_at`. **Archive** soft-deletes. **Restore** brings it back. There is no hard delete in the UI.

`JobPolicy` allows an employer to view, edit, close, reopen, archive, and restore **only their own** jobs. Any other attempt returns 403.

This page does not track impressions. Views and applicant counts are the performance numbers.

**Acceptance:** employer A cannot edit employer B's job (403). Closing a job removes it from `/jobs` immediately. An archived job can be restored. Dashboard counts match the application list. Opening your own job does not increase its view count. A guest or candidate opening it does.

### F3. Candidate dashboard

`/candidate/dashboard` shows:

- How many applications this candidate has created, including withdrawn ones.
- The three most recently created applications, with job title, company, date, and either the status or a "Withdrawn" badge.
- Five suggested open jobs:
  - When `preferred_category` is set, take open jobs in that category, newest first.
  - If that produces fewer than five, fill with the newest open jobs from other categories.
  - Skip any job this candidate has already applied to, including withdrawn applications.
  - When `preferred_category` is empty, the five are the newest open jobs they have not applied to.
  - If fewer than five jobs exist, show however many match. Empty state when none match.

**Acceptance:** a candidate with preferred category IT sees IT jobs first. Jobs they already applied to are absent. The application count and the three latest rows match `/my-applications`.

### F4. Applications per posting

- `/employer/jobs/{job}/applications` lists applicants with name, email, applied date, and a status badge, plus a status dropdown (`new`, `reviewed`, `shortlisted`, `rejected`) saved by a small PATCH.
- Optional status filter via a GET query parameter.
- The employer may move status freely among the four values. Withdrawn applications are shown greyed out with a "Withdrawn" badge, their status cannot be changed, and they are excluded from the dashboard counts.
- Opening an application whose status is `new` does not change it. The employer sets the status manually.
- The shortlist email is sent only when the stored status **changes to** `shortlisted`. Saving `shortlisted` again does not send another email.

**Acceptance:** a status change is still there after reload. Only the job owner can see the list (403 otherwise). Withdrawn rows cannot be updated.

### F5. Candidate profile, CV, apply, and withdraw

- The starter kit profile page stays at `settings/profile` (route `profile.edit`). Extend that Livewire page with phone and preferred category. Preferred category is optional and must be in the config list.
- CV upload is a separate multipart form on that page, posting to `cv.store`. PDF only (`mimes:pdf`), max 5 MB. The page shows the current file name and a Replace action.
- Apply requires a stored CV. The apply action copies that file to `applications/{uuid}.pdf` and then creates the Application. The copy is what employers download later.
- If sending mail fails, the application still stays saved. See §6.
- `/employer/applications/{application}` shows the candidate's name, email, phone, cover letter, status, the job, and a Download CV button.
- Download goes through a controller (`Storage::download`) after `ApplicationPolicy`: only the employer who owns that job, or the candidate who applied, can download. The downloaded filename is `original_name`. Files are never publicly reachable.
- `/my-applications` lists each application with job title, company, date, and status, plus Withdraw (with confirm) while status is not `rejected`. Withdraw sets `withdrawn_at`. Withdrawing an already withdrawn application does nothing and shows a short message. The candidate cannot apply to that job again.

**Acceptance:** a non-PDF or a file over 5 MB is rejected with a validation message. Another employer gets 403 on the download URL. The downloaded file is the CV from apply time, not a CV uploaded later. A rejected application has no working withdraw action.

### F6. Auth page design (shared login)

- Restyle the existing login, register, forgot-password, and reset-password pages with TalentConnect branding: the logo (`public/images/talentconnect-logo.svg`), navy `#1E2A4A`, and teal `#14B8A6`.
- Add those two colors as Tailwind theme tokens in `resources/css/app.css`. Keep the starter kit's dark mode.
- The register form adds a required role choice and, for employers, an optional company name field. Show or hide company name with Alpine, which Livewire already includes.
- One login page for both roles. Email and password only.

**Acceptance:** after a new user verifies their email, an employer lands on the employer dashboard and a candidate lands on the candidate dashboard. The role is stored. The auth pages show the logo and the two brand colors.

### F7. Home page

- `/` replaces the starter kit welcome page. The hero is the logo mark at poster size, with one side for each role ("For employers: post jobs and review applicants" and "For candidates: browse jobs and apply with your CV"). Its arms link to "Browse jobs" and "Post a job". "Post a job" opens registration with the employer role selected. "Log in" and "Register" are in the header.
- Below the hero, the page lists the three newest open jobs, the number of open jobs, and links to the categories that have open jobs.
- A signed-in user sees "Go to dashboard" instead of Post a job, Log in, and Register. That button points at `/dashboard`, and the dispatcher picks the role dashboard.

## 5a. Basic abuse protection

- Login is already rate-limited by Fortify.
- Add `throttle:10,1` to the apply, CV upload, and status-update routes.
- All forms use CSRF (the framework default). Escape output with Blade `{{ }}`.

## 6. Email (Mailpit)

Use Laravel Mailables with Markdown templates. Send synchronously with `Mail::to()->send()`. No queue.

Order for a new application: write the Application row, then send mail. Wrap each send in try/catch, `Log::error` on failure, and do not roll the application back.

| Trigger | Recipient | Mailable | Content |
|---|---|---|---|
| Candidate applies | Candidate | `ApplicationReceived` | "We received your application for {job} at {company}." |
| Candidate applies | Employer (job owner) | `NewApplicationForJob` | "{candidate} applied for {job}." plus a link to the application page |
| Status changes to `shortlisted` | Candidate | `ApplicationShortlisted` | "You've been shortlisted for {job}." |

Links in mail use `APP_URL` (`https://talentconnect.test`).

A normal registration also sends Fortify's verification email. That is separate from the two application emails.

**Acceptance:** after one application, Mailpit shows `ApplicationReceived` and `NewApplicationForJob`. Setting the same application to shortlisted a second time does not send another shortlist email. No real email leaves the machine.

## 7. Routes

Auth routes stay the ones Fortify and `routes/settings.php` already register. `/dashboard` remains the name Fortify redirects to, and its action only redirects.

```php
// Public
Route::get('/', HomeController::class)->name('home');
Route::livewire('/jobs', 'pages::jobs.index')->name('jobs.index');
Route::livewire('/jobs/{job}', 'pages::jobs.show')->name('jobs.show');

// Dispatcher. Fortify home stays /dashboard.
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Candidate
Route::middleware(['auth', 'verified', 'role:candidate'])->group(function () {
    Route::livewire('/candidate/dashboard', 'pages::candidate.dashboard')->name('candidate.dashboard');
    Route::post('/jobs/{job}/apply', [ApplicationController::class, 'store'])
        ->middleware('throttle:10,1')->name('applications.store');
    Route::livewire('/my-applications', 'pages::candidate.my-applications')->name('applications.mine');
    Route::patch('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])
        ->name('applications.withdraw');
    Route::post('/profile/cv', [CvController::class, 'store'])
        ->middleware('throttle:10,1')->name('cv.store');
});

// Employer
Route::middleware(['auth', 'verified', 'role:employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::livewire('/dashboard', 'pages::employer.dashboard')->name('dashboard');
    Route::get('/jobs/create', /* job form, create mode */)->name('jobs.create');
    Route::post('/jobs', [Employer\JobController::class, 'store'])->name('jobs.store');
    Route::get('/jobs/{job}/edit', /* job form, edit mode */)->name('jobs.edit');
    Route::put('/jobs/{job}', [Employer\JobController::class, 'update'])->name('jobs.update');
    Route::patch('/jobs/{job}/close', [Employer\JobController::class, 'close'])->name('jobs.close');
    Route::patch('/jobs/{job}/reopen', [Employer\JobController::class, 'reopen'])->name('jobs.reopen');
    Route::delete('/jobs/{job}', [Employer\JobController::class, 'archive'])->name('jobs.archive');
    Route::patch('/jobs/{job}/restore', [Employer\JobController::class, 'restore'])->name('jobs.restore')->withTrashed();
    Route::livewire('/jobs/{job}/applications', 'pages::employer.applications')->name('applications.index');
    Route::livewire('/applications/{application}', 'pages::employer.application')->name('applications.show');
    Route::patch('/applications/{application}/status', [Employer\ApplicationController::class, 'updateStatus'])
        ->middleware('throttle:10,1')->name('applications.status');
});

// Shared, policy-checked
Route::get('/applications/{application}/cv', CvDownloadController::class)
    ->middleware(['auth', 'verified'])->name('applications.cv');
```

The job form, the applications list, and the application detail page are Livewire single-file pages. Their create, update, close, restore, withdraw, apply, CV upload, and status actions are the controller methods above, because those are small POSTs with validation and policies. The Livewire page renders the form and posts to the named route.

Profile remains `Route::livewire('settings/profile', 'pages::settings.profile')`.

## 8. Folder layout (only new or changed files)

```
app/
  Enums/Role.php
  Enums/EmploymentType.php
  Enums/ApplicationStatus.php
  Http/
    Controllers/
      DashboardController.php          # role dispatcher
      ApplicationController.php        # candidate apply + withdraw
      CvController.php
      CvDownloadController.php
      Employer/JobController.php
      Employer/ApplicationController.php
    Middleware/EnsureRole.php
    Requests/StoreJobRequest.php
    Requests/UpdateJobRequest.php
    Requests/StoreApplicationRequest.php
    Requests/StoreCvRequest.php
  Models/User.php
  Models/Job.php                       # table job_listings
  Models/Application.php
  Models/Cv.php
  Policies/JobPolicy.php
  Policies/ApplicationPolicy.php
  Mail/ApplicationReceived.php
  Mail/NewApplicationForJob.php
  Mail/ApplicationShortlisted.php
config/talentconnect.php               # categories: IT, Marketing, Finance, Design, Sales, Other
database/
  migrations/                          # role fields, job_listings, cvs, applications
  factories/                           # states for each role; default role so existing tests can create users
  seeders/DatabaseSeeder.php
  seeders/files/sample-cv.pdf
resources/views/
  home.blade.php                       # replaces welcome as the / route
  pages/jobs/⚡index.blade.php
  pages/jobs/⚡show.blade.php
  pages/candidate/⚡dashboard.blade.php
  pages/candidate/⚡my-applications.blade.php
  pages/employer/⚡dashboard.blade.php
  pages/employer/⚡job-form.blade.php
  pages/employer/⚡applications.blade.php
  pages/employer/⚡application.blade.php
  pages/auth/                          # existing files, restyled
  pages/settings/⚡profile.blade.php   # existing file, extended
  mail/                                # markdown templates
public/images/talentconnect-logo.svg
```

The `⚡` prefix matches the Livewire files already in this repo. Auth views stay where FortifyServiceProvider already points them (`pages::auth.login` and the rest).

Existing tests that will need updates when `role` becomes required: `UserFactory`, `RegistrationTest`, `AuthenticationTest`, `DashboardTest`, and `ProfileUpdateTest`. Update them in the same task that introduces the role. Do not delete them.

User-facing success messages on new controller redirects use a session flash. The existing profile page may keep `Flux::toast`.

## 9. Seed data

`php artisan migrate:fresh --seed` must build a working demo.

- 2 employers and 3 candidates. Password for every demo account: `password`. All five have `email_verified_at` set. The logins are `elena@talentconnect.test` (Elena Kostova, Horizon Labs), `marko@talentconnect.test` (Marko Nikolov, Vardar Studio), `ivana@talentconnect.test` (Ivana Trajkovska), `petar@talentconnect.test` (Petar Dimitrov), and `sara@talentconnect.test` (Sara Ilieska). `docs/demo-accounts.md` is the full login reference.
- Employers have a company name. Candidates have a phone, a preferred category, and a CV copied from `database/seeders/files/sample-cv.pdf` onto the private disk.
- About 15 jobs across categories and locations, with a mix of view counts, 2 closed, and 1 archived.
- A few applications with mixed statuses, including one rejected and one withdrawn. Each application stores its own copy of the sample CV.

## 10. Implementation order

1. **Setup.** Confirm Herd serves `https://talentconnect.test`. `.env` already points at Postgres (`pgsql`, port 5432, password `postgres`) and Mailpit (SMTP 1025). Add the logo under `public/images`. Confirm a message arrives in Mailpit.
2. **Data layer.** Migrations and models for role fields, `preferred_category`, `job_listings` (soft deletes, `closed_at`, `views`), CVs, and applications. Enums, relations, `config/talentconnect.php`, factories, seeder, and `sample-cv.pdf`.
3. **Roles.** `EnsureRole`, the `/dashboard` dispatcher, role and company name on registration, factory and existing auth-test updates. Verification stays as Fortify ships it.
4. **Auth page design.** Restyle login, register, forgot-password, and reset-password. Role radio and conditional company name.
5. **Home page.** Replace the welcome route.
6. **Job board.** List, search, filters, pagination, detail page, view increment.
7. **Employer dashboard.** Stats, job table, create and edit, close, reopen, archive, restore, `JobPolicy`.
8. **Candidate profile and CV.** Phone, preferred category, PDF upload.
9. **Candidate dashboard.** Counts, three latest applications, five suggested jobs.
10. **Apply flow.** Apply form, CV copy, duplicate guard, closed-job guard, My applications, withdraw.
11. **Employer applications.** Per-job list, status update, detail page, CV download, `ApplicationPolicy`.
12. **Emails.** The three Mailables and their triggers. Check Mailpit.
13. **Abuse protection and polish.** Throttling, flash messages, empty states, 403 and 404 pages.
14. **Tests and README.** Feature tests for the role dispatcher, an ownership 403, and apply sending two mailables with `Mail::fake()`. README with Herd and Mailpit setup, demo logins, and screenshots.

## 10a. Demo script

1. Show the home page and the two roles.
2. Log in as `elena@talentconnect.test`. Show the employer dashboard, create a job, then open it on the job board as a guest so its view count goes up.
3. Log in as `ivana@talentconnect.test` in another browser. Show the candidate dashboard, the five suggestions, search and filter, open the new job, and apply with the CV.
4. Open Mailpit (`http://localhost:8025`) and show the two application emails. Ignore any older verification email.
5. Back as the employer: show views and the applicant count, open the application, download the CV, set status to Shortlisted, and show the shortlist email.
6. Close the job and show it disappear from the board. Archive it and restore it.
7. As the candidate, show My applications and withdraw one. Show that the employer list marks it withdrawn and the counts drop it.

## 11. Definition of done

- Every acceptance criterion in §5 passes manually with the seeded accounts.
- Mailpit shows the two application emails for each application, plus the shortlist email only on a real transition to `shortlisted`.
- `php artisan migrate:fresh --seed` builds a working demo.
- The README has Herd and Mailpit setup, the demo logins, and screenshots.

## 12. Out of scope

Localization (Macedonian), real email delivery, payments, messaging or chat, notifications beyond the emails in §6, an admin user, multiple CVs per candidate, a rich-text editor, an API, an SPA rewrite, Docker, deployment, impression tracking, and any recommendation logic beyond the category match in F3.
