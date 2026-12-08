<?php
namespace App\Tests\Resource;

use App\Resource\ElasticSearch\ElasticCharterResource;
use PHPUnit\Framework\TestCase;

class ElasticCharterResourceTest extends TestCase
{
    private const DIBE_IMAGE = ['id' => 255, 'image_file' => 'Gent_RA/Originaux/311_1.JPG'];
    private const EXTERNAL_LINK = ['id' => 37, 'url' => 'http://hdl.handle.net/2268.1/3394'];

    public function testExternalImageLinksAloneDoNotCountAsImages(): void
    {
        // e.g. charter 6107: only two links on a codex
        $fields = ElasticCharterResource::imageFields([
            [],                                                  // originals
            [['images' => [], 'imageUrls' => [self::EXTERNAL_LINK]]], // codexes
            [],                                                  // copies
        ]);

        $this->assertNull($fields['has_images']);
        $this->assertSame(0, $fields['image_count']);
        $this->assertSame([self::EXTERNAL_LINK], $fields['imageUrls']);
    }

    public function testDibeImagesCountAsImages(): void
    {
        $fields = ElasticCharterResource::imageFields([
            [['images' => [self::DIBE_IMAGE], 'imageUrls' => []]],
            [],
            [['images' => [], 'imageUrls' => [self::EXTERNAL_LINK]]],
        ]);

        $this->assertSame('true', $fields['has_images']);
        $this->assertSame(1, $fields['image_count']);
        $this->assertSame([self::DIBE_IMAGE], $fields['images']);
        $this->assertSame([self::EXTERNAL_LINK], $fields['imageUrls']);
    }
}
