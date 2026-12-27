<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;

trait ManagesAttachments
{
    private const ATTACHMENT_FIELDS = <<<'GRAPHQL'
        id
        title
        subtitle
        url
        createdAt
        updatedAt
        creator { id name displayName email }
        GRAPHQL;

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listAttachments(string $identifier, array $params): array
    {
        return $this->cachedRelationConnection('attachments', self::ATTACHMENT_FIELDS, $identifier, $params);
    }

    /** @return array<string, mixed> */
    public function attachUrl(string $identifier, string $url, ?string $title): array
    {
        $issueId = $this->resolveIssueId($identifier);
        $variables = ['issueId' => $issueId, 'url' => $url];

        if ($title !== null) {
            $variables['title'] = $title;
        }

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation AttachmentLinkURL($issueId: String!, $url: String!, $title: String) {
                attachmentLinkURL(issueId: $issueId, url: $url, title: $title) {
                    success
                    attachment {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::ATTACHMENT_FIELDS]), $variables);

        $this->flushIssue($issueId);

        return $data['attachmentLinkURL']['attachment'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }
}
