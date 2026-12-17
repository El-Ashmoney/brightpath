# Brightpath: Project Brief (Laravel 13 Refresher)

> **Project name:** Brightpath (repo and folder: `brightpath`)
> **Your role:** Solo full-stack developer
> **Stack:** Laravel 13 · PHP 8.3+ · Livewire + Blade · MySQL 8 · Redis · Pest
> **Time budget:** 10 to 20 hours a week, about **6 weeks** in total
> **Extras in scope:** an API ready for mobile apps, using Sanctum tokens

---

## 1. The product in one paragraph

A learning platform where **instructors** build courses made of sections and lessons, with videos, files, quizzes and reading lists. **Students** enroll, follow lessons, take quizzes, track their progress, earn PDF certificates, and ask an **AI tutor** that answers from the course's own content using vector search. Content comes partly from **free public APIs**: quiz questions, books, Wikipedia lookups for the AI tutor, daily quotes, dictionary definitions, and YouTube videos. Everything the web app does is also available through a **versioned JSON API** that a mobile app could use later.

## 2. Roles

| Role | Can do |
|---|---|
| **Admin** | Manage users, approve instructors, manage categories, see platform statistics |
| **Instructor** | Create and edit their own courses, sections, lessons and quizzes; see their students' progress |
| **Student** | Browse, enroll, learn, take quizzes, comment, use the AI tutor, download certificates |

## 3. Free APIs you will integrate

