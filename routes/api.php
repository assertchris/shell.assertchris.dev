<?php

use App\Http\Responders\Api\CreateCalendarEntryResponder;
use App\Http\Responders\Api\DownloadAttachmentResponder;
use App\Http\Responders\Api\GitHub\GetIssueCommentsResponder;
use App\Http\Responders\Api\GitHub\GetIssueResponder;
use App\Http\Responders\Api\GitHub\GetNotificationResponder;
use App\Http\Responders\Api\GitHub\GetPullCommitsResponder;
use App\Http\Responders\Api\GitHub\GetPullFilesResponder;
use App\Http\Responders\Api\GitHub\GetPullRequestedReviewersResponder;
use App\Http\Responders\Api\GitHub\GetPullResponder;
use App\Http\Responders\Api\GitHub\GetPullReviewCommentsResponder;
use App\Http\Responders\Api\GitHub\GetPullReviewsResponder;
use App\Http\Responders\Api\GitHub\GetRepoResponder;
use App\Http\Responders\Api\GitHub\ListIssuesResponder;
use App\Http\Responders\Api\GitHub\ListNotificationsResponder;
use App\Http\Responders\Api\GitHub\ListPullsResponder;
use App\Http\Responders\Api\GitHub\ListRepoIssuesResponder;
use App\Http\Responders\Api\GitHub\ListReposResponder;
use App\Http\Responders\Api\GitHub\ListUserIssuesResponder;
use App\Http\Responders\Api\GitHub\SearchIssuesResponder;
use App\Http\Responders\Api\GitHub\SearchPullsResponder;
// Laravel Cloud
use App\Http\Responders\Api\LaravelCloud\GetApplicationResponder;
use App\Http\Responders\Api\LaravelCloud\GetCacheMetricsResponder;
use App\Http\Responders\Api\LaravelCloud\GetCacheResponder;
use App\Http\Responders\Api\LaravelCloud\GetCommandResponder;
use App\Http\Responders\Api\LaravelCloud\GetDatabaseMetricsResponder;
use App\Http\Responders\Api\LaravelCloud\GetDatabaseResponder;
use App\Http\Responders\Api\LaravelCloud\GetDeploymentLogsResponder;
use App\Http\Responders\Api\LaravelCloud\GetDeploymentResponder;
use App\Http\Responders\Api\LaravelCloud\GetEnvironmentMetricsResponder;
use App\Http\Responders\Api\LaravelCloud\GetEnvironmentResponder;
use App\Http\Responders\Api\LaravelCloud\GetInstanceResponder;
use App\Http\Responders\Api\LaravelCloud\GetOrganizationResponder;
use App\Http\Responders\Api\LaravelCloud\GetUsageResponder;
use App\Http\Responders\Api\LaravelCloud\ListApplicationsResponder;
use App\Http\Responders\Api\LaravelCloud\ListCachesResponder;
use App\Http\Responders\Api\LaravelCloud\ListCommandsResponder;
use App\Http\Responders\Api\LaravelCloud\ListDatabasesResponder;
use App\Http\Responders\Api\LaravelCloud\ListDeploymentsResponder;
use App\Http\Responders\Api\LaravelCloud\ListEnvironmentLogsResponder;
use App\Http\Responders\Api\LaravelCloud\ListEnvironmentsResponder;
use App\Http\Responders\Api\LaravelCloud\ListFailedJobsResponder;
use App\Http\Responders\Api\LaravelCloud\ListInstancesResponder;
use App\Http\Responders\Api\LaravelCloud\ListRegionsResponder;
use App\Http\Responders\Api\LaravelCloud\PauseQueueResponder;
use App\Http\Responders\Api\LaravelCloud\PurgeEdgeCacheResponder;
use App\Http\Responders\Api\LaravelCloud\PurgeQueueResponder;
use App\Http\Responders\Api\LaravelCloud\ResumeQueueResponder;
use App\Http\Responders\Api\LaravelCloud\RetryFailedJobResponder;
use App\Http\Responders\Api\LaravelCloud\RunCommandResponder;
use App\Http\Responders\Api\LaravelCloud\StartEnvironmentResponder;
use App\Http\Responders\Api\LaravelCloud\StopEnvironmentResponder;
// Linear
use App\Http\Responders\Api\Linear\AddIssueLabelResponder as LinearAddIssueLabelResponder;
// Linear: batch A imports (lookups and issues core)
use App\Http\Responders\Api\Linear\ArchiveIssueResponder as LinearArchiveIssueResponder;
use App\Http\Responders\Api\Linear\AssignIssueResponder as LinearAssignIssueResponder;
use App\Http\Responders\Api\Linear\AssignIssueToMeResponder as LinearAssignIssueToMeResponder;
use App\Http\Responders\Api\Linear\ClearParentResponder as LinearClearParentResponder;
use App\Http\Responders\Api\Linear\CreateAttachmentResponder as LinearCreateAttachmentResponder;
use App\Http\Responders\Api\Linear\CreateChildResponder as LinearCreateChildResponder;
use App\Http\Responders\Api\Linear\CreateCommentResponder as LinearCreateCommentResponder;
use App\Http\Responders\Api\Linear\CreateIssueResponder as LinearCreateIssueResponder;
use App\Http\Responders\Api\Linear\CreateLabelResponder as LinearCreateLabelResponder;
use App\Http\Responders\Api\Linear\DeleteCommentResponder as LinearDeleteCommentResponder;
use App\Http\Responders\Api\Linear\GetIssueResponder as LinearGetIssueResponder;
use App\Http\Responders\Api\Linear\GetViewerResponder as LinearGetViewerResponder;
use App\Http\Responders\Api\Linear\ListAttachmentsResponder as LinearListAttachmentsResponder;
use App\Http\Responders\Api\Linear\ListChildrenResponder as LinearListChildrenResponder;
// Linear: batch B imports (issue relations)
use App\Http\Responders\Api\Linear\ListCommentsResponder as LinearListCommentsResponder;
use App\Http\Responders\Api\Linear\ListIssueHistoryResponder as LinearListIssueHistoryResponder;
use App\Http\Responders\Api\Linear\ListLabelsResponder as LinearListLabelsResponder;
use App\Http\Responders\Api\Linear\ListMyIssuesResponder as LinearListMyIssuesResponder;
use App\Http\Responders\Api\Linear\ListTeamsResponder as LinearListTeamsResponder;
use App\Http\Responders\Api\Linear\ListTeamStatesResponder as LinearListTeamStatesResponder;
use App\Http\Responders\Api\Linear\ListUsersResponder as LinearListUsersResponder;
use App\Http\Responders\Api\Linear\MoveIssueResponder as LinearMoveIssueResponder;
use App\Http\Responders\Api\Linear\RemoveIssueLabelResponder as LinearRemoveIssueLabelResponder;
use App\Http\Responders\Api\Linear\SearchIssuesResponder as LinearSearchIssuesResponder;
use App\Http\Responders\Api\Linear\SetParentResponder as LinearSetParentResponder;
use App\Http\Responders\Api\Linear\UnarchiveIssueResponder as LinearUnarchiveIssueResponder;
use App\Http\Responders\Api\Linear\UnassignIssueResponder as LinearUnassignIssueResponder;
use App\Http\Responders\Api\Linear\UpdateCommentResponder as LinearUpdateCommentResponder;
use App\Http\Responders\Api\Linear\UpdateIssueResponder as LinearUpdateIssueResponder;
use App\Http\Responders\Api\ListAccountsResponder;
use App\Http\Responders\Api\ListAttachmentsResponder;
use App\Http\Responders\Api\ListCalendarEntriesResponder;
use App\Http\Responders\Api\ListFoldersResponder;
use App\Http\Responders\Api\ListMessagesResponder;
use App\Http\Responders\Api\ListSlackChannelsResponder;
use App\Http\Responders\Api\ListSlackMessagesResponder;
use App\Http\Responders\Api\ListSlackUsersResponder;
use App\Http\Responders\Api\OpenSlackConversationResponder;
use App\Http\Responders\Api\SendSlackMessageResponder;
use App\Http\Responders\Api\ShowCalendarEntryResponder;
use App\Http\Responders\Api\ShowMessageResponder;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.owner'])->group(function () {
    Route::get('/status', fn () => response()->json(['status' => 'ok']));

    Route::get('/accounts', ListAccountsResponder::class);

    Route::middleware('service.connected:mail')->group(function () {
        Route::get('/{account}/mailbox', ListFoldersResponder::class);
        Route::get('/{account}/mailbox/{folder}/messages', ListMessagesResponder::class);
        Route::get('/{account}/mailbox/{folder}/messages/{uid}', ShowMessageResponder::class);
        Route::get('/{account}/mailbox/{folder}/messages/{uid}/attachments', ListAttachmentsResponder::class);
        Route::get('/{account}/mailbox/{folder}/messages/{uid}/attachments/{index}', DownloadAttachmentResponder::class);
    });

    Route::middleware('service.connected:calendar')->group(function () {
        Route::get('/{account}/calendar', ListCalendarEntriesResponder::class)
            ->middleware('permission:google_calendar_read');
        Route::get('/{account}/calendar/{eventId}', ShowCalendarEntryResponder::class)
            ->middleware('permission:google_calendar_read');
        Route::post('/{account}/calendar', CreateCalendarEntryResponder::class)
            ->middleware('permission:google_calendar_write');
    });

    Route::prefix('{account}/github')->middleware('service.connected:github')->group(function () {
        Route::get('/repos', ListReposResponder::class);
        Route::get('/repos/{owner}/{repo}', GetRepoResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls', ListPullsResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls/{number}', GetPullResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls/{number}/files', GetPullFilesResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls/{number}/commits', GetPullCommitsResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls/{number}/reviews', GetPullReviewsResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls/{number}/reviews/{review_id}/comments', GetPullReviewCommentsResponder::class);
        Route::get('/repos/{owner}/{repo}/pulls/{number}/requested-reviewers', GetPullRequestedReviewersResponder::class);
        Route::get('/search/pulls', SearchPullsResponder::class);
        Route::get('/search/issues', SearchIssuesResponder::class);
        Route::get('/issues', ListIssuesResponder::class);
        Route::get('/user/issues', ListUserIssuesResponder::class);
        Route::get('/repos/{owner}/{repo}/issues', ListRepoIssuesResponder::class);
        Route::get('/repos/{owner}/{repo}/issues/{number}', GetIssueResponder::class);
        Route::get('/repos/{owner}/{repo}/issues/{number}/comments', GetIssueCommentsResponder::class);
        Route::get('/notifications', ListNotificationsResponder::class);
        Route::get('/notifications/{thread_id}', GetNotificationResponder::class);
    });

    Route::prefix('{account}/laravel-cloud')->middleware('service.connected:laravel-cloud')->group(function () {
        // Applications
        Route::get('/applications', ListApplicationsResponder::class);
        Route::get('/applications/{application}', GetApplicationResponder::class);
        Route::get('/applications/{application}/environments', ListEnvironmentsResponder::class);

        // Environments
        Route::get('/environments/{environment}', GetEnvironmentResponder::class);
        Route::get('/environments/{environment}/logs', ListEnvironmentLogsResponder::class);
        Route::get('/environments/{environment}/metrics', GetEnvironmentMetricsResponder::class);
        Route::get('/environments/{environment}/deployments', ListDeploymentsResponder::class);
        Route::get('/environments/{environment}/instances', ListInstancesResponder::class);
        Route::get('/environments/{environment}/commands', ListCommandsResponder::class);
        Route::post('/environments/{environment}/commands', RunCommandResponder::class);
        Route::post('/environments/{environment}/purge-cache', PurgeEdgeCacheResponder::class);
        Route::post('/environments/{environment}/start', StartEnvironmentResponder::class);
        Route::post('/environments/{environment}/stop', StopEnvironmentResponder::class);

        // Deployments
        Route::get('/deployments/{deployment}', GetDeploymentResponder::class);
        Route::get('/deployments/{deployment}/logs', GetDeploymentLogsResponder::class);

        // Instances
        Route::get('/instances/{instance}', GetInstanceResponder::class);
        Route::get('/instances/{instance}/failed-jobs', ListFailedJobsResponder::class);
        Route::get('/instances/{instance}/commands', ListCommandsResponder::class);
        Route::post('/instances/{instance}/failed-jobs/{job}/retry', RetryFailedJobResponder::class);
        Route::post('/instances/{instance}/pause', PauseQueueResponder::class);
        Route::post('/instances/{instance}/resume', ResumeQueueResponder::class);
        Route::post('/instances/{instance}/purge', PurgeQueueResponder::class);

        // Commands
        Route::get('/commands/{command}', GetCommandResponder::class);

        // Databases
        Route::get('/databases', ListDatabasesResponder::class);
        Route::get('/databases/{database}', GetDatabaseResponder::class);
        Route::get('/databases/{database}/metrics', GetDatabaseMetricsResponder::class);

        // Caches
        Route::get('/caches', ListCachesResponder::class);
        Route::get('/caches/{cache}', GetCacheResponder::class);
        Route::get('/caches/{cache}/metrics', GetCacheMetricsResponder::class);

        // Meta
        Route::get('/organization', GetOrganizationResponder::class);
        Route::get('/regions', ListRegionsResponder::class);
        Route::get('/usage', GetUsageResponder::class);
    });

    Route::prefix('{account}/linear')->middleware('service.connected:linear')->group(function () {
        Route::get('/viewer', LinearGetViewerResponder::class);

        // Linear batch A: lookups and issues core (fixed paths such as /issues/search before /issues/{identifier})
        Route::get('/teams', LinearListTeamsResponder::class);
        Route::get('/teams/{team}/states', LinearListTeamStatesResponder::class);
        Route::get('/users', LinearListUsersResponder::class);
        Route::get('/issues', LinearListMyIssuesResponder::class);
        Route::get('/issues/search', LinearSearchIssuesResponder::class);
        Route::post('/issues', LinearCreateIssueResponder::class);
        Route::get('/issues/{identifier}', LinearGetIssueResponder::class);
        Route::patch('/issues/{identifier}', LinearUpdateIssueResponder::class);
        Route::post('/issues/{identifier}/move', LinearMoveIssueResponder::class);
        Route::post('/issues/{identifier}/assign', LinearAssignIssueResponder::class);
        Route::post('/issues/{identifier}/unassign', LinearUnassignIssueResponder::class);
        Route::post('/issues/{identifier}/assign-to-me', LinearAssignIssueToMeResponder::class);
        Route::post('/issues/{identifier}/archive', LinearArchiveIssueResponder::class);
        Route::post('/issues/{identifier}/unarchive', LinearUnarchiveIssueResponder::class);
        // End Linear batch A

        // Linear batch B: issue relations
        Route::get('/issues/{identifier}/comments', LinearListCommentsResponder::class);
        Route::post('/issues/{identifier}/comments', LinearCreateCommentResponder::class);
        Route::patch('/comments/{comment}', LinearUpdateCommentResponder::class);
        Route::delete('/comments/{comment}', LinearDeleteCommentResponder::class);
        Route::get('/labels', LinearListLabelsResponder::class);
        Route::post('/labels', LinearCreateLabelResponder::class);
        Route::post('/issues/{identifier}/labels', LinearAddIssueLabelResponder::class);
        Route::delete('/issues/{identifier}/labels/{label}', LinearRemoveIssueLabelResponder::class);
        Route::get('/issues/{identifier}/children', LinearListChildrenResponder::class);
        Route::post('/issues/{identifier}/children', LinearCreateChildResponder::class);
        Route::put('/issues/{identifier}/parent', LinearSetParentResponder::class);
        Route::delete('/issues/{identifier}/parent', LinearClearParentResponder::class);
        Route::get('/issues/{identifier}/attachments', LinearListAttachmentsResponder::class);
        Route::post('/issues/{identifier}/attachments', LinearCreateAttachmentResponder::class);
        Route::get('/issues/{identifier}/history', LinearListIssueHistoryResponder::class);
        // End Linear batch B
    });

    Route::middleware('service.connected:slack')->group(function () {
        Route::get('/slack/{account}/channels', ListSlackChannelsResponder::class)
            ->middleware('permission:slack_read');
        Route::get('/slack/{account}/channels/{channel}/messages', ListSlackMessagesResponder::class)
            ->middleware('permission:slack_read');
        Route::post('/slack/{account}/channels/{channel}/messages', SendSlackMessageResponder::class)
            ->middleware('permission:slack_write');
        Route::get('/slack/{account}/users', ListSlackUsersResponder::class)
            ->middleware('permission:slack_read');
        Route::post('/slack/{account}/conversations/open', OpenSlackConversationResponder::class)
            ->middleware('permission:slack_write');
    });
});
