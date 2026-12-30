<?php

namespace Marktic\Newsletter\Newsletters\Actions\Sending;

use Marktic\Newsletter\NewsletterDefinitions\BatchDefinition;
use Marktic\Newsletter\NewsletterDefinitions\DefinitionResolver;
use Marktic\Newsletter\NewsletterItems\Actions\CountNewsletterItems;
use Marktic\Newsletter\NewsletterItems\Models\NewsletterItem;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Marktic\Newsletter\Utility\NewsletterModels;
use Marktic\Newsletter\Utility\PackageConfig;
use Nip\Records\AbstractModels\RecordManager;
use Throwable;

/**
 * Delivers the pending items of the newsletters in sending, a limited number at each run.
 *
 * Applications can share the same tables: only the newsletters of the configured types are sent, and
 * only the ones that have a BatchDefinition. Without configured types the default definition is not
 * used, because it would also match the newsletters of the other applications.
 */
class SendPendingNewsletters
{
    protected ?int $limit = null;
    protected ?RecordManager $newsletters = null;
    protected ?RecordManager $items = null;
    /** @var string[] */
    protected array $errors = [];

    public static function make(): self
    {
        return new static();
    }

    public function withLimit(?int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function withRepositories(RecordManager $newsletters, RecordManager $items): self
    {
        $this->newsletters = $newsletters;
        $this->items = $items;
        return $this;
    }

    /**
     * @return int the number of items sent
     */
    public function execute(): int
    {
        $this->errors = [];
        $sent = 0;
        $remaining = $this->limit ?? PackageConfig::sendingLimit();

        foreach ($this->findNewsletters() as $newsletter) {
            $definition = $this->resolveDefinition($newsletter);
            if ($definition === null) {
                continue;
            }

            foreach ($remaining > 0 ? $this->findItems($newsletter, $remaining) : [] as $item) {
                $remaining--;
                $sent += $this->sendItem($definition, $item) ? 1 : 0;
            }

            $this->finishIfComplete($newsletter);
        }

        return $sent;
    }

    /**
     * @return string[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    protected function findNewsletters(): iterable
    {
        return $this->getNewsletters()->findByParams([
            'where' => [['status = ?', NewsletterNewsletter::STATUS_SENDING]],
            'order' => [['id', 'ASC']],
        ]);
    }

    protected function findItems($newsletter, int $limit): iterable
    {
        return $this->getItems()->findByParams([
            'where' => [
                ['id_newsletter = ?', $newsletter->getId()],
                ['status = ?', NewsletterItem::STATUS_PENDING],
            ],
            'order' => [['id', 'ASC']],
            'limit' => $limit,
        ]);
    }

    protected function resolveDefinition($newsletter): ?BatchDefinition
    {
        if (
            PackageConfig::newsletterTypes() === []
            && !PackageConfig::hasNewsletterDefinition($newsletter->getOwner(), $newsletter->getType())
        ) {
            return null;
        }

        try {
            $definition = DefinitionResolver::forNewsletter($newsletter);
        } catch (Throwable $exception) {
            $this->errors[] = 'Newsletter ' . $newsletter->getId() . ': ' . $exception->getMessage();
            return null;
        }
        return $definition instanceof BatchDefinition ? $definition : null;
    }

    protected function sendItem(BatchDefinition $definition, $item): bool
    {
        try {
            $definition->sendItem($item);
            $status = NewsletterItem::STATUS_SENT;
        } catch (Throwable $exception) {
            $this->errors[] = 'Newsletter item ' . $item->getId() . ': ' . $exception->getMessage();
            $status = NewsletterItem::STATUS_ERROR;
        }

        $item->setStatus($status);
        $item->save();

        return $status === NewsletterItem::STATUS_SENT;
    }

    protected function finishIfComplete($newsletter): void
    {
        $counts = CountNewsletterItems::for($newsletter)->withRepository($this->getItems())->execute();
        if ($counts[NewsletterItem::STATUS_PENDING] > 0) {
            return;
        }
        $newsletter->setStatus(NewsletterNewsletter::STATUS_SENT);
        $newsletter->save();
    }

    protected function getNewsletters(): RecordManager
    {
        return $this->newsletters ??= NewsletterModels::newsletters();
    }

    protected function getItems(): RecordManager
    {
        return $this->items ??= NewsletterModels::newsletterItems();
    }
}
