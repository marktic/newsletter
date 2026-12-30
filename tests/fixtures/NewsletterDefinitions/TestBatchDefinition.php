<?php

namespace Marktic\Newsletter\Tests\Fixtures\NewsletterDefinitions;

use Marktic\Newsletter\NewsletterDefinitions\BatchDefinition;
use Marktic\Newsletter\NewsletterItems\Models\NewsletterItem;

class TestBatchDefinition extends BatchDefinition
{
    public static array $recipients = [];
    public static array $sent = [];
    public array $created = [];

    public function getRecipientType(): string
    {
        return 'users';
    }

    public function getRecipientIds(): array
    {
        return static::$recipients;
    }

    public function sendItem(NewsletterItem $item): void
    {
        if ($item->getRecordId() === 13) {
            throw new \RuntimeException('User 13 no longer exists');
        }
        static::$sent[] = $item->getRecordId();
    }

    protected function createItems(array $ids): void
    {
        $this->created = $ids;
    }
}
