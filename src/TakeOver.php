<?php

namespace Klxm\Glossary;

use Redaxo\Core\Config;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Database\Table;
use Throwable;

use function is_array;

/**
 * The glossary was part of fluid until 1.0.0-beta.27 (table rex_fluid_glossary, settings in fluid's website
 * settings). Terms and settings move here once – as soon as YForm has created the new table (after `migrate`).
 * The old table stays until fluid removes it.
 *
 * @internal
 */
final class TakeOver
{
    private const string DONE = 'took_over_fluid';

    public static function run(): void
    {
        if (Config::get('glossary', self::DONE, false)) {
            return;
        }
        try {
            if (!Table::get(GlossaryTable::NAME)->exists()) {
                return;   // YForm has not created the table yet – next time
            }
            $sql = Sql::factory();
            if (Table::get('rex_fluid_glossary')->exists() && 0 === (int) ($sql->getArray('SELECT COUNT(*) AS n FROM ' . GlossaryTable::NAME)[0]['n'] ?? 0)) {
                $sql->setQuery('INSERT INTO ' . GlossaryTable::NAME . ' (id, term, variants, short, text, online, lang)
                    SELECT id, term, variants, short, text, online, lang FROM rex_fluid_glossary');
            }
            $site = Config::get('fluid', 'site', []);
            if (is_array($site) && !Config::has('glossary', 'auto_mark')) {
                Config::set('glossary', 'auto_mark', (bool) ($site['glossary'] ?? false));
                Config::set('glossary', 'mode', 'section' === ($site['glossary_mode'] ?? '') ? 'section' : 'page');
            }
            Config::set('glossary', self::DONE, true);
        } catch (Throwable) {
            // try again on the next request
        }
    }
}
