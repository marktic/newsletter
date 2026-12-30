<?php

namespace Marktic\Newsletter\Newsletters\Models;

use Marktic\Newsletter\Base\Models\Behaviours\HasOwner\HasOwnerRepositoryTrait;
use Marktic\Newsletter\Base\Models\Behaviours\Timestampable\TimestampableManagerTrait;
use Marktic\Newsletter\Base\Models\Traits\HasDatabaseConnectionTrait;
use Marktic\Newsletter\Utility\NewsletterModels;
use Marktic\Newsletter\Utility\PackageConfig;

trait NewsletterNewslettersTrait
{
    use HasOwnerRepositoryTrait;
    use TimestampableManagerTrait;
    use HasDatabaseConnectionTrait;

    protected function initRelationsNewsletter(): void
    {
        $this->initRelationsNewsletterOwner();
        $this->initRelationsNewsletterList();
        $this->initRelationsNewsletterFilters();
    }

    protected function initRelationsNewsletterFilters(): void
    {
        $this->hasMany(
            NewsletterNewsletters::RELATION_FILTERS,
            ['class' => get_class(NewsletterModels::newsletterFilters()), 'fk' => 'id_newsletter']
        );
    }

    protected function initRelationsNewsletterList(): void
    {
        $this->belongsTo(
            NewsletterNewsletters::RELATION_LIST,
            ['class' => get_class(NewsletterModels::lists())]
        );
    }

    /**
     * @param array $params
     */
    protected function injectParams(&$params = [])
    {
        $this->injectParamsNewslettersType($params);

        parent::injectParams($params);
    }

    /**
     * Limits every search (list, open by id, count and sending) to the types of this application.
     *
     * @param array $params
     */
    protected function injectParamsNewslettersType(&$params = []): void
    {
        $types = PackageConfig::newsletterTypes();
        if ($types !== []) {
            $params['where'][] = ['type IN ?', $types];
        }
    }

    public function generatePrimaryFK(): string
    {
        return 'newsletter_id';
    }

    protected function generateTable(): string
    {
        return PackageConfig::tableName(NewsletterModels::NEWSLETTERS, NewsletterNewsletters::TABLE);
    }
}
