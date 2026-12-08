<?php
namespace App\Tests\Service;

use App\Service\ElasticSearch\Base\Client;
use App\Service\ElasticSearch\Search\TraditionSearchService;
use PHPUnit\Framework\TestCase;

/** parses aggregation results of the tradition search, without contacting Elasticsearch */
class TestableTraditionSearchService extends TraditionSearchService
{
    public function parse(string $aggName, array $buckets, array $filterValues = []): mixed
    {
        return $this->parseAggregationResult(
            [$aggName => ['buckets' => $buckets]],
            $this->getAggregationConfig()[$aggName],
            $filterValues,
        );
    }
}

class AggregationEmptyNameTest extends TestCase
{
    private function service(): TestableTraditionSearchService
    {
        return new TestableTraditionSearchService(new Client([]), 'test');
    }

    public function testIdNameOptionsWithAnEmptyNameAreLeftOut(): void
    {
        // repositories 96 and 151 have no name
        $items = $this->service()->parse('repository_name', [
            ['key' => "1_Archives départementales de l'Aisne [AD]", 'doc_count' => 5],
            ['key' => '96_', 'doc_count' => 1],
            ['key' => '151_ ', 'doc_count' => 2],
        ]);

        $this->assertSame(["Archives départementales de l'Aisne [AD]"], array_column($items, 'name'));
    }

    public function testKeywordOptionsWithAnEmptyNameAreLeftOut(): void
    {
        $items = $this->service()->parse('repository_location', [
            ['key' => 'Gent', 'doc_count' => 5],
            ['key' => '', 'doc_count' => 1],
        ]);

        $this->assertSame(['Gent'], array_column($items, 'name'));
    }
}
