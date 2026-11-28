<?php

namespace Klxm\Glossary\Field;

use Override;
use Redaxo\Core\Language\Language as CoreLanguage;
use Yakamara\YForm\Field\Choice;

// Only with YForm
if (!class_exists(Choice::class)) {
    return;
}

/**
 * YForm field „Sprache“ of a term: the code of the language (de, en …) or empty for all languages. Same storage as
 * fluid's field of the same purpose, so existing data stays valid.
 */
final class Language extends Choice
{
    #[Override]
    protected function init(): void
    {
        parent::init();
        $this->label('translate:glossary_field_language');
        $this->default('');
        $this->filterable();
        $this->options(static function (): array {
            $out = ['' => 'translate:glossary_all_languages'];
            foreach (CoreLanguage::getAll() as $l) {
                $out[$l->code] = $l->name;
            }

            return $out;
        });
    }
}
