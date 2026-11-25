<?php

use App\Http\Controllers\Api\AlbumController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlackjackController;
use App\Http\Controllers\Api\BlockController;
use App\Http\Controllers\Api\BlackjackLobbyController;
use App\Http\Controllers\Api\ChallengeController;
use App\Http\Controllers\Api\CheckersController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\CounterController;
use App\Http\Controllers\Api\CounterEntryController;
use App\Http\Controllers\Api\FineController;
use App\Http\Controllers\Api\FlashController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\GroupContractController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\GroupMemberController;
use App\Http\Controllers\Api\KarmaHistoryController;
use App\Http\Controllers\Api\LikeController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\LostItemController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\NotificationPreferenceController;
use App\Http\Controllers\Api\PhotoChainController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PlanMessageController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\PushTokenController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RouletteController;
use App\Http\Controllers\Api\SlotsController;
use App\Http\Controllers\Api\SocialGameController;
use App\Http\Controllers\Api\SosController;
use App\Http\Controllers\Api\StreakController;
use App\Http\Controllers\Api\VoteController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::get('/push-subscriptions/vapid-public-key', [PushSubscriptionController::class, 'vapidPublicKey']);

Route::middleware('throttle:auth')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // Deliberately NOT behind the 'verified' gate below — the frontend needs these to even find
    // out whether the account is verified yet (me), to let the person sign out regardless
    // (logout), and to let them ask for a new link (resend) before they've clicked one.
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::patch('/auth/me', [AuthController::class, 'updateMe']);
    Route::post('/auth/email/resend', [AuthController::class, 'resendVerification']);
});

