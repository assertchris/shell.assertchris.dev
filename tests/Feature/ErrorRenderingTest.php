<?php

use App\Exceptions\Calendar\CalendarUnavailableException;
use App\Exceptions\GitHub\GitHubAuthException;
use App\Exceptions\GitHub\GitHubClientException;
use App\Exceptions\GitHub\GitHubRateLimitException;
use App\Exceptions\GitHub\GitHubScopeException;
use App\Exceptions\Linear\LinearNotFoundException;
use App\Exceptions\Mailbox\MailboxUnavailableException;
use App\Exceptions\Slack\SlackUnavailableException;
use Illuminate\Support\Facades\Route;

dataset('rendered exceptions', [
    'github auth' => [fn () => new GitHubAuthException('secret'), 401, 'GitHub authentication failed.'],
    'github scope' => [fn () => new GitHubScopeException('secret'), 403, 'GitHub token lacks the required scope.'],
    'github client' => [fn () => new GitHubClientException('GitHub API error: 500 secret'), 502, 'GitHub API error.'],
    'linear not found' => [fn () => new LinearNotFoundException('Entity not found secret'), 404, 'Not found.'],
    'slack' => [fn () => new SlackUnavailableException('invalid_auth'), 503, 'Slack API unavailable.'],
    'mailbox' => [fn () => new MailboxUnavailableException('imap secret'), 503, 'Unable to connect to mailbox.'],
    'calendar' => [fn () => new CalendarUnavailableException('google secret'), 503, 'Calendar unavailable.'],
]);

it('renders typed exceptions as a fixed error body', function (Closure $make, int $status, string $message) {
    Route::get('/_test/error', fn () => throw $make());

    $this->getJson('/_test/error')
        ->assertStatus($status)
        ->assertExactJson(['error' => $message]);
})->with('rendered exceptions');

it('renders a github rate limit with Retry-After', function () {
    Route::get('/_test/rate-limit', fn () => throw new GitHubRateLimitException(42));

    $this->getJson('/_test/rate-limit')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '42')
        ->assertExactJson(['error' => 'GitHub rate limit exceeded.']);
});
