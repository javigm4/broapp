<?php

return [
    /*
     * Minimum age (in years) required to register an account.
     * Assumption: no figure was specified in the product spec, 16 is used as
     * a common baseline for apps that handle live location data.
     */
    'min_age' => (int) env('BROAPP_MIN_AGE', 16),

    /*
     * How long a Sanctum personal access token stays valid, in minutes.
     * Assumption: not specified in the spec; 30 days balances "not logging
     * everyone out constantly" against "tokens should expire" (security req #4).
     */
    'token_expiration_minutes' => (int) env('BROAPP_TOKEN_EXPIRATION_MINUTES', 60 * 24 * 30),

    /*
     * How close two opted-in members must be (in meters) to trigger the
     * first proximity alert (Phase 8). A closer alert then re-fires every
     * additional 100m they close (400, 300, 200, 100 — see ProximityService).
     */
    'proximity_alert_meters' => (int) env('BROAPP_PROXIMITY_ALERT_METERS', 500),

    /*
     * Karma cost to open one sticker pack in a group's photo album.
     */
    'album_pack_karma_cost' => (int) env('BROAPP_ALBUM_PACK_COST', 20),

    /*
     * Max karma a single blackjack hand can wager — keeps one reckless hand
     * from wiping out someone's whole karma balance.
     */
    'blackjack_max_bet' => (int) env('BROAPP_BLACKJACK_MAX_BET', 1000),

    /*
     * Max karma per slots spin.
     */
    'slots_max_bet' => (int) env('BROAPP_SLOTS_MAX_BET', 300),

    /*
     * Max karma a single user can earn per group per day from the mini-game
     * reward endpoint (GameController::claim). That endpoint trusts the
     * client's claimed level/score, so this is the only real backstop
     * against a scripted client farming unlimited karma.
     */
    'game_karma_daily_cap' => (int) env('BROAPP_GAME_KARMA_DAILY_CAP', 40),

    /*
     * Where the password-reset email link should point — this is a pure API
     * backend with no Blade views, so Laravel's default reset-link route
     * doesn't apply; the link must land on the Angular app instead.
     */
    'frontend_url' => env('BROAPP_FRONTEND_URL', 'http://localhost:4200'),
];
