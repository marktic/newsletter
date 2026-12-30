<?php

namespace Marktic\Newsletter\Tests\NewsletterItems;

use Marktic\Newsletter\NewsletterItems\Actions\CountNewsletterItems;
use Marktic\Newsletter\NewsletterItems\Actions\CreateNewsletterItems;
use Marktic\Newsletter\NewsletterItems\Models\NewsletterItems;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Marktic\Newsletter\Tests\AbstractTest;
use Mockery;

class CreateNewsletterItemsTest extends AbstractTest
{
    public function test_only_new_recipients_are_added_in_chunks(): void
    {
        $inserted = [];
        $chunks = 0;
        $insert = Mockery::mock();
        $insert->shouldReceive('data')->andReturnUsing(function (array $row) use (&$inserted) {
            $inserted[] = $row;
        });
        $insert->shouldReceive('execute')->andReturnUsing(function () use (&$chunks) {
            $chunks++;
        });

        $repository = $this->repositoryWithRows([['record_id' => '2'], ['record_id' => '3']]);
        $repository->shouldReceive('newInsertQuery')->andReturn($insert);

        $count = CreateNewsletterItems::for($this->newsletter())
            ->withRecipients('users', array_merge(['1', 1], range(1, 600)))
            ->withRepository($repository)
            ->execute();

        self::assertSame(598, $count);
        self::assertSame(2, $chunks);
        self::assertCount(598, $inserted);
        self::assertSame(
            ['id_newsletter' => 7, 'record_id' => 1, 'record_type' => 'users', 'status' => 'pending'],
            $inserted[0]
        );
        self::assertSame(4, $inserted[1]['record_id']);
    }

    public function test_items_are_counted_by_status(): void
    {
        $repository = $this->repositoryWithRows([
            ['status' => 'sent', 'count' => '5'],
            ['status' => 'error', 'count' => '1'],
        ]);

        self::assertSame(
            ['pending' => 0, 'sent' => 5, 'error' => 1, 'total' => 6],
            CountNewsletterItems::for($this->newsletter())->withRepository($repository)->execute()
        );
    }

    protected function repositoryWithRows(array $rows)
    {
        $result = Mockery::mock();
        $result->shouldReceive('fetchResults')->andReturn($rows);
        $query = Mockery::mock();
        $query->shouldReceive('setCols', 'where', 'count', 'group')->andReturnSelf();
        $query->shouldReceive('execute')->andReturn($result);
        $repository = Mockery::mock(NewsletterItems::class);
        $repository->shouldReceive('newQuery')->andReturn($query);
        return $repository;
    }

    protected function newsletter()
    {
        $newsletter = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $newsletter->setId(7);
        return $newsletter;
    }
}
