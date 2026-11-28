<?php

namespace Klxm\Glossary;

use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;
use Throwable;
use Yakamara\YForm\Data\Query;
use Yakamara\YForm\Permission\Access;
use Yakamara\YForm\Table\Table;
use Yakamara\YForm\Table\Tables;

use function class_exists;
use function count;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function mb_strlen;
use function mb_substr;
use function str_starts_with;
use function strip_tags;
use function trim;

/**
 * Glossary from the YForm table {@see GlossaryTable} – the default data source. Without YForm the glossary is simply
 * not available.
 *
 * @internal
 */
final class YFormGlossaryStore implements GlossaryStore
{
    /** @var array<string, list<array<string, mixed>>> */
    private array $cache = [];

    private function table(): ?Table
    {
        if (!class_exists(Tables::class)) {
            return null;
        }
        try {
            return Tables::find(GlossaryTable::NAME);
        } catch (Throwable) {
            return null;
        }
    }

    public function available(): bool
    {
        return null !== $this->table();
    }

    public function terms(string $language, bool $all = false): array
    {
        $key = $language . ($all ? '+' : '');
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }
        $t = $this->table();
        if (null === $t) {
            return [];
        }
        try {
            $q = $t::query()->whereAny(static fn (Query $g) => $g->whereIn('lang', ['', $language])->whereNull('lang'))->orderBy('term', 'ASC')->limit(3000);
            if (!$all) {
                $q->where('online', true);
            }
            $rows = iterator_to_array($q->find(), false);
        } catch (Throwable) {
            return [];   // table not created yet (before migrate)
        }
        $out = [];
        $slugs = [];
        foreach ($rows as $r) {
            $term = trim((string) $r->get('term'));
            if ('' === $term) {
                continue;
            }
            // slug from the term; duplicates get the ID appended
            $slug = Glossary::slug($term) ?: 'begriff';
            if (isset($slugs[$slug])) {
                $slug .= '-' . $r->id;
            }
            $slugs[$slug] = true;
            $out[] = [
                'id' => (int) $r->id, 'key' => $slug, 'term' => $term,
                'short' => Glossary::short((string) $r->get('short')),
                'variants' => Glossary::splitVariants((string) $r->get('variants')),
                'long' => self::hasText($r->get('text')),
                'online' => (bool) $r->get('online'),
                'language' => (string) ($r->get('lang') ?? ''),
            ];
        }

        return $this->cache[$key] = $out;
    }

    public function longHtml(int $id, int $articleId): string
    {
        $t = $this->table();
        $r = $t ? $t::query()->where('id', $id)->first() : null;
        if (null === $t || null === $r) {
            return '';
        }
        // another addon renders its own format (fluid_plus: fluid blocks)
        $html = Extension::dispatch(new ExtensionPoint('GLOSSARY_LONG_HTML', '', ['table' => $t, 'record' => $r, 'field' => $t->getField('text'), 'article_id' => $articleId]));
        if (is_string($html) && '' !== $html) {
            return $html;
        }
        $text = $r->get('text');
        if (!is_string($text)) {
            return '';   // blocks of another format without its addon
        }

        // HTML from the text editor; blocks of another format without its addon are not shown
        return str_starts_with(trim($text), '[') || str_starts_with(trim($text), '{') ? '' : $text;
    }

    public function create(string $term, string $short, array $variants, bool $online, string $language): int
    {
        $t = $this->table() ?? throw new UserMessageException(I18n::rawMsg('glossary_not_setup_hint'));
        $term = trim(strip_tags($term));
        $short = trim(strip_tags($short));
        if ('' === $term || '' === $short) {
            throw new UserMessageException(I18n::rawMsg('glossary_required'));
        }
        if (mb_strlen($short) > Glossary::SHORT_MAX) {
            throw new UserMessageException(I18n::rawMsg('glossary_short_too_long', Glossary::SHORT_MAX));
        }
        $r = $t::create(['term' => mb_substr($term, 0, 120), 'short' => $short, 'variants' => implode("\n", $variants), 'online' => $online, 'lang' => $language]);
        $errors = $r->validate();
        if (count($errors) > 0) {
            throw new UserMessageException(I18n::rawMsg('glossary_not_saved', implode(' ', $errors->all())));
        }
        $r->save();
        $this->cache = [];

        return (int) $r->id;
    }

    public function addVariant(int $id, string $variant): void
    {
        $t = $this->table() ?? throw new UserMessageException(I18n::rawMsg('glossary_not_setup'));
        $r = $t::query()->where('id', $id)->first() ?? throw new UserMessageException(I18n::rawMsg('glossary_not_found'));
        $list = Glossary::splitVariants((string) $r->get('variants'));
        $variant = trim(strip_tags($variant));
        if ('' === $variant || in_array($variant, $list, true) || $variant === (string) $r->get('term')) {
            return;
        }
        $list[] = $variant;
        $r->set('variants', implode("\n", $list));
        $r->save();
        $this->cache = [];
    }

    public function canEdit(?User $user): bool
    {
        $t = $this->table();

        return null !== $t && null !== $user && Access::canEdit($t, $user);
    }

    public function editUrl(?int $id = null): ?string
    {
        $t = $this->table();

        return null !== $t ? Url::backendPage('yform/data', ['table' => $t->definition->name] + ($id ? ['func' => 'edit', 'id' => $id] : ['func' => 'add'])) : null;
    }

    /** Is there a long text? HTML with text, or a non-empty list of blocks (JSON) */
    private static function hasText(mixed $value): bool
    {
        if (is_array($value)) {
            return [] !== $value;   // blocks of another addon's field
        }
        $s = trim((string) $value);
        if ('' === $s) {
            return false;
        }
        if (str_starts_with($s, '[') || str_starts_with($s, '{')) {
            $data = json_decode($s, true);

            return is_array($data) && [] !== $data;
        }

        return '' !== trim(strip_tags($s));
    }
}
