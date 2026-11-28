<?php

namespace Klxm\Glossary;

use Redaxo\Core\Content\Article;
use Redaxo\Core\Form\Field\ArticlePicker;
use Redaxo\Core\Form\Field\Checkbox;
use Redaxo\Core\Form\Field\Choice;
use Redaxo\Core\Form\Storage\ConfigStorage;
use Redaxo\Core\Translation\Translatable;

/**
 * Settings of the glossary – backend page „Glossar → Einstellungen“ (core form, config namespace `glossary`).
 * A project can set them in code instead: `Settings::$fixed = new Settings(...)` – the page then only shows them.
 */
final class Settings
{
    public static ?self $fixed = null;

    private static ?self $loaded = null;

    #[Checkbox(new Translatable('glossary_setting_auto'), note: new Translatable('glossary_setting_auto_note'))]
    public bool $autoMark = false;

    #[Choice(new Translatable('glossary_setting_mode'), ['page' => new Translatable('glossary_setting_mode_page'), 'section' => new Translatable('glossary_setting_mode_section')])]
    public string $mode = 'page';

    #[ArticlePicker(new Translatable('glossary_setting_page'), note: new Translatable('glossary_setting_page_note'))]
    public ?Article $page = null;

    public static function get(): self
    {
        if (null !== self::$fixed) {
            return self::$fixed;
        }
        if (null === self::$loaded) {
            self::$loaded = new self();
            self::storage()->load(self::$loaded);
        }

        return self::$loaded;
    }

    public static function storage(): ConfigStorage
    {
        return new ConfigStorage('glossary');
    }

    /** @internal after saving */
    public static function reset(): void
    {
        self::$loaded = null;
    }
}
