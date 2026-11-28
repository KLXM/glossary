<?php

namespace Klxm\Glossary;

use Klxm\Glossary\Field\Language;
use Klxm\Tiptap\YForm\Editor;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Translation\I18n;
use Yakamara\YForm\Attribute\AsTable;
use Yakamara\YForm\Field\Checkbox;
use Yakamara\YForm\Field\Text;
use Yakamara\YForm\Field\Textarea;
use Yakamara\YForm\Table\ListConfig;
use Yakamara\YForm\Table\Table;

use function class_exists;

// Only with YForm
if (!class_exists(Table::class)) {
    return;
}

/**
 * The glossary – ONE YForm table (`console migrate` creates it): term, spellings, short text (tooltip), text (detail
 * page), online, language.
 *
 * The long text is a text field – with tiptap installed its editor. Another addon may supply a different field via
 * the extension point GLOSSARY_TEXT_FIELD (fluid_plus: fluid blocks); the output follows GLOSSARY_LONG_HTML.
 *
 * Custom fields: no need to extend the class – a project can set an entirely different source with Glossary::$store.
 */
#[AsTable(self::NAME, label: 'translate:glossary_title', icon: 'fa-book')]
final class GlossaryTable extends Table
{
    public const string NAME = 'rex_glossary';

    public function fields(): iterable
    {
        yield Text::new('term')->label('translate:glossary_field_term')->required()->maxLength(120)->filterable();
        yield Textarea::new('variants')->label('translate:glossary_field_variants')->rows(2)
            ->notice(I18n::rawMsg('glossary_variants_notice'));
        yield Textarea::new('short')->label('translate:glossary_field_short')->required()->rows(3)
            ->notice(I18n::rawMsg('glossary_short_notice', Glossary::SHORT_MAX));
        yield self::textField();
        yield Checkbox::new('online')->label('translate:glossary_field_online')->default(true)->filterable();
        yield Language::new('lang');
    }

    public function list(ListConfig $list): ListConfig
    {
        return $list->columns('id', 'term', 'short', 'online', 'lang')->sortBy('term', 'asc');
    }

    /**
     * Long text: another addon can supply the field (extension point GLOSSARY_TEXT_FIELD, e.g. fluid_plus: fluid
     * blocks), otherwise the tiptap editor or a plain text field.
     */
    private static function textField(): mixed
    {
        $label = 'translate:glossary_field_text';
        $field = Extension::dispatch(new ExtensionPoint('GLOSSARY_TEXT_FIELD', null, ['name' => 'text', 'label' => $label]));
        if (null !== $field) {
            return $field;
        }
        if (class_exists(Editor::class)) {
            return Editor::new('text')->label($label);
        }

        return Textarea::new('text')->label($label)->rows(8);
    }
}
