<?php

namespace App\Services;

use AC\LaravelTaggedCache\TaggedCache;
use App\Models\Account;

class LinearService
{
    public function __construct(private Account $account) {}

    private function client(): LinearClient
    {
        return new LinearClient($this->account->linear_api_token);
    }

    /** @return string[] */
    private function tags(): array
    {
        return ['linear', "linear:{$this->account->id}"];
    }

    /** @return array<string, mixed> */
    public function getViewer(): array
    {
        return TaggedCache::for(
            tags: $this->tags(),
            context: ['type' => 'viewer'],
        )->remember(config('cache.ttl.linear.static'), fn () => $this->client()->query(<<<'GRAPHQL'
            query Viewer {
                viewer {
                    id
                    name
                    displayName
                    email
                    teams {
                        nodes {
                            id
                            key
                            name
                        }
                    }
                }
            }
            GRAPHQL));
    }

    public function flushAccountCache(): void
    {
        TaggedCache::for(tags: ["linear:{$this->account->id}"])->flush();
    }
}
