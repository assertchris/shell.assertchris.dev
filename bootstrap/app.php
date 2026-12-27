<?php

use App\Exceptions\Calendar\CalendarUnavailableException;
use App\Exceptions\GitHub\GitHubAuthException;
use App\Exceptions\GitHub\GitHubClientException;
use App\Exceptions\GitHub\GitHubRateLimitException;
use App\Exceptions\GitHub\GitHubScopeException;
use App\Exceptions\LaravelCloud\LaravelCloudAuthException;
use App\Exceptions\LaravelCloud\LaravelCloudClientException;
use App\Exceptions\LaravelCloud\LaravelCloudRateLimitException;
use App\Exceptions\Linear\LinearAuthException;
use App\Exceptions\Linear\LinearClientException;
use App\Exceptions\Linear\LinearNotFoundException;
use App\Exceptions\Linear\LinearRateLimitException;
use App\Exceptions\Mailbox\MailboxUnavailableException;
use App\Exceptions\Slack\SlackUnavailableException;
use App\Http\Middleware\EnforceTokenIpBinding;
use App\Http\Middleware\EnsureAccountOwnership;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureServiceConnected;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [
            EnforceTokenIpBinding::class,
        ]);

        $middleware->alias([
            'account.owner' => EnsureAccountOwnership::class,
            'permission' => EnsurePermission::class,
            'service.connected' => EnsureServiceConnected::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (GitHubAuthException $e): JsonResponse {
            return response()->json(['error' => 'GitHub authentication failed.'], 401);
        });

        $exceptions->renderable(function (GitHubScopeException $e): JsonResponse {
            return response()->json(['error' => 'GitHub token lacks the required scope.'], 403);
        });

        $exceptions->renderable(function (GitHubRateLimitException $e): JsonResponse {
            return response()->json(['error' => 'GitHub rate limit exceeded.'], 429, ['Retry-After' => $e->retryAfter]);
        });

        $exceptions->renderable(function (GitHubClientException $e): JsonResponse {
            return response()->json(['error' => 'GitHub API error.'], 502);
        });

        $exceptions->renderable(function (SlackUnavailableException $e): JsonResponse {
            return response()->json(['error' => 'Slack API unavailable.'], 503);
        });

        $exceptions->renderable(function (MailboxUnavailableException $e): JsonResponse {
            return response()->json(['error' => 'Unable to connect to mailbox.'], 503);
        });

        $exceptions->renderable(function (CalendarUnavailableException $e): JsonResponse {
            return response()->json(['error' => 'Calendar unavailable.'], 503);
        });

        $exceptions->renderable(function (LaravelCloudAuthException $e): JsonResponse {
            return response()->json(['error' => $e->getMessage()], 401);
        });

        $exceptions->renderable(function (LaravelCloudRateLimitException $e): JsonResponse {
            return response()->json(['error' => $e->getMessage()], 429, ['Retry-After' => $e->retryAfter]);
        });

        $exceptions->renderable(function (LaravelCloudClientException $e): JsonResponse {
            return response()->json(['error' => $e->getMessage()], 502);
        });

        $exceptions->renderable(function (LinearAuthException $e): JsonResponse {
            return response()->json(['error' => $e->getMessage()], 401);
        });

        $exceptions->renderable(function (LinearRateLimitException $e): JsonResponse {
            return response()->json(['error' => $e->getMessage()], 429, ['Retry-After' => $e->retryAfter]);
        });

        $exceptions->renderable(function (LinearClientException $e): JsonResponse {
            return response()->json(['error' => $e->getMessage()], 502);
        });

        $exceptions->renderable(function (LinearNotFoundException $e): JsonResponse {
            return response()->json(['error' => 'Not found.'], 404);
        });
    })->create();
