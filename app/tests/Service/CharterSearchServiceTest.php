<?php
namespace App\Tests\Service;

use App\Service\ElasticSearch\Base\Client;
use App\Service\ElasticSearch\Search\CharterSearchService;
use PHPUnit\Framework\TestCase;

/** exposes the query building of the charter search, without contacting Elasticsearch */
class TestableCharterSearchService extends CharterSearchService
{
    public function queryFor(array $filters): array
    {
        return $this->createSearchQuery($this->sanitizeSearchFilters($filters))->toArray();
    }

    public function highlightFor(array $filters): array
    {
        return $this->createHighlight($this->sanitizeSearchFilters($filters));
    }
}

class CharterSearchServiceTest extends TestCase
{
    private function service(): TestableCharterSearchService
    {
        return new TestableCharterSearchService(new Client([]), 'test');
    }

    /** @return array[] all query_string clauses of a query */
    private function queryStrings(array $query): array
    {
        $found = [];
        $walk = function ($node) use (&$walk, &$found) {
            if (!is_array($node)) {
                return;
            }
            if (isset($node['query_string'])) {
                $found[] = $node['query_string'];
            }
            foreach ($node as $child) {
                $walk($child);
            }
        };
        $walk($query);

        return $found;
    }

    public function testFullTextFilterOnlySearchesTheCharterText(): void
    {
        $queryStrings = $this->queryStrings($this->service()->queryFor(['fulltext' => 'deu*']));

        $this->assertCount(1, $queryStrings);
        $this->assertSame('deu*', $queryStrings[0]['query']);
        $this->assertSame('search_text.full_text', $queryStrings[0]['default_field']);
    }

    public function testSummaryFilterStillSearchesTheSummary(): void
    {
        $queryStrings = $this->queryStrings($this->service()->queryFor(['summary' => 'deu*']));

        $this->assertCount(1, $queryStrings);
        $this->assertSame('summary', $queryStrings[0]['default_field']);
    }

    public function testFullTextFilterHighlightsFragmentsOfTheCharterText(): void
    {
        $fields = $this->service()->highlightFor(['fulltext' => 'deu*'])['fields'];

        $this->assertSame(['search_text.full_text'], array_keys($fields));
        $this->assertSame(['fragment_size' => 160, 'number_of_fragments' => 2], $fields['search_text.full_text']);
    }
}
