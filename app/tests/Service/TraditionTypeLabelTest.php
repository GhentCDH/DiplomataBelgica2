<?php
namespace App\Tests\Service;

use App\Service\ElasticSearch\Base\Client;
use App\Service\ElasticSearch\Search\TraditionSearchService;
use PHPUnit\Framework\TestCase;

class TraditionTypeLabelTest extends TestCase
{
    /** names of the tradition type options, for the given locale */
    private function typeOptions(string $locale): array
    {
        $service = new class(new Client([]), 'test', false, ['en', 'fr']) extends TraditionSearchService {
            public function parseTypes(array $buckets): mixed
            {
                return $this->parseAggregationResult(
                    ['tradition_type' => ['buckets' => $buckets]],
                    $this->getAggregationConfig()['tradition_type'],
                );
            }
        };
        $service->setLocale($locale);

        $items = $service->parseTypes([
            ['key' => 'original', 'doc_count' => 14812],
            ['key' => 'copy', 'doc_count' => 658],
            ['key' => 'manuscript', 'doc_count' => 987],
        ]);

        $names = array_column($items, 'name', 'id');
        ksort($names);

        return $names;
    }

    public function testTypeOptionsAreTranslatedInFrench(): void
    {
        $this->assertSame(
            ['copy' => 'Copie séparée', 'manuscript' => 'Manuscrit', 'original' => 'Original'],
            $this->typeOptions('fr'),
        );
    }

    public function testTypeOptionsAreTranslatedInEnglish(): void
    {
        $this->assertSame(
            ['copy' => 'Separate copy', 'manuscript' => 'Manuscript', 'original' => 'Original'],
            $this->typeOptions('en'),
        );
    }
}
