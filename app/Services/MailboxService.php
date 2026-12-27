<?php

namespace App\Services;

use App\Exceptions\Mailbox\MailboxUnavailableException;
use App\Models\Account;
use DirectoryTree\ImapEngine\Collections\FolderCollection;
use DirectoryTree\ImapEngine\FolderInterface;
use DirectoryTree\ImapEngine\Laravel\Facades\Imap;
use DirectoryTree\ImapEngine\MailboxInterface;
use DirectoryTree\ImapEngine\MessageInterface;
use DirectoryTree\ImapEngine\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Throwable;

class MailboxService
{
    public function connect(Account $account): MailboxInterface
    {
        return $this->guard(function () use ($account): MailboxInterface {
            $imapMailbox = Imap::build($account->toImapConfig());
            $imapMailbox->connect();

            return $imapMailbox;
        });
    }

    public function getFolders(MailboxInterface $mailbox): FolderCollection
    {
        return $this->guard(fn () => $mailbox->folders()->get());
    }

    public function getFolder(MailboxInterface $mailbox, string $path): ?FolderInterface
    {
        return $this->guard(fn () => $mailbox->folders()->find($path));
    }

    /**
     * @return LengthAwarePaginator<int, MessageInterface>
     */
    public function getMessages(FolderInterface $folder, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $this->guard(fn () => $folder->messages()
            ->leaveUnread()
            ->withHeaders()
            ->withBodyStructure()
            ->newest()
            ->paginate($perPage, $page));
    }

    public function getMessage(FolderInterface $folder, int $uid): ?MessageInterface
    {
        return $this->guard(fn () => $folder->messages()
            ->leaveUnread()
            ->withHeaders()
            ->withBody()
            ->find($uid));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     *
     * @throws MailboxUnavailableException
     */
    private function guard(callable $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $e) {
            Log::warning('Mailbox request failed.', ['exception' => $e::class]);

            throw new MailboxUnavailableException('Mailbox unavailable.', previous: $e);
        }
    }
}
