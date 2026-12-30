<?php

use Marktic\Newsletter\Consents\Models\NewsletterConsents;
use Marktic\Newsletter\ConsentStatements\Models\NewsletterConsentStatements;
use Marktic\Newsletter\Contacts\Models\NewsletterContacts;
use Marktic\Newsletter\Lists\Models\NewsletterLists;
use Marktic\Newsletter\NewsletterDefinitions\BaseDefinition;
use Marktic\Newsletter\NewsletterFilters\Models\NewsletterFilters;
use Marktic\Newsletter\NewsletterItems\Models\NewsletterItems;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletters;
use Marktic\Newsletter\Subscriptions\Models\NewsletterSubscriptions;
use Marktic\Newsletter\Utility\NewsletterModels;

return [
    'models' => array(
        NewsletterModels::LISTS => NewsletterLists::class,
        NewsletterModels::SUBSCRIPTIONS => NewsletterSubscriptions::class,
        NewsletterModels::CONTACTS => NewsletterContacts::class,
        NewsletterModels::CONSENTS => NewsletterConsents::class,
        NewsletterModels::CONSENT_STATEMENTS => NewsletterConsentStatements::class,
        NewsletterModels::NEWSLETTERS => NewsletterNewsletters::class,
        NewsletterModels::NEWSLETTER_FILTERS => NewsletterFilters::class,
        NewsletterModels::NEWSLETTER_ITEMS => NewsletterItems::class,
    ),
    'tables' => [
        NewsletterModels::LISTS => NewsletterLists::TABLE,
        NewsletterModels::SUBSCRIPTIONS => NewsletterSubscriptions::TABLE,
        NewsletterModels::CONTACTS => NewsletterContacts::TABLE,
        NewsletterModels::CONSENTS => NewsletterConsents::TABLE,
        NewsletterModels::CONSENT_STATEMENTS => NewsletterConsentStatements::TABLE,
        NewsletterModels::NEWSLETTERS => NewsletterNewsletters::TABLE,
        NewsletterModels::NEWSLETTER_FILTERS => NewsletterFilters::TABLE,
        NewsletterModels::NEWSLETTER_ITEMS => NewsletterItems::TABLE,
    ],
    'database' => [
        'connection' => 'main',
        'migrations' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Newsletter Editor
    |--------------------------------------------------------------------------
    |
    | driver  - Which visual editor to use. Built-in drivers:
    |             'grapesjs'  (default) – GrapesJS + newsletter preset
    |             'unlayer'            – Unlayer (embed.js)
    |             'beefree'            – Beefree SDK
    |
    | options - Associative array passed to the editor view as $editorOptions.
    |           Driver-specific keys:
    |
    |  grapesjs: (none required – works out of the box)
    |
    |  unlayer:
    |    'project_id' => 12345,          // (optional) Unlayer project/template ID
    |
    |  beefree:
    |    'client_id'     => 'YOUR_ID',   // (required) Beefree app client ID
    |    'client_secret' => 'SECRET',    // (required) Beefree app client secret
    |
    */
    'editor' => [
        'driver'  => 'grapesjs',
        'options' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Newsletter Types
    |--------------------------------------------------------------------------
    |
    | The newsletter types of this application, for applications that share the tables.
    | Only these newsletters are listed, opened and sent. Empty means no limit.
    | Example: ['team'] or ['team', 'team-reminder'].
    |
    */
    'types' => [],

    /*
    | Definition classes must extend BaseDefinition and accept a newsletter.
    | An exact owner/type match overrides the default definition.
    | Example: ['organizations' => ['weekly' => WeeklyDefinition::class]].
    */
    'definitions' => [
        'default' => BaseDefinition::class,
        'available' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Newsletter Filters
    |--------------------------------------------------------------------------
    |
    | types - Extra filter type classes implementing
    |         Marktic\Newsletter\NewsletterFilters\FilterTypes\FilterTypeInterface.
    |         Built-in: list, channel, subscribed_after, subscribed_before.
    | default - Enabled filter names used by BaseDefinition.
    | available - Enabled filter names keyed by owner, then newsletter type.
    |             Example: ['organizations' => ['weekly' => ['list', 'channel']]].
    |             Custom definitions can override getFilterTypes() instead.
    |
    */
    'filters' => [
        'types' => [],
        'default' => [],
        'available' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview Emails
    |--------------------------------------------------------------------------
    |
    | sender - Class name or container service id implementing
    |          Marktic\Newsletter\Newsletters\Actions\Preview\PreviewEmailSenderInterface.
    |          Defaults to NativeMailPreviewSender (PHP mail()).
    | from   - Optional "From" address used by the default sender.
    |
    */
    'preview' => [
        'sender' => null,
        'from' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Batch Sending
    |--------------------------------------------------------------------------
    |
    | limit - The maximum number of items sent at each run of newsletter:send.
    |         Used by the newsletters with a BatchDefinition.
    |
    */
    'sending' => [
        'limit' => 50,
    ],
];
