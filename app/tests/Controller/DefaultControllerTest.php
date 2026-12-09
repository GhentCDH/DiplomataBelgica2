<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DefaultControllerTest extends WebTestCase
{
    public function testHomeOpensTheFrenchAboutPage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseRedirects('/fr/about');
    }

    public static function locales(): array
    {
        return [['en'], ['fr']];
    }

    #[DataProvider('locales')]
    public function testLocaleHomeOpensTheAboutPageInThatLocale(string $locale): void
    {
        $client = static::createClient();
        $client->request('GET', "/$locale/");

        self::assertResponseRedirects("/$locale/about");
    }

    #[DataProvider('locales')]
    public function testBrandLinksToTheAboutPageInTheCurrentLocale(string $locale): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', "/$locale/contact");

        self::assertSame("/$locale/about", $crawler->filter('a.navbar-brand')->attr('href'));
    }
}
