<?php

declare(strict_types=1);

namespace Marktic\Newsletter\NewsletterDefinitions;

use Marktic\Newsletter\Base\Exceptions\NewsletterException;
use Marktic\Newsletter\NewsletterFilters\Actions\FindFiltersForNewsletter;
use Marktic\Newsletter\NewsletterFilters\Models\NewsletterFilter;
use Marktic\Newsletter\NewsletterItems\Actions\CreateNewsletterItems;
use Marktic\Newsletter\NewsletterItems\Models\NewsletterItem;
use Marktic\Newsletter\Newsletters\Exceptions\NoRecipients;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;

/**
 * Sends a newsletter in batches: send() stores one item for each recipient, and SendPendingNewsletters
 * (the newsletter:send command) delivers them, a limited number at each run.
 */
abstract class BatchDefinition extends BaseDefinition
{
    /**
     * The `record_type` of the items.
     */
    abstract public function getRecipientType(): string;

    /**
     * @return int[] ids of the records that match the filters of the newsletter
     */
    abstract public function getRecipientIds(): array;

    /**
     * Delivers the newsletter to one recipient, or adds it to the mail queue of the application.
     * An exception marks the item with the error status, and the other items are still sent.
     */
    abstract public function sendItem(NewsletterItem $item): void;

    public function countRecipients(): int
    {
        return count($this->getRecipientIds());
    }

    /**
     * @return NewsletterFilter[]
     */
    public function getFilters(): array
    {
        return FindFiltersForNewsletter::for($this->newsletter)->fetch();
    }

    public function send(): void
    {
        if (!$this->newsletter->isEditable()) {
            throw new NewsletterException('The newsletter was already sent.');
        }

        $ids = $this->getRecipientIds();
        if ($ids === []) {
            throw new NoRecipients('The newsletter has no recipients.');
        }

        $this->createItems($ids);
        $this->newsletter->setStatus(NewsletterNewsletter::STATUS_SENDING);
        $this->newsletter->save();
    }

    /**
     * @param int[] $ids
     */
    protected function createItems(array $ids): void
    {
        CreateNewsletterItems::for($this->newsletter)
            ->withRecipients($this->getRecipientType(), $ids)
            ->execute();
    }
}
