# Brightpath

![Tests](https://github.com/El-Ashmoney/brightpath/actions/workflows/tests.yml/badge.svg)

Brightpath is a learning platform built with Laravel 13. Instructors create courses with sections, lessons, quizzes and reading lists. Students enroll, follow lessons, take quizzes, track their progress and earn certificates. An AI tutor answers questions using the course's own content.

> **Status:** in active development. See the [roadmap](#roadmap) for what is done and what is coming.

---

## Features

### Available now
- Registration, login and logout
- Email verification and password reset
- Two-factor authentication and passkeys
- Password confirmation for sensitive actions
- Code-quality checks on every push (Pint, Larastan, Pest)

### Planned
- Course builder for instructors: sections, lessons, file uploads, drag-and-drop ordering
- Course catalog with filters, enrollment, a lesson player and progress tracking
- Timed quizzes with limited attempts
- Comments and live Q&A on lessons
- PDF certificates with a public verification page
- Email, in-app and live notifications
- Content from free public APIs (see below)
- An AI tutor that answers from course content, and AI-generated quiz questions
- A versioned JSON API for a future mobile app
- An admin dashboard with platform statistics

## Roles

| Role | Can do |
|---|---|
| **Admin** | Manage users, approve instructors, moderate courses, view statistics |
| **Instructor** | Create and manage their own courses, lessons and quizzes; follow their students' progress |
| **Student** | Browse and enroll in courses, learn, take quizzes, comment, use the AI tutor, download certificates |

## Tech stack

| Area | Tools |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Livewire 4, Blade, Tailwind CSS, Vite |
| Database | MySQL |
| Authentication | Laravel starter kit authentication (Fortify), passkeys, two-factor authentication |
| Testing | Pest (tests run on in-memory SQLite) |
| Code quality | Laravel Pint (formatting), Larastan (static analysis) |
| CI | GitHub Actions |
| Local email | Mailpit |

### Planned additions
Redis and Horizon (queues), Reverb (live updates), Scout (search), the Laravel AI SDK, Sanctum (API tokens).

## Free public APIs (planned)

| API | Used for |
|---|---|
| [Open Trivia DB](https://opentdb.com/) | Importing quiz questions |
| [Open Library](https://openlibrary.org/developers/api) | Book recommendations for each course |
| [Wikipedia REST API](https://en.wikipedia.org/api/rest_v1/) | Lets the AI tutor look up general terms the course doesn't explain |
| [ZenQuotes](https://zenquotes.io/) | Quote of the day on the student dashboard |
| [Free Dictionary API](https://dictionaryapi.dev/) | Word definitions inside lessons |
| [YouTube Data API](https://developers.google.com/youtube/v3) | Finding and attaching lesson videos |

---

## Getting started

### Requirements
- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL
- [Mailpit](https://github.com/axllent/mailpit) (optional, to see emails locally)

On Windows, [Laravel Herd](https://herd.laravel.com/windows) provides PHP, Composer and Node.js. Any MySQL server works, for example the one included with XAMPP.

### Installation

1. Clone the repository:

```bash
git clone https://github.com/El-Ashmoney/brightpath.git
cd brightpath
```

2. Create an empty MySQL database:

```sql
CREATE DATABASE brightpath CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

3. Copy the environment file, then set your database details in `.env`:

```bash
cp .env.example .env
```

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=brightpath
DB_USERNAME=root
DB_PASSWORD=
```

4. Run the setup script. It installs the PHP and JavaScript packages, generates the app key, runs the migrations and builds the frontend:

```bash
composer setup
```

5. Start the development processes (web server, queue worker, logs and Vite):

```bash
composer run dev
```

Open the app at `http://127.0.0.1:8000`. With Herd, run `herd link brightpath` in the project folder and use `http://brightpath.test` instead.

### Seeing emails locally

Start Mailpit, then set these values in `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Every email the app sends, such as verification links and password resets, appears at `http://localhost:8025`.

---

## Development

### Useful commands

| Command | What it does |
|---|---|
| `composer run dev` | Starts the web server, queue worker, log viewer and Vite together |
| `composer lint` | Formats the code with Pint |
| `composer lint:check` | Checks formatting without changing files |
| `composer types:check` | Runs Larastan static analysis |
| `php artisan test` | Runs the test suite |
| `composer test` | Runs all checks: formatting, static analysis and tests |

Run `composer test` before every push. GitHub Actions runs the same checks on every push.

### Tests

Tests use **in-memory SQLite** (configured in `phpunit.xml`), so running them never touches your MySQL data.

### Workflow

- Each phase of the roadmap is built on its own branch, e.g. `phase-01-domain-model`.
- A branch is merged into `main` only when `composer test` passes.
- Notes on problems and lessons learned are kept in [`JOURNAL.md`](JOURNAL.md).

---

## Roadmap

- [x] **Phase 0:** project setup, tooling and CI
- [ ] **Phase 1:** domain model and database
- [ ] **Phase 2:** authentication and authorization
- [ ] **Phase 3:** the web app with Livewire
- [ ] **Phase 4:** outside API integrations
- [ ] **Phase 5:** events, queues, scheduler and notifications
- [ ] **Phase 6:** live updates with Reverb
- [ ] **Phase 7:** search and the AI tutor
- [ ] **Phase 8:** the mobile-ready API
- [ ] **Phase 9:** admin, performance and monitoring
- [ ] **Phase 10:** hardening, testing and polish
