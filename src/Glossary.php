<?php

namespace Klxm\Glossary;

use Klxm\Routes\RouteMatch;
use Klxm\Routes\Router;
use Klxm\Routes\Routes;
use Klxm\Routes\Seo\PageMeta;
use Klxm\Routes\Sitemap;
use Redaxo\Core\Addon\ExtensionPoint\AddonsBooted;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\ExtensionPoint\ResponseOutputFilter;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Str;
use Throwable;

use function array_key_exists;
use function array_map;
use function array_merge;
use function array_fill;
use function array_slice;
use function array_values;
use function count;
use function array_unique;
use function class_exists;
use function html_entity_decode;
use function implode;
use function in_array;
use function is_array;
use function mb_strlen;
use function mb_strrpos;
use function mb_strtolower;
use function mb_substr;
use function preg_replace;
use function preg_split;
use function rtrim;
use function str_contains;
use function str_starts_with;
use function stripos;
use function strip_tags;
use function strlen;
use function strripos;
use function strtolower;
use function substr;
use function substr_replace;
use function trim;

use const ENT_HTML5;
use const ENT_QUOTES;

/**
 * The website's glossary (after KLXM Studio, Core\Glossary, MIT): terms with spellings, short text and long text.
 * Works on its own – it needs YForm only; routes (clean addresses, sitemap) and other addons are optional.
 *
 *  - Data: {@see GlossaryStore}, by default the YForm table rex_glossary ({@see GlossaryTable}). Other source:
 *    `Glossary::$store = new MyStore();` in Project::configure().
 *  - Marking (setting „Begriffe automatisch markieren“, off by default): annotator on the finished HTML of each page,
 *    at the first occurrence per page or section, never in links, headings, buttons, navigation, header, footer, code;
 *    tooltip via popover. Not on the term's own detail page. Exclude: data-glossary="off" on an element.
 *  - Overview and detail pages: the module „Glossar“ ({@see Module\GlossaryModule}) or an element of another addon on
 *    one page; each term has the address {page}/{slug} (with routes) or {page}?begriff={slug}.
 *
 * Extension points for other addons (e.g. fluid_plus): GLOSSARY_PAGE_MODULES (module keys of the overview),
 * GLOSSARY_ANNOTATE (false = do not mark this response), GLOSSARY_ASSETS (own stylesheet and script),
 * GLOSSARY_TEXT_FIELD and GLOSSARY_LONG_HTML (format of the long text).
 */
final class Glossary
{
    public const int SHORT_MAX = 240;
    public const string MODULE = 'glossary.list';
    public const string PARAM = 'begriff';

    public static ?GlossaryStore $store = null;

    /** Term of this request's detail page (or null) */
    private static ?array $current = null;

    public static function store(): GlossaryStore
    {
        return self::$store ??= new YFormGlossaryStore();
    }

    public static function available(): bool
    {
        return self::store()->available();
    }

    /** Mark automatically? (setting, off by default) */
    public static function enabled(): bool
    {
        return Settings::get()->autoMark && self::available();
    }

    public static function language(?int $id = null): string
    {
        return (null !== $id ? Language::get($id) : Language::getCurrent())->code ?? 'de';
    }

    /** @return list<array<string, mixed>> Terms of the language with the detail page URL */
    public static function terms(?int $languageId = null, bool $all = false): array
    {
        $lang = $languageId ?? Language::getCurrentId();
        $page = self::page($lang);

        return array_map(static fn (array $t) => $t + ['url' => null !== $page ? self::termUrl($page, $lang, (string) $t['key']) : null, 'more' => $t['long'], 'draft' => !$t['online']],
            self::store()->terms(self::language($lang), $all));
    }

    /** Address of a term: with routes {page}/{slug}, otherwise {page}?begriff={slug} */
    public static function termUrl(int $page, int $languageId, string $slug): string
    {
        if (class_exists(Router::class)) {
            $format = Router::config()->format;

            return $format->strip(Router::url($page, $languageId)) . '/' . $format->append($slug);
        }

        return Url::article($page, $languageId, [self::PARAM => $slug]);
    }

