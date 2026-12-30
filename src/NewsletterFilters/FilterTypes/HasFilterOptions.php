<?php

namespace Marktic\Newsletter\NewsletterFilters\FilterTypes;

use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;

/**
 * A filter type with a known list of values. They are shown as checkboxes instead of a text field.
 */
interface HasFilterOptions
{
    /**
     * @return array<int|string, string> value => label, as plain text
     */
    public function getOptions(NewsletterNewsletter $newsletter): array;
}
