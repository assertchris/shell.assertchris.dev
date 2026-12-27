<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;

trait ManagesLabels
{
    private const LABEL_FIELDS = <<<'GRAPHQL'
        id
        name
        color
        description
        team { id key name }
        GRAPHQL;

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listLabels(array $params): array
    {
        $pagination = $this->pagination($params);
        $teamId = isset($params['team_id']) && $params['team_id'] !== '' ? (string) $params['team_id'] : null;
        $variables = [...$pagination];
        $filterArgument = '';
        $filterDefinition = '';

        if ($teamId !== null) {
            $variables['filter'] = ['or' => [
                ['team' => ['id' => ['eq' => $teamId]]],
                ['team' => ['null' => true]],
            ]];
            $filterArgument = ', filter: $filter';
            $filterDefinition = ', $filter: IssueLabelFilter';
        }

        $data = $this->cachedStatic(['type' => 'labels', 'team_id' => $teamId, ...$pagination], strtr(<<<'GRAPHQL'
            query Labels($first: Int, $after: String__FILTER_DEFINITION__) {
                issueLabels(first: $first, after: $after__FILTER_ARGUMENT__) {
                    nodes {
                        __FIELDS__
                    }
                    pageInfo {
                        hasNextPage
                        endCursor
                    }
                }
            }
            GRAPHQL, [
            '__FIELDS__' => self::LABEL_FIELDS,
            '__FILTER_DEFINITION__' => $filterDefinition,
            '__FILTER_ARGUMENT__' => $filterArgument,
        ]), $variables);

        return $this->page($data['issueLabels'] ?? null);
    }

    /** @return array<string, mixed> */
    public function createLabel(string $name, string $teamId, ?string $color): array
    {
        $input = ['name' => $name, 'teamId' => $teamId];

        if ($color !== null) {
            $input['color'] = $color;
        }

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation IssueLabelCreate($input: IssueLabelCreateInput!) {
                issueLabelCreate(input: $input) {
                    success
                    issueLabel {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::LABEL_FIELDS]), ['input' => $input]);

        $this->flushStatic();

        return $data['issueLabelCreate']['issueLabel'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }

    /** @return array<int, array<string, mixed>> */
    public function addIssueLabel(string $identifier, string $labelId): array
    {
        return $this->changeIssueLabel('issueAddLabel', 'IssueAddLabel', $identifier, $labelId);
    }

    /** @return array<int, array<string, mixed>> */
    public function removeIssueLabel(string $identifier, string $labelId): array
    {
        return $this->changeIssueLabel('issueRemoveLabel', 'IssueRemoveLabel', $identifier, $labelId);
    }

    /** @return array<int, array<string, mixed>> */
    protected function changeIssueLabel(string $mutationField, string $operation, string $identifier, string $labelId): array
    {
        $issueId = $this->resolveIssueId($identifier);

        $data = $this->mutate(<<<GRAPHQL
            mutation {$operation}(\$id: String!, \$labelId: String!) {
                {$mutationField}(id: \$id, labelId: \$labelId) {
                    success
                    issue {
                        labels {
                            nodes {
                                id
                                name
                                color
                                description
                                team { id key name }
                            }
                        }
                    }
                }
            }
            GRAPHQL, ['id' => $issueId, 'labelId' => $labelId]);

        $this->flushIssue($issueId);

        return $data[$mutationField]['issue']['labels']['nodes'] ?? [];
    }
}