    /** Page with the overview (setting, otherwise the first online page with a glossary module, live version) */
    public static function page(int $languageId): ?int
    {
        static $cache = [];
        if (array_key_exists($languageId, $cache)) {
            return $cache[$languageId];
        }
        $fixed = Settings::get()->page?->id ?? 0;
        if ($fixed > 0 && null !== Article::get($fixed, $languageId)) {
            return $cache[$languageId] = $fixed;
        }
        /** @var list<string> $modules */
        $modules = array_values(array_unique(array_merge([self::MODULE], (array) Extension::dispatch(new ExtensionPoint('GLOSSARY_PAGE_MODULES', [])))));
        try {
            $in = implode(',', array_fill(0, count($modules), '?'));
            $row = Sql::factory()->getArray('SELECT s.article_id FROM rex_article_slice s JOIN rex_article_translation t ON t.article_id = s.article_id AND t.language_id = s.language_id
                WHERE s.module IN (' . $in . ') AND s.language_id = ? AND s.revision = ? AND s.status = 1 AND t.status = 1 ORDER BY s.article_id LIMIT 1', [...$modules, $languageId, ArticleRevision::LIVE]);
            $cache[$languageId] = isset($row[0]) ? (int) $row[0]['article_id'] : null;
        } catch (Throwable) {
            $cache[$languageId] = null;
        }

        return $cache[$languageId];
    }

    /** Term of this request's detail page (or null) */
    public static function current(): ?array
    {
        return self::$current;
    }

    /** Slug of a term: as routes would make it, otherwise transliterated by the core */
    public static function slug(string $term): string
    {
        if (class_exists(Routes::class)) {
            return Routes::slugify($term);
        }

        return trim((string) preg_replace('~-+~', '-', Str::normalize(mb_strtolower($term), '-')), '-');
    }

    public static function short(string $s): string
    {
        $s = trim((string) preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (mb_strlen($s) <= self::SHORT_MAX) {
            return $s;
        }
        $cut = mb_substr($s, 0, self::SHORT_MAX - 1);
        $sp = mb_strrpos($cut, ' ');

        return rtrim(false !== $sp && $sp > self::SHORT_MAX * .6 ? mb_substr($cut, 0, $sp) : $cut, ' ,;:–-') . '…';
    }

    /** @return list<string> Spellings: one per line, or separated by comma or semicolon */
    public static function splitVariants(string $s): array
    {
        $out = [];
        foreach (preg_split('~[\r\n;,]+~u', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: [] as $v) {
            $v = trim((string) preg_replace('~\s+~u', ' ', $v));
            if ('' !== $v && mb_strlen($v) <= 80 && !in_array($v, $out, true)) {
                $out[] = $v;
            }
        }

        return array_slice($out, 0, 20);
    }

    // ------------------------------------------------------------------ Registration

    /** @internal GlossaryAddon::boot() */
    public static function boot(): void
    {
        if (class_exists(Router::class)) {
            self::bootRoutes();
        } elseif (Core::isFrontend()) {
            // without routes: detail page as {page}?begriff={slug}
            Extension::register(AddonsBooted::class, static function (): void {
                $slug = Request::get(self::PARAM, 'string', '');
                if ('' !== $slug && self::available()) {
                    foreach (self::terms() as $t) {
                        if ($t['key'] === $slug) {
                            self::$current = $t;
                            break;
                        }
                    }
                }
            });
        }
        if (Core::isFrontend()) {
            Extension::register(ResponseOutputFilter::class, static fn (ExtensionPoint $ep): string => self::annotate((string) $ep->subject));
        }
    }

    /** With routes: detail pages {overview}/{slug}, sitemap entries, schema.org DefinedTerm(Set) */
    private static function bootRoutes(): void
    {
        Router::resolver(static function (string $full, int $lang): ?RouteMatch {
            if ('' === $full || !self::available() || null === ($page = self::page($lang))) {
                return null;
            }
            $base = (string) Routes::path($page, $lang);
            if ('' === $base || !str_starts_with(strtolower($full), strtolower($base) . '/')) {
                return null;
            }
            $slug = substr($full, strlen($base) + 1);
            foreach (self::terms($lang) as $t) {
                if ($t['key'] === $slug) {
                    self::$current = $t;

                    return new RouteMatch($page, $lang, [self::PARAM => $t['id']], (string) $t['url'], cacheRedirect: false,
                        meta: new PageMeta(title: (string) $t['term'], description: (string) $t['short'], type: 'article'));
                }
            }

            return null;
        });
        Sitemap::children(static function (int $id, int $lang, string $loc): iterable {
            if (self::available() && $id === self::page($lang)) {
                foreach (self::terms($lang) as $t) {
                    yield ['loc' => Router::absolute((string) $t['url'])];
                }
            }
        });
        Extension::register(\Klxm\Routes\ExtensionPoint\StructuredGraph::class, static function (\Klxm\Routes\ExtensionPoint\StructuredGraph $ep): array {
            $graph = $ep->subject;
            $article = $ep->article;
            if (null === ($page = self::page($article->languageId)) || $page !== $article->id) {
                return $graph;
            }
            $setUrl = Router::canonical($page, $article->languageId);
            $set = ['@type' => 'DefinedTermSet', '@id' => $setUrl . '#set', 'name' => $article->name, 'url' => $setUrl];
            $abs = static fn (?string $u): string => Router::absolute((string) $u);
            if (null !== ($t = self::$current)) {
                $graph[] = ['@type' => 'DefinedTerm', '@id' => $abs($t['url']) . '#term', 'name' => $t['term'], 'description' => $t['short'],
                    'url' => $abs($t['url']), 'inDefinedTermSet' => $set] + ($t['variants'] ? ['alternateName' => $t['variants']] : []);
            } else {
                $set['hasDefinedTerm'] = array_map(static fn (array $x) => ['@type' => 'DefinedTerm', '@id' => $abs($x['url']) . '#term', 'name' => $x['term'], 'url' => $abs($x['url'])],
                    array_slice(self::terms($article->languageId), 0, 500));
                $graph[] = $set;
            }

            return $graph;
        });
    }

    // ------------------------------------------------------------------ Marking

    /**
     * Whole page: marks terms and – only if something was marked – includes stylesheet and script.
     * Unchanged when the glossary is off, for responses that are not a page and when another addon says so
     * (GLOSSARY_ANNOTATE, e.g. fluid while editing).
     */
    public static function annotate(string $html): string
    {
        if (!self::enabled() || !str_contains($html, '</body>') || !str_starts_with(Response::getStatus(), '200')
            || false === Extension::dispatch(new ExtensionPoint('GLOSSARY_ANNOTATE', true))) {
            return $html;
        }
        $terms = self::terms();
        if (!$terms) {
            return $html;
        }
        $a = new Annotator($terms, ['mode' => 'section' === Settings::get()->mode ? 'section' : 'page', 'headings' => 3,
            'exclude' => null !== self::$current ? [(int) self::$current['id']] : [], 'labels' => self::labels(), 'lang' => self::language()]);
        $out = $a->annotate($html);
        if (0 === $a->count) {
            return $html;
        }

        return self::assets($out);
    }

    /** @return array<string, string> Fixed texts of the tooltips, in the language of the page */
    public static function labels(): array
    {
        $locale = self::locale();

        return ['more' => I18n::msgInLocale('glossary_ui_more', $locale), 'close' => I18n::msgInLocale('glossary_ui_close', $locale),
            'draft' => I18n::msgInLocale('glossary_ui_draft', $locale), 'newtab' => I18n::msgInLocale('glossary_ui_newtab', $locale)];
    }

    /** Locale for visitor texts: from the code of the current language (de → de_de, en → en_gb) */
    public static function locale(): string
    {
        return 'en' === substr(self::language(), 0, 2) ? 'en_gb' : 'de_de';
    }

    /** Stylesheet and script of the tooltips (once); another addon can supply its own (GLOSSARY_ASSETS) */
    public static function assets(string $html): string
    {
        $addon = GlossaryAddon::instance();
        $files = Extension::dispatch(new ExtensionPoint('GLOSSARY_ASSETS', ['css' => $addon->getAssetsUrl('glossary.css'), 'js' => $addon->getAssetsUrl('glossary.js')]));
        $files = is_array($files) ? $files : [];
        if ('' === (string) ($files['js'] ?? '') || str_contains($html, (string) $files['js'])) {
            return $html;
        }
        $css = '' !== (string) ($files['css'] ?? '') ? '<link rel="stylesheet" href="' . \Redaxo\Core\View\escape((string) $files['css']) . '">' : '';
        $js = '<script src="' . \Redaxo\Core\View\escape((string) $files['js']) . '" defer></script>';
        if ('' !== $css && false !== ($p = stripos($html, '</head>'))) {
            $html = substr_replace($html, $css . "\n", $p, 0);
        }

        return false !== ($p = strripos($html, '</body>')) ? substr_replace($html, $js . "\n", $p, 0) : $html . $js;
    }
}
