<?php

declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Phinx\Migration\AbstractMigration;

/**
 * The design saved by the visual editors can be larger than the 64 KB of a text column.
 */
final class NewsletterNewslettersContentSize extends AbstractMigration
{
    public function up(): void
    {
        $this->changeLimit(MysqlAdapter::TEXT_MEDIUM);
    }

    public function down(): void
    {
        // The columns stay large, because a smaller size would cut the saved newsletters
    }

    private function changeLimit(int $limit): void
    {
        $table_name = 'mkt_newsletter_newsletters';
        if (!$this->hasTable($table_name)) {
            return;
        }
        $table = $this->table($table_name);
        foreach (['content', 'grapesjs_data'] as $column) {
            if ($table->hasColumn($column)) {
                $table->changeColumn($column, 'text', ['null' => true, 'limit' => $limit]);
            }
        }
        $table->update();
    }
}
