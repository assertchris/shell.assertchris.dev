<?php

namespace App\Http\Responders\Api;

use App\Http\Resources\FolderResource;
use App\Models\Account;
use App\Services\MailboxService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListFoldersResponder
{
    public function __construct(public MailboxService $mailboxService) {}

    public function __invoke(Request $request, Account $account): AnonymousResourceCollection
    {
        $imapMailbox = $this->mailboxService->connect($account);
        $folders = $this->mailboxService->getFolders($imapMailbox);

        return FolderResource::collection($folders);
    }
}
