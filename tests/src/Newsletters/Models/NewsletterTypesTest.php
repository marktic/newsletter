<?php

namespace Marktic\Newsletter\Tests\Newsletters\Models;

use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletters;
use Marktic\Newsletter\Tests\AbstractTest;
use Marktic\Newsletter\Utility\PackageConfig;
use Mockery;
use Nip\Config\Config;
use Nip\Container\Utility\Container;
use PHPUnit\Framework\Attributes\DataProvider;

class NewsletterTypesTest extends AbstractTest
{
    private $originalConfig;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConfig = config();
    }

    protected function tearDown(): void
    {
        Container::container()->set('config', $this->originalConfig);
        PackageConfig::resetInstance();
        parent::tearDown();
    }

    public function test_searches_are_limited_to_the_configured_types(): void
    {
        $this->configure(['types' => ['team', 'team-reminder']]);

        self::assertSame(
            ['where' => [['id = ?', 5], ['type IN ?', ['team', 'team-reminder']]]],
            $this->injectedParams(['where' => [['id = ?', 5]]])
        );
    }

    public function test_searches_are_not_limited_without_types(): void
    {
        $this->configure([]);

        self::assertSame([], $this->injectedParams([]));
    }

    #[DataProvider('typesOfNewNewsletters')]
    public function test_type_of_a_new_newsletter(array $types, ?string $type, ?string $expected): void
    {
        $this->configure(['types' => $types]);

        $manager = Mockery::mock(NewsletterNewsletters::class);
        $manager->shouldReceive('insert')->once()->andReturn(1);
        $newsletter = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $newsletter->shouldReceive('getManager')->andReturn($manager);
        $newsletter->setType($type);
        $newsletter->insert();

        self::assertSame($expected, $newsletter->getType());
    }

    public static function typesOfNewNewsletters(): array
    {
        return [
            'only one type' => [['team'], null, 'team'],
            'own type is kept' => [['team'], 'other', 'other'],
            'more types' => [['team', 'team-reminder'], null, null],
            'no types' => [[], null, null],
        ];
    }

    protected function injectedParams(array $params): array
    {
        $repository = (new \ReflectionClass(NewsletterNewsletters::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($repository, 'injectParams');
        $method->invokeArgs($repository, [&$params]);
        return $params;
    }

    protected function configure(array $config): void
    {
        Container::container()->set('config', new Config(['mkt_newsletter' => $config], true));
        PackageConfig::resetInstance();
    }
}