| API | Used for | Key needed? |
|---|---|---|
| [Open Trivia DB](https://opentdb.com/api_config.php) | Importing ready-made quiz questions by category | No |
| [Open Library](https://openlibrary.org/developers/api) | "Recommended books" for each course, by subject | No (send a User-Agent header) |
| [Wikipedia REST API](https://en.wikipedia.org/api/rest_v1/) | A tool the AI tutor uses to look up general terms the course doesn't explain | No (send a User-Agent header) |
| [ZenQuotes](https://zenquotes.io/) | "Quote of the day" widget on the student dashboard | No (strict rate limit, so cache it) |
| [Free Dictionary API](https://dictionaryapi.dev/) | Glossary pop-up when a student selects a word in a lesson | No |
| [YouTube Data API v3](https://developers.google.com/youtube/v3) | Instructors search for and attach videos to lessons | Free key with a daily quota |
| AI provider for the **Laravel AI SDK** | Tutor chat, embeddings, quiz generation | Use a provider with a free tier, or a local model if your SDK version supports one |

> Rule: **every** outside API sits behind its own service class, its responses are cached, its failures are handled gracefully, and it is tested with `Http::fake()`. No live API calls in tests, ever.

---

## 4. How to work (for every phase)

1. Create a branch per phase, e.g. `phase-03-livewire-ui`.
2. Small commits with clear messages.
3. Before merging, all of these must pass:
   - `./vendor/bin/pest`: all tests green
   - `./vendor/bin/phpstan analyse`: no errors
   - `./vendor/bin/pint --test`: code is formatted
4. Merge only when every item in **"Definition of done"** is ticked.
5. Write 3 to 5 lines in `JOURNAL.md`: what you learned, and what confused you.

---

## Phase 0: Setup and tooling (about 2 to 4 hours)

**Goal:** an empty app that already has professional tooling.

**Tasks**
- [ ] Create the app with `laravel new` using the **Livewire starter kit** and **Pest**.
- [ ] Run **MySQL** (XAMPP's MySQL is fine for now), Mailpit and later Redis locally. Create the `brightpath` database. Tests run on **in-memory SQLite** (set in `phpunit.xml`), so no second database is needed.
- [ ] Make sure your PHP is **8.3 or newer**. XAMPP's PHP 8.2 is too old for Laravel 13, so use Laravel Herd's PHP even while you keep XAMPP's MySQL.
- [ ] Install and configure **Larastan** (start at level 5), **Pint** and **Pest**.
- [ ] Create a GitHub repo and add a **GitHub Actions** workflow that runs Pint, Larastan and Pest on every push. Tests use in-memory SQLite, so the workflow needs no database service.
- [ ] Add `.env.example` with every variable documented. Never commit `.env`.
- [ ] Start `README.md` with setup steps and `JOURNAL.md`.

**Definition of done**
- `composer run dev` (or Sail) starts the app, and you can register and log in.
- The CI badge is green on the first push.

**Laravel concepts:** project structure, starter kits, environment config, Pest basics.

---

## Phase 1: Domain model and database (about 8 to 10 hours)

**Goal:** a solid data layer that the rest of the project builds on.

**Models to build:** `User`, `Category`, `Course`, `Section`, `Lesson`, `Enrollment`, `LessonProgress`, `Quiz`, `Question`, `QuestionOption`, `QuizAttempt`, `Review`, `Comment` (polymorphic), `Tag` (polymorphic many-to-many), `Attachment` (polymorphic), `LessonChunk` (for embeddings, used later in Phase 7).

**Tasks**
- [ ] Draw an ER diagram first (any tool) and save it as `docs/erd.png`.
- [ ] Write migrations with proper **foreign keys, indexes, unique constraints** and `softDeletes` where they make sense (courses, lessons).
- [ ] Define relationships: one-to-many, many-to-many with pivot data (`enrollments` with `progress_percent` and `completed_at`), has-many-through (Course → Sections → Lessons), polymorphic (comments, attachments), and polymorphic many-to-many (tags).
- [ ] Use **PHP enums** with casts: `UserRole`, `CourseStatus` (draft, published, archived), `LessonType` (video, text, quiz), `Difficulty`.
- [ ] Add **query scopes** (`published()`, `forInstructor($user)`), **accessors** (`duration_human`), and the `slug` handled in an **observer**.
- [ ] Use the **new Laravel 13 model attributes** (`#[Table]`, `#[Fillable]`, …) in at least a few models, and compare them with the property style.
- [ ] Write **factories** with states (`->published()`, `->withLessons(5)`) and a **seeder** that builds a realistic demo: 3 instructors, 30 students, 8 courses.
- [ ] Use the `Prunable` trait to clean up abandoned quiz attempts older than 30 days.

**Definition of done**
- `php artisan migrate:fresh --seed` produces believable demo data.
- Pest tests cover every relationship and scope.
- `Model::preventLazyLoading()` is enabled outside production.

**Laravel concepts:** migrations, Eloquent relationships, enums and casts, scopes, observers, factories and seeders, soft deletes, pruning, model attributes.

---

## Phase 2: Authentication and authorization (about 6 to 8 hours)

**Goal:** each role sees and does exactly what it should.

**Tasks**
- [ ] Turn on **email verification** and **password reset** (test them in Mailpit).
- [ ] Turn on **passkeys** if your starter kit version includes them. Otherwise add two-factor authentication through Fortify.
- [ ] Store the role as a `UserRole` enum on users and add an `instructor_requests` table: a student applies, and an admin approves or rejects.
- [ ] Write **policies** for Course, Lesson, Quiz and Comment (`view`, `update`, `delete`, `enroll`, …).
- [ ] Add **gates** for admin-only actions.
- [ ] Use the **Laravel 13 controller attributes** `#[Middleware(...)]` and `#[Authorize(...)]` on at least one controller.
- [ ] Add rate limiting to login and other sensitive routes, and make sure the `PreventRequestForgery` middleware is active.

**Definition of done**
- A feature test checks each role against each protected route: allowed users get 200, forbidden users get 403.
- An instructor cannot edit another instructor's course (with a test).

**Laravel concepts:** authentication, email verification, policies, gates, middleware, rate limiting, CSRF, attributes.

---

## Phase 3: The web app with Livewire (about 12 to 15 hours)

**Goal:** a usable product from start to finish.

**Instructor side**
- [ ] A course builder with Livewire **form objects** and validation.
- [ ] **Drag-and-drop reordering** of sections and lessons, saved with one query.
- [ ] Uploads: course thumbnail (resized in a **queued job**) and lesson PDFs, stored on a disk you configure (local now, S3-compatible later). Validate MIME type and size.
- [ ] The instructor controls the course's stages: draft → published → archived. Publishing is blocked until the course has a description, a thumbnail, at least one section and one lesson (checked in code).
- [ ] Archived courses accept no new enrollments, but enrolled students keep access.
- [ ] Students can **report** a course, lesson, comment or review (the polymorphic `reports` table).

**Student side**
- [ ] A **course catalog** with filters (category, difficulty, tag), sorting, and pagination using query strings.
- [ ] A course page with sections and lessons, enrollment, and a progress bar.
- [ ] A **lesson player**: video or text, "Mark complete", and next/previous navigation.
- [ ] A **quiz**: timed, saves answers as you go, shows the score, and allows only N attempts (enforced in the policy).
- [ ] **Comments and Q&A** on lessons with replies, using the polymorphic `Comment` model.
- [ ] Reviews: 1 to 5 stars, only after finishing 50% of the course.
- [ ] A **"My learning" dashboard**.

**Definition of done**
- A brand-new student can register, enroll, finish a lesson, pass a quiz and leave a review without ever seeing an error page.
- Livewire component tests cover the course builder and the quiz.

**Laravel concepts:** Livewire components, form objects, validation, file storage, pagination, Blade components and layouts.

---

## Phase 4: Outside API integrations (about 10 to 12 hours)

**Goal:** learn to use outside APIs the professional way.

**Architecture (follow this pattern for every API)**
```
app/Services/OpenTrivia/OpenTriviaClient.php   ← the only class that calls the API
app/Services/OpenTrivia/Data/TriviaQuestion.php ← DTO (readonly class)
app/Services/OpenTrivia/Exceptions/...
config/services.php                             ← base URLs, keys, timeouts
```

**Tasks**
- [ ] **Open Trivia DB:** an Artisan command `quiz:import {category} {amount}` that dispatches a **job batch**, with a progress bar in the UI. Handle the API's own response codes and its rate limit.
- [ ] **Open Library:** a "Recommended books" box on each course page, built from the course tags. Cache it for 24 hours.
- [ ] **Wikipedia:** build the client now (search for an article, then get its summary), with caching and tests. Nothing in the UI uses it yet: the AI tutor uses it as a tool in Phase 7. Cache each summary for 7 days so the tutor doesn't call Wikipedia for the same term twice.
- [ ] **ZenQuotes:** a "Quote of the day" widget on the student dashboard. The API allows only a few requests every 30 seconds, so the page never calls it directly: the scheduler fetches the quote once a day and caches it (Phase 5).
- [ ] **Free Dictionary:** selecting a word in a lesson opens a definition pop-up (a Livewire component), cached for each word.
- [ ] **YouTube Data API:** a video search modal in the lesson editor that stores the video ID and duration.
- [ ] For every client: `timeout()`, `retry()` with backoff, `Cache::remember` / `Cache::flexible`, a fallback that still renders the page when the API is down, and logging.
- [ ] Use `Http::pool()` at least once, for example to load book recommendations for several course tags at the same time.

**Definition of done**
- Every client has tests with `Http::fake()` for success, failure and timeout.
- Turn off your Wi-Fi: every page still loads, with a friendly "content unavailable" message.

**Laravel concepts:** HTTP client, service classes, DTOs, caching, Artisan commands, job batches, handling errors from outside services.

---

## Phase 5: Events, queues, scheduler, notifications (about 8 to 10 hours)

**Goal:** move slow work off the request and automate the platform.

**Tasks**
- [ ] Events: `StudentEnrolled`, `LessonCompleted`, `QuizPassed`, `CourseCompleted`, `CoursePublished`.
- [ ] **Queued listeners**: update progress, send notifications, issue certificates.
- [ ] Generate a **certificate PDF** with a unique verification code, available at a public `/certificates/{code}` page.
- [ ] Notifications through **mail, database and broadcast** (welcome, enrolled, course published, certificate ready, instructor approved). Add a notification bell in the header.
- [ ] Use **Horizon** (Redis) to watch the queues.
- [ ] Use the **Laravel 13 queue routing** (`Queue::route(...)`) to send heavy jobs (PDFs, embeddings, imports) to their own queue.
- [ ] Use the **job attributes** for tries, backoff and timeout on at least two jobs, and make one long job *interruptible* so it saves its state when the worker shuts down.
- [ ] **Scheduler** tasks:
  - [ ] Every day: fetch and cache the "Quote of the day".
  - [ ] Every day: remind students who have been inactive for 7 days.
  - [ ] Every week: email each instructor a summary of their students' progress.
  - [ ] Every day: `model:prune`.
- [ ] A failed-jobs workflow: retry failed jobs from Horizon, and get an alert when a job fails too often.

**Definition of done**
- Finishing the last lesson of a course leads, without anyone acting, to a certificate, an email and a database notification.
- Tests use `Event::fake()`, `Queue::fake()`, `Notification::fake()` and `Bus::fake()`.

**Laravel concepts:** events and listeners, queues, Horizon, job batches and chains, scheduler, notifications, mail and Mailables, PDF generation.

---

## Phase 6: Realtime with Reverb (about 5 to 6 hours)

**Goal:** live updates without refreshing the page.

**Tasks**
- [ ] Install **Reverb** and Laravel Echo.
- [ ] A **private channel** per user: the notification bell updates live.
- [ ] A **presence channel** per lesson that shows "5 students are here now".
- [ ] Live **lesson Q&A**: new comments appear instantly for everyone on the lesson.
- [ ] Instructor dashboard: a live counter when someone enrolls.
- [ ] Write **channel authorization** in `routes/channels.php`, with tests.

**Definition of done**
- With two browsers side by side, a comment posted in one appears in the other in under a second.

**Laravel concepts:** broadcasting, Reverb, private and presence channels, channel authorization, Livewire with Echo.

---

## Phase 7: Search and the AI tutor (about 10 to 12 hours)

**Goal:** the standout feature, built with what is new in Laravel 13.

**Tasks**
- [ ] **Scout** for catalog search, starting with the database driver.
- [ ] **Embeddings pipeline:** when a lesson is saved, a queued job splits its text into chunks, creates an embedding for each chunk with the AI SDK, and stores each vector in `lesson_chunks` as a JSON column, cast to an array.
- [ ] **Semantic search on MySQL:** "Find lessons about…". Write a `VectorSearch` service that loads the chunks of one course, computes **cosine similarity in PHP**, and returns the top 5. This is fine for a few thousand chunks, and you learn how vector search actually works.
  - [ ] Keep it behind an interface (`VectorStore`) so you could swap in a real vector store later, such as Meilisearch's hybrid search, without changing the tutor code.
  - [ ] Cache each course's vectors so you don't load them from the database on every question.
- [ ] **AI tutor agent**, a class built with the AI SDK:
  - [ ] It answers **only from the content of the course the student is enrolled in** (retrieve the nearest chunks, then answer).
  - [ ] It has **tools**: `searchCourseContent`, `getWikipediaSummary` (your Phase 4 client; the tutor calls it only when the course content doesn't answer the question, and says that the answer came from Wikipedia), and `defineWord`.
  - [ ] **Streams** the answer into a Livewire chat component.
  - [ ] Keeps conversation history in the database.
- [ ] **AI quiz generator:** an instructor clicks "Generate 5 questions from this lesson" and gets structured output saved as draft `Question` records to review.
- [ ] **Limits and costs:** a rate limit per user (for example 30 messages a day), and token usage logged for each request.

**Definition of done**
- Asking the tutor about something outside the course gets a polite "not covered in this course" reply.
- Tests use the AI SDK's testing fakes, with no real API calls.

**Laravel concepts:** Laravel AI SDK (agents, tools, embeddings, structured output, streaming), Scout, vector search, rate limiting.

---

## Phase 8: The mobile-ready API (about 10 to 12 hours)

**Goal:** a clean, versioned, documented API that a mobile app could use tomorrow.

**Endpoints (`/api/v1`)**
| Method | Endpoint | Notes |
|---|---|---|
| POST | `/auth/register`, `/auth/login`, `/auth/logout` | Issue and revoke **Sanctum** tokens, with a device name |
| GET | `/me` | The current user and their stats |
| GET | `/courses` | Filters, sorting, `include=instructor,tags`, pagination |
| GET | `/courses/{slug}` | Sections and lessons, with lock status |
| POST | `/courses/{course}/enroll` | |
| GET | `/lessons/{lesson}` | Lesson content and attachments |
| POST | `/lessons/{lesson}/complete` | |
| GET/POST | `/quizzes/{quiz}/attempts` | Start, answer and submit |
| GET | `/me/certificates` | Includes a PDF URL |
| POST | `/tutor/messages` | The AI tutor (with rate limits) |
| GET | `/notifications` · POST `/notifications/{id}/read` | |

**Tasks**
- [ ] Sanctum **token abilities**, e.g. `courses:read` and `tutor:use`.
- [ ] **API Resources** for every model, and **JSON:API resources** for the courses endpoints so you learn both styles.
- [ ] One consistent **error format** (validation errors, 401, 403, 404, 429) via exception rendering in `bootstrap/app.php`.
- [ ] **Rate limits** per token and per route group.
- [ ] Reuse the same **policies** and **actions** as the web app, so there is no duplicated business logic. Pull shared logic into `app/Actions/*`.
- [ ] Generate API documentation with **Scribe** at `/docs`.
- [ ] Add a **Postman or Bruno** collection to the repo.

**Definition of done**
- Every endpoint has feature tests for success, validation errors, unauthenticated access and forbidden access.
- The web app and the API call the **same** Action classes for enroll, complete and submit-quiz.

**Laravel concepts:** Sanctum, API resources, JSON:API, versioning, exception handling, the Actions pattern, API documentation.

---

## Phase 9: Admin, performance and observability (about 6 to 8 hours)

**Tasks**
- [ ] An **admin dashboard**: user management, instructor approvals, a **reports queue** (dismiss a report, or suspend the course with a reason the instructor can see), and statistics (enrollments a week, completion rate, most popular courses). Build it with Livewire, or use Filament as an extra learning goal.
- [ ] **Pulse** for production-style monitoring, and **Telescope** in local only.
- [ ] Hunt down every N+1 query (lazy loading is already blocked), and add indexes wherever Telescope shows slow queries.
- [ ] Cache expensive dashboard numbers, and use `Cache::touch()` to extend hot keys.
- [ ] Use `chunkById` / `lazy()` for the weekly summary job.
- [ ] Use structured logging with a separate log channel for outside API calls.
- [ ] Check that the health route `/up` works.

**Definition of done**
- The catalog page runs **10 or fewer queries** (check with Debugbar or Telescope).
- The admin dashboard loads in under 300 ms on the seeded data.

---

## Phase 10: Hardening, testing and polish (about 6 to 8 hours)

**Tasks**
- [ ] **Pest architecture tests**: controllers don't call `DB::` directly, models don't depend on HTTP, services are final, and so on.
- [ ] **Browser tests** (Pest browser testing or Dusk) for: register → enroll → complete → certificate.
- [ ] Raise Larastan to **level 6 or higher**.
- [ ] Reach **at least 80% test coverage** on `app/Actions`, `app/Services` and `app/Policies`.
- [ ] Security checklist: mass assignment, upload validation, authorization on every route, rate limits, no secrets in the repo, and `composer audit` clean.
- [ ] Finish the README: screenshots, architecture overview, list of APIs, how to run, demo accounts.
- [ ] Record a 2 to 3 minute demo video or GIF for your portfolio.

**Definition of done**
- CI is green with Pint, Larastan, unit, feature, architecture and browser tests.
- A stranger could clone the repo and run it from the README alone.

---

## 5. Suggested timeline (at 10 to 20 hours a week)

| Week | Phases |
|---|---|
| 1 | Phase 0 + Phase 1 |
| 2 | Phase 2 + Phase 3 |
| 3 | Phase 4 + Phase 5 |
| 4 | Phase 6 + Phase 7 |
| 5 | Phase 8 |
| 6 | Phase 9 + Phase 10 |

If you fall behind, **cut scope, not quality**: drop a feature, but never skip the tests for the features you keep.

## 6. Final outcomes (what you will have at the end)

1. A working, tested Laravel 13 app that covers about 95% of what Laravel developers use day to day.
2. Real-world practice with **6 outside APIs**, plus the AI SDK, built in a way that keeps working when an API fails.
3. A **versioned, documented API** ready for a mobile app.
4. A CI pipeline and code-quality setup you can copy into every future project.
5. A portfolio project with a README and demo to replace Ghiras/Darssly while they are offline.
6. A `JOURNAL.md` of what you relearned, useful in interviews.

## 7. Laravel features covered

| Feature | Phase |
|---|---|
| Migrations, Eloquent, relationships, enums, scopes, observers, factories, seeders, pruning | 1 |
| Model, controller and job **attributes** (new in L13) | 1, 2, 5 |
| Auth, email verification, passkeys or 2FA, policies, gates, middleware | 2 |
| CSRF / `PreventRequestForgery`, rate limiting | 2, 8 |
| Livewire, form objects, validation, Blade components, file storage | 3 |
| HTTP client, caching, Artisan commands, job batches | 4 |
| Events, listeners, queues, Horizon, **queue routing** (L13), scheduler, notifications, mail | 5 |
| Broadcasting, Reverb, presence channels | 6 |
| Scout, **AI SDK**, embeddings, vector search (built yourself on MySQL) | 7 |
| Sanctum, API resources, **JSON:API resources** (L13), versioning, API docs | 8 |
| Pulse, Telescope, query optimization, `Cache::touch()` (L13), logging | 9 |
| Pest (unit, feature, architecture, browser tests), Larastan, Pint, CI | 0, 10 |

## 8. Out of scope for now (possible later)

- Arabic/English localization with a right-to-left layout
- Payments with Cashier (Stripe test mode)
- Real deployment (VPS with Forge, or Laravel Cloud)
- Multi-tenancy (one platform shared by several schools)
- A mobile app on top of the Phase 8 API (Flutter or React Native)
