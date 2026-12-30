<?php

namespace Marktic\Newsletter\Utility;

use Exception;
use Marktic\Newsletter\Base\Exceptions\NewsletterException;
use Marktic\Newsletter\NewsletterDefinitions\BaseDefinition;
use Marktic\Newsletter\NewsletterServiceProvider;
use Nip\Config\Config;

/**
 * Class PackageConfig
 * @package ByTIC\PackageBase\Utility
 */
class PackageConfig extends \ByTIC\PackageBase\Utility\PackageConfig
{
    /** @var static|null */
    private static $current = null;

    protected $name = NewsletterServiceProvider::NAME;

    /**
     * Keeps its own instance, because the one of SingletonTrait can not be reset.
     *
     * @return static
     */
    public static function instance()
    {
        return self::$current ??= new static();
    }

    public static function configPath(): string
    {
        return __DIR__ . '/../../config/mkt_newsletter.php';
    }

    public static function tableName($name, $default = null)
    {
        return static::instance()->get('tables.' . $name, $default);
    }

    public static function defaultCurrencyCode($default = null)
    {
        return static::instance()->get('currencies.default', $default);
    }

    public static function rulesCondition($default = [])
    {
        return static::instance()->get('rules.conditions', $default);
    }

    /**
     * @return string|null
     * @throws Exception
     */
    public static function databaseConnection(): ?string
    {
        return (string)static::instance()->get('database.connection');
    }

    public static function shouldRunMigrations(): bool
    {
        return static::instance()->get('database.migrations', false) !== false;
    }

    public static function editorDriver(): string
    {
        return (string)static::instance()->get('editor.driver', 'grapesjs');
    }

    public static function editorOptions(): array
    {
        return static::configArray('editor.options');
    }

    /**
     * The newsletter types of this application. Empty when it is not limited to its own types.
     *
     * @return string[]
     */
    public static function newsletterTypes(): array
    {
        return array_values(static::configArray('types'));
    }

    /**
     * If the owner and the type have their own definition, not the default one.
     */
    public static function hasNewsletterDefinition(?string $owner, ?string $type): bool
    {
        $available = static::configArray('definitions.available');
        return $owner !== null && $type !== null && isset($available[$owner][$type]);
    }

    public static function newsletterDefinitionClass(?string $owner, ?string $type): string
    {
        $class = static::instance()->get('definitions.default', BaseDefinition::class);
        $available = static::configArray('definitions.available');
        if ($owner !== null && $type !== null && array_key_exists($owner, $available)) {
            if (!is_array($available[$owner])) {
                throw new NewsletterException('Newsletter definitions must be keyed by owner and type.');
            }
            if (array_key_exists($type, $available[$owner])) {
                $class = $available[$owner][$type];
            }
        }
        if (!is_string($class) || $class === '') {
            throw new NewsletterException('Newsletter definitions must be configured as class names.');
        }
        return $class;
    }

    /**
     * Extra newsletter filter type classes (implementing FilterTypeInterface).
     */
    public static function filterTypes(): array
    {
        return static::configArray('filters.types');
    }

    /**
     * Enabled filter names for an owner and newsletter type.
     */
    public static function availableFilterTypes(?string $owner, ?string $type): array
    {
        $default = static::configArray('filters.default');
        if ($owner === null || $type === null) {
            return $default;
        }

        return static::configArray('filters.available.' . $owner . '.' . $type, $default);
    }

    protected static function configArray(string $key, array $default = []): array
    {
        $value = static::instance()->get($key, $default);
        return $value instanceof Config ? $value->toArray() : (array)$value;
    }

    /**
     * Class name (or container id) of the PreviewEmailSenderInterface implementation.
     */
    public static function previewEmailSender(): ?string
    {
        $sender = static::instance()->get('preview.sender');
        return $sender ? (string)$sender : null;
    }

    /**
     * The maximum number of items sent at each run of the newsletter:send command.
     */
    public static function sendingLimit(): int
    {
        return (int)static::instance()->get('sending.limit', 50);
    }

    public static function previewEmailFrom(): ?string
    {
        $from = static::instance()->get('preview.from');
        return $from ? (string)$from : null;
    }

    /**
     * Reset the singleton instance.
     *
     * Intended for use in tests only, to ensure each test reads a fresh
     * copy of the configuration from the container.
     *
     * @internal
     */
    public static function resetInstance(): void
    {
        self::$current = null;
    }
}
