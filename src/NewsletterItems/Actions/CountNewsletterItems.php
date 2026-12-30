<?php

namespace Marktic\Newsletter\NewsletterItems\Actions;

use Marktic\Newsletter\NewsletterItems\Models\NewsletterItem;
use Marktic\Newsletter\Utility\NewsletterModels;
use Nip\Records\AbstractModels\RecordManager;

/**
 * Counts the items of a newsletter by status.
 */
class CountNewsletterItems
{
    protected $newsletter;
    protected ?RecordManager $repository = null;

    public static function for($newsletter): self
    {
        $action = new static();
        $action->newsletter = $newsletter;
        return $action;
    }

    public function withRepository(RecordManager $repository): self
    {
        $this->repository = $repository;
        return $this;
    }

    /**
     * @return array<string, int> with the keys pending, sent, error and total
     */
    public function execute(): array
    {
        $counts = array_fill_keys(NewsletterItem::getStatuses(), 0);

        $query = $this->getRepository()->newQuery();
        $query->setCols('status');
        $query->count('*', 'count');
        $query->where('id_newsletter = ?', $this->newsletter->getId());
        $query->group('status');

        foreach ($query->execute()->fetchResults() as $row) {
            $counts[$row['status']] = (int)$row['count'];
        }
        $counts['total'] = array_sum($counts);

        return $counts;
    }

    protected function getRepository(): RecordManager
    {
        return $this->repository ??= NewsletterModels::newsletterItems();
    }
}
