<?php

namespace Marktic\Newsletter\NewsletterFilters\Actions;

use Marktic\Newsletter\NewsletterFilters\Exceptions\InvalidFilter;
use Marktic\Newsletter\NewsletterFilters\FilterTypes\FilterTypeInterface;
use Marktic\Newsletter\NewsletterFilters\FilterTypes\FilterTypes;
use Marktic\Newsletter\NewsletterFilters\Models\NewsletterFilter;
use Marktic\Newsletter\Utility\NewsletterModels;
use Nip\Records\AbstractModels\RecordManager;

/**
 * Changes the values of a filter. Its type stays the same.
 */
class UpdateNewsletterFilter
{
    protected $newsletter;
    protected $filterId;
    protected mixed $values = null;
    protected ?RecordManager $repository = null;
    /** @var FilterTypeInterface[]|null */
    protected ?array $filterTypes = null;

    public static function for($newsletter, $filterId): self
    {
        $action = new static();
        $action->newsletter = $newsletter;
        $action->filterId = $filterId;
        return $action;
    }

    public function withValues(mixed $values): self
    {
        $this->values = $values;
        return $this;
    }

    public function withRepository(RecordManager $repository): self
    {
        $this->repository = $repository;
        return $this;
    }

    /**
     * @param array<string, FilterTypeInterface> $types
     */
    public function withFilterTypes(array $types): self
    {
        $this->filterTypes = $types;
        return $this;
    }

    /**
     * @return NewsletterFilter
     * @throws InvalidFilter
     */
    public function execute()
    {
        $newsletterId = (int)$this->newsletter?->getId();
        $filterId = is_numeric($this->filterId) ? (int)$this->filterId : 0;

        $filter = $filterId > 0 ? $this->getRepository()->findOne($filterId) : null;
        if (!$filter || $newsletterId < 1 || (int)$filter->getIdNewsletter() !== $newsletterId) {
            throw new InvalidFilter('Newsletter filter not found');
        }

        $types = $this->filterTypes ?? FilterTypes::forNewsletter($this->newsletter);
        $type = $types[$filter->getType()] ?? null;
        if ($type === null) {
            throw new InvalidFilter(sprintf('Newsletter filter type [%s] is not available', (string)$filter->getType()));
        }

        $filter->setValues($type->normalizeValues($this->values));
        $filter->save();

        return $filter;
    }

    protected function getRepository(): RecordManager
    {
        return $this->repository ??= NewsletterModels::newsletterFilters();
    }
}
