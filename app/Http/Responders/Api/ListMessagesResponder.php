<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Mail\ListMessagesRequest;
use App\Http\Resources\MessageSummaryResource;
use App\Models\Account;
use App\Services\MailboxService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListMessagesResponder
{
    public function __construct(public MailboxService $mailboxService) {}

    public function __invoke(ListMessagesRequest $request, Account $account, string $folder): AnonymousResourceCollection
    {
        $imapMailbox = $this->mailboxService->connect($account);
        $imapFolder = $this->mailboxService->getFolder($imapMailbox, $folder);

        abort_unless($imapFolder !== null, 404, 'Folder not found.');

        $page = (int) $request->validated('page', 1);
        $perPage = min(50, (int) $request->validated('per_page', 15));

        $paginator = $this->mailboxService->getMessages($imapFolder, $page, $perPage);

        return MessageSummaryResource::collection($paginator->items())
            ->additional([
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ]);
    }
}
