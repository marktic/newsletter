<?php

namespace Marktic\Newsletter\NewsletterItems\Actions;

use Marktic\Newsletter\NewsletterItems\Models\NewsletterItem;
use Marktic\Newsletter\Utility\NewsletterModels;
use Nip\Records\AbstractModels\RecordManager;

/**
 * Stores one pending item for each recipient. The recipients that already have an item are skipped.
 */
class CreateNewsletterItems
{
    public const CHUNK_SIZE = 500;

    protected $newsletter;
    protected string $recordType = '';
    /** @var int[] */
    protected array $recordIds = [];
    protected ?RecordManager $repository = null;

    public static function for($newsletter): self
    {
        $action = new static();
        $action->newsletter = $newsletter;
        return $action;
    }

    /**
     * @param int[] $recordIds
     */
    public function withRecipients(string $recordType, array $recordIds): self
    {
        $this->recordType = $recordType;
        $this->recordIds = array_values(array_unique(array_map('intval', $recordIds)));
        return $this;
    }

    public function withRepository(RecordManager $repository): self
    {
        $this->repository = $repository;
        return $this;
    }

    /**
     * @return int the number of new items
     */
    public function execute(): int
    {
        $ids = array_values(array_diff($this->recordIds, $this->existingIds()));
        foreach (array_chunk($ids, static::CHUNK_SIZE) as $chunk) {
            $this->insertItems($chunk);
        }
        return count($ids);
    }

    /**
     * @return int[]
     */
    protected function existingIds(): array
    {
        $query = $this->getRepository()->newQuery();
        $query->setCols('record_id');
        $query->where('id_newsletter = ?', $this->newsletter->getId());
        $query->where('record_type = ?', $this->recordType);

        return array_map('intval', array_column($query->execute()->fetchResults(), 'record_id'));
    }

    /**
     * @param int[] $ids
     */
    protected function insertItems(array $ids): void
    {
        $query = $this->getRepository()->newInsertQuery();
        foreach ($ids as $id) {
            $query->data([
                'id_newsletter' => $this->newsletter->getId(),
                'record_id' => $id,
                'record_type' => $this->recordType,
                'status' => NewsletterItem::STATUS_PENDING,
            ]);
        }
        $query->execute();
    }

    protected function getRepository(): RecordManager
    {
        return $this->repository ??= NewsletterModels::newsletterItems();
    }
}
