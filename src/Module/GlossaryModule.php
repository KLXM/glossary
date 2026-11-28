<?php

namespace Klxm\Glossary\Module;

use Klxm\Glossary\Glossary;
use Klxm\Glossary\GlossaryAddon;
use Override;
use Redaxo\Core\Content\AsModule;
use Redaxo\Core\Content\Module;
use Redaxo\Core\Translation\Translatable;

/**
 * Module „Glossar“ for websites with or without fluid: on its page the A–Z overview with search, on a term's address
 * the explanation. Output: views/glossary.php of this addon – a project can copy and adapt it.
 */
#[AsModule(Glossary::MODULE, new Translatable('glossary_title'))]
final class GlossaryModule extends Module
{
    #[Override]
    public function output(): string
    {
        $file = GlossaryAddon::instance()->getPath('views/glossary.php');

        return (static function (string $__file): string {
            ob_start();
            try {
                require $__file;
            } finally {
                $html = (string) ob_get_clean();
            }

            return $html;
        })($file);
    }
}
