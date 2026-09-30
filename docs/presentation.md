# Simple Finance presentation content

Use this content in the eight-slide **CSC235 Presentation (Team N)** template. Replace team placeholders before submitting. The other attached deck contains generic finance infographics and placeholder planet text, so no claims or financial figures were taken from it.

## Slide 1 — Simple Finance

Income and expense tracker

CSC235 · Team [confirm team number]

[Add every team member's full name]

## Slide 2 — Description

Simple Finance is a web app for recording income and everyday expenses. Each person creates an account and sees their own records. The dashboard shows monthly income, expenses, and the remaining balance.

The frontend uses HTML, CSS, and JavaScript. A small Node.js server saves records in SQLite.

## Slide 3 — Motivation

Suggested motivation for the team to review:

Small purchases can be difficult to keep track of. We wanted a simple place to enter spending and see how it compares with income. A finance tracker also lets us practice forms, JavaScript events, authentication, and database relationships in one project.

## Slide 4 — Supported features

| Basic system | Front end users | Administrators |
| --- | --- | --- |
| Registration and login | Add income and expenses | View registered accounts |
| SQLite data storage | Edit and delete own records | See account roles |
| Form validation | Filter by month and category | See transaction counts |
| Responsive layout | View balance and spending totals | Use the regular tracking features |
| Session-based access | Sign out | Role assigned by terminal command |

## Slide 5 — Entity-relationship diagram: authentication

The user account is stored in SQLite. Sessions are temporary records in a server-side JavaScript Map, not a SQLite table. `role` is a users column, not a separate role entity.

```mermaid
erDiagram
    USERS ||--o{ SESSIONS : "has temporary"
    USERS {
        integer id PK
        text name
        text email UK
        text password_hash
        text role
    }
    SESSIONS {
        string token PK
        integer userId FK
        number expires
    }
```

One user may have multiple active sessions. A random token connects the browser's cookie to the session. The server looks up the account on protected requests.

## Slide 6 — Entity-relationship diagram: finance records

```mermaid
erDiagram
    USERS ||--o{ TRANSACTIONS : owns
    USERS {
        integer id PK
        text name
        text email UK
        text password_hash
        text role
    }
    TRANSACTIONS {
        integer id PK
        integer user_id FK
        text description
        integer amount_cents
        text type
        text category
        text date
    }
```

One user can own many transactions. Each transaction belongs to exactly one user. Type is income or expense. Category is stored directly as text from a fixed list. Totals are calculated from transactions rather than stored separately.

## Slide 7 — Flow diagram: authentication

```mermaid
flowchart TD
    A[Open app] --> B{Active session?}
    B -->|Yes| G[Dashboard]
    B -->|No| C[Sign in or register]
    C --> D{Existing account?}
    D -->|No| E[Validate and save account]
    E --> F[Enter email and password]
    D -->|Yes| F
    F --> H{Password matches?}
    H -->|No| I[Show error]
    I --> F
    H -->|Yes| J[Create session and cookie]
    J --> G
    G --> K[Sign out]
    K --> L[Delete session and cookie]
    L --> C
```

Invalid registration input returns an error for correction. Registration creates an ordinary user, and the new user signs in afterward. A session also ends when it expires or the server restarts.

## Slide 8 — Proposed timeline

This is a proposed five-week schedule, not a record of completed team work. Replace the dates with your class schedule.

| Task | Week 1 | Week 2 | Week 3 | Week 4 | Week 5 |
| --- | --- | --- | --- | --- | --- |
| Agree on scope and database | Work | | | | |
| Build HTML and CSS | Work | Work | | | |
| Add registration and login | | Work | Work | | |
| Add transaction features | | | Work | Work | |
| Test and fix problems | | | | Work | Work |
| Prepare slides and practice | | | | | Work |

For a Gantt rendering, the following dates are placeholders:

```mermaid
gantt
    title Proposed five-week plan — adjust dates
    dateFormat YYYY-MM-DD
    axisFormat %b %d
    Scope and database :a, 2026-10-01, 7d
    HTML and CSS :b, 2026-10-01, 14d
    Registration and login :c, 2026-10-08, 14d
    Transactions and totals :d, 2026-10-15, 14d
    Testing and fixes :e, 2026-10-22, 14d
    Slides and practice :f, 2026-10-29, 7d
```