Route::middleware(['auth:sanctum', 'throttle:api', 'verified'])->group(function () {
    Route::get('/streak', [StreakController::class, 'status']);

    Route::get('/groups', [GroupController::class, 'index']);
    Route::post('/groups', [GroupController::class, 'store']);
    Route::get('/groups/{group}', [GroupController::class, 'show']);
    Route::patch('/groups/{group}', [GroupController::class, 'update']);
    Route::delete('/groups/{group}', [GroupController::class, 'destroy']);
    Route::post('/groups/{group}/invite/regenerate', [GroupController::class, 'regenerateInvite']);

    Route::middleware('throttle:join')->post('/groups/join', [GroupController::class, 'join']);

    Route::get('/groups/{group}/members', [GroupMemberController::class, 'index']);
    Route::patch('/groups/{group}/members/{member}', [GroupMemberController::class, 'updateRole']);
    Route::patch('/groups/{group}/members/{member}/nickname', [GroupMemberController::class, 'updateNickname']);
    Route::patch('/groups/{group}/members/{member}/karma', [GroupMemberController::class, 'updateKarma']);
    Route::delete('/groups/{group}/members/{member}', [GroupMemberController::class, 'destroy']);
    Route::patch('/groups/{group}/wallpaper-visibility', [GroupMemberController::class, 'updateWallpaperVisibility']);

    Route::patch('/groups/{group}/location-sharing', [LocationController::class, 'updateSharing']);
    Route::post('/groups/{group}/location', [LocationController::class, 'update']);
    Route::get('/groups/{group}/locations', [LocationController::class, 'index']);
    Route::post('/groups/{group}/sos', [SosController::class, 'trigger']);

    Route::get('/groups/{group}/counters', [CounterController::class, 'index']);
    Route::post('/groups/{group}/counters', [CounterController::class, 'store']);
    Route::get('/groups/{group}/counters/ranking', [CounterController::class, 'groupRanking']);
    Route::middleware('throttle:economy')->group(function () {
        Route::post('/groups/{group}/games/claim', [GameController::class, 'claim']);
        Route::post('/groups/{group}/blackjack/start', [BlackjackController::class, 'start']);
        Route::post('/blackjack-games/{game}/hit', [BlackjackController::class, 'hit']);
        Route::post('/blackjack-games/{game}/stand', [BlackjackController::class, 'stand']);
        Route::post('/groups/{group}/roulette/spin', [RouletteController::class, 'spin']);
        Route::post('/groups/{group}/slots/spin', [SlotsController::class, 'spin']);
        Route::post('/checkers-games/{game}/move', [CheckersController::class, 'move']);
        Route::post('/checkers-games/{game}/resign', [CheckersController::class, 'resign']);
        Route::post('/groups/{group}/album/packs', [AlbumController::class, 'openPack']);
        Route::post('/groups/{group}/album/free-pack', [AlbumController::class, 'freePack']);
    });

    Route::get('/groups/{group}/blackjack/active', [BlackjackController::class, 'active']);

    Route::get('/groups/{group}/blackjack/lobby', [BlackjackLobbyController::class, 'show']);
    Route::post('/groups/{group}/blackjack/lobby/join', [BlackjackLobbyController::class, 'join']);
    Route::post('/groups/{group}/blackjack/lobby/leave', [BlackjackLobbyController::class, 'leave']);

    Route::get('/groups/{group}/social-games/active', [SocialGameController::class, 'active']);
    Route::post('/groups/{group}/social-games', [SocialGameController::class, 'store']);
    Route::post('/social-games/{game}/join', [SocialGameController::class, 'join']);
    Route::post('/social-games/{game}/leave', [SocialGameController::class, 'leave']);
    Route::post('/social-games/{game}/start', [SocialGameController::class, 'start']);
    Route::get('/social-games/{game}/me', [SocialGameController::class, 'me']);
    Route::post('/social-games/{game}/night-action', [SocialGameController::class, 'nightAction']);
    Route::post('/social-games/{game}/vote', [SocialGameController::class, 'vote']);
    Route::post('/social-games/{game}/advance', [SocialGameController::class, 'advance']);

    Route::get('/groups/{group}/checkers/mine', [CheckersController::class, 'mine']);
    Route::get('/groups/{group}/checkers/open', [CheckersController::class, 'open']);
    Route::post('/groups/{group}/checkers/search', [CheckersController::class, 'search']);
    Route::post('/groups/{group}/checkers/play-ai', [CheckersController::class, 'playAi']);
    Route::post('/checkers-games/{game}/cancel', [CheckersController::class, 'cancel']);
    Route::post('/checkers-games/{game}/join', [CheckersController::class, 'join']);
    Route::get('/counters/{counter}', [CounterController::class, 'show']);
    Route::patch('/counters/{counter}', [CounterController::class, 'update']);
    Route::delete('/counters/{counter}', [CounterController::class, 'destroy']);
    Route::get('/counters/{counter}/entries', [CounterEntryController::class, 'index']);
    Route::post('/counters/{counter}/entries', [CounterEntryController::class, 'store']);

    Route::get('/groups/{group}/posts', [PostController::class, 'index']);
    Route::post('/groups/{group}/posts', [PostController::class, 'store']);
    Route::get('/posts/{post}', [PostController::class, 'show']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);
    Route::post('/posts/{post}/comments', [CommentController::class, 'store']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    Route::post('/posts/{post}/like', [LikeController::class, 'store']);
    Route::delete('/posts/{post}/like', [LikeController::class, 'destroy']);
    Route::post('/posts/{post}/reveal-author', [PostController::class, 'revealAuthor']);

    Route::middleware('throttle:uploads')->post('/media', [MediaController::class, 'store']);

    Route::get('/groups/{group}/flashes', [FlashController::class, 'index']);
    Route::post('/groups/{group}/flashes', [FlashController::class, 'store']);
    Route::post('/flashes/{flash}/view', [FlashController::class, 'markViewed']);
    Route::get('/flashes/{flash}/viewers', [FlashController::class, 'viewers']);
    Route::delete('/flashes/{flash}', [FlashController::class, 'destroy']);

    Route::get('/groups/{group}/photo-chains', [PhotoChainController::class, 'index']);
    Route::post('/groups/{group}/photo-chains', [PhotoChainController::class, 'store']);

    Route::get('/groups/{group}/votes', [VoteController::class, 'index']);
    Route::post('/groups/{group}/votes', [VoteController::class, 'store']);
    Route::get('/votes/{vote}', [VoteController::class, 'show']);
    Route::post('/votes/{vote}/respond', [VoteController::class, 'respond']);

    Route::get('/groups/{group}/fines', [FineController::class, 'index']);
    Route::post('/groups/{group}/fines', [FineController::class, 'store']);
    Route::post('/fines/{fine}/accept', [FineController::class, 'accept']);
    Route::post('/fines/{fine}/appeal', [FineController::class, 'appeal']);

    Route::get('/groups/{group}/contract', [GroupContractController::class, 'show']);
    Route::put('/groups/{group}/contract', [GroupContractController::class, 'update']);
    Route::post('/groups/{group}/contract/accept', [GroupContractController::class, 'accept']);

    Route::get('/groups/{group}/lost-items', [LostItemController::class, 'index']);
    Route::post('/groups/{group}/lost-items', [LostItemController::class, 'store']);
    Route::post('/lost-items/{item}/recover', [LostItemController::class, 'markRecovered']);

    Route::get('/groups/{group}/challenges', [ChallengeController::class, 'index']);
    Route::post('/groups/{group}/challenges', [ChallengeController::class, 'store']);
    Route::post('/challenges/{challenge}/complete', [ChallengeController::class, 'complete']);

    Route::get('/groups/{group}/album/photos', [AlbumController::class, 'photos']);
    Route::get('/groups/{group}/album/collection', [AlbumController::class, 'collection']);
    Route::post('/groups/{group}/album/photos', [AlbumController::class, 'uploadPhoto']);
    Route::delete('/groups/{group}/album/photos/{photo}', [AlbumController::class, 'deletePhoto']);
    Route::get('/groups/{group}/karma-history', [KarmaHistoryController::class, 'index']);
    Route::get('/groups/{group}/album/trades', [AlbumController::class, 'trades']);
    Route::post('/groups/{group}/album/trades', [AlbumController::class, 'proposeTrade']);
    Route::post('/album-trades/{trade}/respond', [AlbumController::class, 'respondTrade']);
    Route::post('/album-trades/{trade}/cancel', [AlbumController::class, 'cancelTrade']);

    Route::get('/groups/{group}/plans', [PlanController::class, 'index']);
    Route::post('/groups/{group}/plans', [PlanController::class, 'store']);
    Route::patch('/plans/{plan}', [PlanController::class, 'update']);
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy']);
    Route::get('/plans/{plan}/ics-link', [PlanController::class, 'icsLink']);
    Route::get('/plans/{plan}/messages', [PlanMessageController::class, 'index']);
    Route::post('/plans/{plan}/messages', [PlanMessageController::class, 'store']);

    Route::get('/blocks', [BlockController::class, 'index']);
    Route::post('/users/{user}/block', [BlockController::class, 'store']);
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy']);

    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/groups/{group}/reports', [ReportController::class, 'index']);
    Route::post('/reports/{report}/review', [ReportController::class, 'markReviewed']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    Route::get('/notification-preferences', [NotificationPreferenceController::class, 'index']);
    Route::put('/notification-preferences/{eventType}', [NotificationPreferenceController::class, 'update']);

    Route::post('/push-tokens', [PushTokenController::class, 'store']);
    Route::delete('/push-tokens', [PushTokenController::class, 'destroy']);

    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy']);

    // Laravel's default /broadcasting/auth route runs on the "web" (session)
    // middleware group; this app is a pure token API (Ionic/Angular via
    // Sanctum bearer tokens, no cookies), so it needs its own auth:sanctum
    // variant for Echo to authorize private channel subscriptions.
    Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
        return Broadcast::auth($request);
    });
});

// Not behind auth:sanctum on purpose: calendar apps (iOS/macOS Calendar,
// Google Calendar's importer) open this URL themselves and can't attach a
// bearer token. The signature (from PlanController::icsLink) is what
// authorizes it instead — see PlanController::ics().
Route::get('/plans/{plan}/ics', [PlanController::class, 'ics'])->name('plans.ics')->middleware('signed');

// Not behind auth:sanctum on purpose: this is the link inside the verification email itself,
// opened straight from the person's mail client — no bearer token to attach. The signature
// (generated by QueuedVerifyEmail/VerifyEmail) is what authorizes it instead.
Route::get('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware('signed')
    ->name('verification.verify');
