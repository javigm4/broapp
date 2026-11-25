# BroApp

A private social app for groups of friends. Each group gets its own feed, shared photo album, plans with group chat, counters and rankings, votes, fines, challenges, a karma system and a set of mini-games, all updated in real time.

Monorepo with two projects:

| Folder | Stack |
|---|---|
| [`backend/`](backend) | Laravel 12 (PHP 8.2), Sanctum (token auth), Reverb (WebSockets), queues and scheduled jobs |
| [`frontend/`](frontend) | Ionic 9 + Angular 22, Capacitor 8 (Android), Laravel Echo, Leaflet |

## Features

- **Groups:** invite links, roles, group contract, member moderation (blocks and reports).
- **Feed:** posts, comments, likes, an archive of past posts, flashes (ephemeral photos), photo chains.
- **Album:** shared photo uploads to S3-compatible storage (Cloudflare R2).
- **Plans:** event planning with a per-plan group chat.
- **Counters and rankings:** custom group counters with history and leaderboards.
- **Votes, fines and challenges:** group polls, fines between members, and auto-generated daily challenges.
- **Karma:** points earned through activity, with history and streaks. Karma is the currency for the games.
- **Mini-games:** roulette (European, with an animated wheel and straight/split/outside bets), blackjack with lobbies, slots, checkers, hangman, memory, snake, plus social games such as "Most likely to" and "Never have I ever".
- **Location:** opt-in proximity alerts and an SOS alert to the group.
- **Notifications:** real-time updates via WebSockets, push notifications, per-user preferences and engagement reminders.

The backend has a feature-test suite (PHPUnit) covering auth, groups, posts, plans, votes, fines, location, notifications and more.

## Running locally

### Backend

```bash
cd backend
composer install
cp .env.example .env        # then fill in DB, mail, storage, etc.
php artisan key:generate
php artisan migrate --seed
php artisan serve           # API on http://localhost:8000
php artisan reverb:start    # WebSocket server
php artisan queue:work      # background jobs
php artisan test            # run the test suite
```

The seeder creates a demo user `dev@broapp.test` / `password123` and a demo group.

### Frontend

```bash
cd frontend
npm install
npm start                   # http://localhost:4200, points to the local API
```

Set `src/environments/environment.ts` (dev) and `environment.prod.ts` (prod) to your API URL and Reverb key.

Android build:

```bash
npm run build
npx cap sync android
npx cap open android
```

## Author

Javier Guerrero Montero
