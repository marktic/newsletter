<?php

namespace Marktic\Newsletter\Tests\NewsletterDefinitions;

use Marktic\Newsletter\Base\Exceptions\NewsletterException;
use Marktic\Newsletter\Newsletters\Exceptions\NoRecipients;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Marktic\Newsletter\Tests\AbstractTest;
use Marktic\Newsletter\Tests\Fixtures\NewsletterDefinitions\TestBatchDefinition;
use Mockery;

class BatchDefinitionTest extends AbstractTest
{
    public function test_send_creates_items_and_starts_sending(): void
    {
        TestBatchDefinition::$recipients = [4, 9];
        $newsletter = $this->newsletter(NewsletterNewsletter::STATUS_DRAFT);
        $newsletter->shouldReceive('save')->once();

        $definition = new TestBatchDefinition($newsletter);
        $definition->send();

        self::assertSame(2, $definition->countRecipients());
        self::assertSame([4, 9], $definition->created);
        self::assertTrue($newsletter->isSending());
    }

    public function test_send_without_recipients_keeps_the_draft(): void
    {
        TestBatchDefinition::$recipients = [];
        $newsletter = $this->newsletter(NewsletterNewsletter::STATUS_DRAFT);
        $newsletter->shouldNotReceive('save');

        try {
            (new TestBatchDefinition($newsletter))->send();
            self::fail('An exception was expected');
        } catch (NoRecipients) {
            self::assertTrue($newsletter->isDraft());
        }
    }

    public function test_a_newsletter_is_sent_only_once(): void
    {
        TestBatchDefinition::$recipients = [4];
        foreach ([NewsletterNewsletter::STATUS_SENDING, NewsletterNewsletter::STATUS_SENT] as $status) {
            $newsletter = $this->newsletter($status);
            $newsletter->shouldNotReceive('save');
            $definition = new TestBatchDefinition($newsletter);

            try {
                $definition->send();
                self::fail('An exception was expected');
            } catch (NewsletterException) {
                self::assertSame([], $definition->created);
                self::assertSame($status, $newsletter->getStatus());
            }
        }
    }

    protected function newsletter(string $status)
    {
        $newsletter = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $newsletter->setStatus($status);
        return $newsletter;
    }
}
