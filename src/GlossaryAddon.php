<?php

namespace Klxm\Glossary;

use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Backend\MainPage;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\Translation\I18n;

/**
 * Glossary for REDAXO 6. The terms are a YForm table (YForm → Glossar); this addon marks them in the text, provides
 * overview and detail pages (module „Glossar“) and – with routes – clean addresses, sitemap and schema.org.
 */
final class GlossaryAddon extends Addon
{
    #[Override]
    public function boot(): void
    {
        TakeOver::run();   // once: terms and settings from fluid (until 1.0.0-beta.27)
        Glossary::boot();
    }

    /** Backend: only the settings – the terms are edited in the YForm table */
    #[Override]
    public function getPages(): iterable
    {
        $main = new MainPage('addons', 'glossary', I18n::msg('glossary_title'));
        $main->setIcon('rex-icon fa-solid fa-book');
        $main->setRequiredPermissions('admin');
        $main->addSubpage(new Page('settings', I18n::msg('glossary_settings')));

        yield $main;
    }
}
