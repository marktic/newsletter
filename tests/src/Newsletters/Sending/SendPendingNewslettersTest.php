<?php

namespace Marktic\Newsletter\Tests\Newsletters\Sending;

use Marktic\Newsletter\NewsletterItems\Models\NewsletterItem;
use Marktic\Newsletter\NewsletterItems\Models\NewsletterItems;
use Marktic\Newsletter\Newsletters\Actions\Sending\SendPendingNewsletters;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletters;
use Marktic\Newsletter\Tests\AbstractTest;
use Marktic\Newsletter\Tests\Fixtures\NewsletterDefinitions\TestBatchDefinition;
use Marktic\Newsletter\Utility\PackageConfig;
use Mockery;
use Nip\Config\Config;
use Nip\Container\Utility\Container;

class SendPendingNewslettersTest extends AbstractTest
{
    private $originalConfig;
    /** @var NewsletterItem[] */
    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConfig = config();
        Container::container()->set('config', new Config(['mkt_newsletter' => [
            'definitions' => ['available' => ['organizations' => ['weekly' => TestBatchDefinition::class]]],
        ]], true));
        PackageConfig::resetInstance();
        TestBatchDefinition::$sent = [];
    }

    protected function tearDown(): void
    {
        Container::container()->set('config', $this->originalConfig);
        PackageConfig::resetInstance();
        parent::tearDown();
    }

    public function test_items_are_sent_and_the_newsletter_is_finished(): void
    {
        $newsletter = $this->newsletter(1);
        $this->items = [$this->item(1, 1, 11), $this->item(2, 1, 13), $this->item(3, 1, 14)];

        $action = $this->action([$newsletter]);

        self::assertSame(2, $action->execute());
        self::assertSame([11, 14], TestBatchDefinition::$sent);
        self::assertSame(
            ['sent', 'error', 'sent'],
            array_map(static fn($item) => $item->getStatus(), $this->items)
        );
        self::assertSame(['Newsletter item 2: User 13 no longer exists'], $action->getErrors());
        self::assertTrue($newsletter->isSent());
    }

    public function test_the_limit_is_shared_by_the_newsletters(): void
    {
        $first = $this->newsletter(1);
        $second = $this->newsletter(2);
        $this->items = [$this->item(1, 1, 11), $this->item(2, 2, 12), $this->item(3, 2, 14)];

        $action = $this->action([$first, $second])->withLimit(2);

        self::assertSame(2, $action->execute());
        self::assertTrue($first->isSent());
        self::assertTrue($second->isSending());

        self::assertSame(1, $action->execute());
        self::assertTrue($second->isSent());
        self::assertSame([11, 12, 14], TestBatchDefinition::$sent);
    }

    public function test_newsletters_of_other_applications_are_not_touched(): void
    {
        $newsletter = $this->newsletter(1, 'events');
        $this->items = [$this->item(1, 1, 11)];

        self::assertSame(0, $this->action([$newsletter])->execute());
        self::assertTrue($newsletter->isSending());
        self::assertTrue($this->items[0]->isPending());
    }

    public function test_the_default_definition_sends_only_when_the_types_are_configured(): void
    {
        $config = ['definitions' => ['default' => TestBatchDefinition::class]];
        $newsletter = $this->newsletter(1, 'events');
        $this->items = [$this->item(1, 1, 11)];

        $this->configure($config);
        self::assertSame(0, $this->action([$newsletter])->execute());
        self::assertTrue($newsletter->isSending());

        $this->configure($config + ['types' => ['weekly']]);
        self::assertSame(1, $this->action([$newsletter])->execute());
        self::assertTrue($newsletter->isSent());
    }

    protected function configure(array $config): void
    {
        Container::container()->set('config', new Config(['mkt_newsletter' => $config], true));
        PackageConfig::resetInstance();
    }

    protected function action(array $newsletters): SendPendingNewsletters
    {
        $newslettersRepository = Mockery::mock(NewsletterNewsletters::class);
        $newslettersRepository->shouldReceive('findByParams')->andReturnUsing(
            static fn() => array_filter($newsletters, static fn($newsletter) => $newsletter->isSending())
        );

        $itemsRepository = Mockery::mock(NewsletterItems::class);
        $itemsRepository->shouldReceive('findByParams')->andReturnUsing(
            fn(array $params) => array_slice($this->pendingItems($params['where'][0][1]), 0, $params['limit'])
        );
        $itemsRepository->shouldReceive('newQuery')->andReturnUsing(fn() => $this->countQuery());

        return SendPendingNewsletters::make()->withRepositories($newslettersRepository, $itemsRepository);
    }

    protected function countQuery()
    {
        $newsletterId = null;
        $result = Mockery::mock();
        $result->shouldReceive('fetchResults')->andReturnUsing(function () use (&$newsletterId) {
            return [['status' => 'pending', 'count' => count($this->pendingItems($newsletterId))]];
        });
        $query = Mockery::mock();
        $query->shouldReceive('setCols', 'count', 'group')->andReturnSelf();
        $query->shouldReceive('where')->andReturnUsing(function ($condition, $value) use (&$newsletterId, $query) {
            $newsletterId = $value;
            return $query;
        });
        $query->shouldReceive('execute')->andReturn($result);
        return $query;
    }

    protected function pendingItems(int $newsletterId): array
    {
        return array_values(array_filter(
            $this->items,
            static fn($item) => $item->getIdNewsletter() === $newsletterId && $item->isPending()
        ));
    }

    protected function newsletter(int $id, string $owner = 'organizations')
    {
        $newsletter = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $newsletter->shouldReceive('save');
        $newsletter->setId($id);
        $newsletter->setOwner($owner);
        $newsletter->setType('weekly');
        $newsletter->setStatus(NewsletterNewsletter::STATUS_SENDING);
        return $newsletter;
    }

    protected function item(int $id, int $newsletterId, int $recordId)
    {
        $item = Mockery::mock(NewsletterItem::class)->makePartial();
        $item->shouldReceive('save');
        $item->setId($id);
        $item->setIdNewsletter($newsletterId);
        $item->setRecordId($recordId);
        $item->setStatus(NewsletterItem::STATUS_PENDING);
        return $item;
    }
}
