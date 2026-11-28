<?php
/**
 * Module „Glossar“ (Klxm\Glossary\Module\GlossaryModule): A–Z overview with search – on a term's address the
 * explanation. Plain, semantic markup (class prefix glossary-) – copy into the project and adapt as needed.
 */

use Klxm\Glossary\Glossary;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Translation\I18n;

use function Redaxo\Core\View\escape;

$t = static fn (string $key, string|int ...$args): string => escape(I18n::msgInLocale($key, Glossary::locale(), ...$args));

if (!Glossary::available()) {
    return;
}
$here = Article::getCurrent()?->getUrl() ?? '';
$term = Glossary::current();

if (null !== $term):
    $long = $term['long'] ? Glossary::store()->longHtml((int) $term['id'], (int) (Article::getCurrentId() ?? 0)) : '';
    ?>
<article class="glossary glossary--term" data-glossary="off">
  <p class="glossary__back"><a href="<?= escape($here) ?>">← <?= $t('glossary_ui_back') ?></a></p>
  <h2 class="glossary__title"><?= escape($term['term']) ?></h2>
  <?php if ($term['variants']): ?><p class="glossary__alt"><?= $t('glossary_ui_also') ?>: <?= escape(implode(', ', $term['variants'])) ?></p><?php endif ?>
  <p class="glossary__short"><?= escape($term['short']) ?></p>
  <?php if ('' !== $long): ?><div class="glossary__long"><?= $long ?></div><?php endif ?>
</article>
<?php
    return;
endif;

$terms = Glossary::terms();
$groups = [];
foreach ($terms as $x) {
    $first = mb_strtoupper(mb_substr(Normalizer::normalize($x['term'], Normalizer::FORM_D) ?: $x['term'], 0, 1));
    $groups[preg_match('~\p{Lu}~u', $first) ? $first : '#'][] = $x;
}
ksort($groups);
?>
<section class="glossary" data-glossary="off">
  <?php if (!$terms): ?>
  <p class="glossary__empty"><?= $t('glossary_ui_empty') ?></p>
  <?php else: ?>
  <?php if (count($groups) > 1): ?>
  <nav class="glossary__az" aria-label="<?= $t('glossary_ui_letters') ?>"><ul role="list">
    <?php foreach (array_keys($groups) as $l): ?><li><a href="#glossary-<?= escape('#' === $l ? 'x' : $l) ?>"><?= escape($l) ?></a></li><?php endforeach ?>
  </ul></nav>
  <?php endif ?>
  <?php foreach ($groups as $l => $list): ?>
  <div class="glossary__group" id="glossary-<?= escape('#' === $l ? 'x' : $l) ?>">
    <h2 class="glossary__letter"><?= escape($l) ?></h2>
    <dl class="glossary__list">
      <?php foreach ($list as $x): ?>
      <div class="glossary__item">
        <dt><?= null !== $x['url'] ? '<a href="' . escape($x['url']) . '">' . escape($x['term']) . '</a>' : escape($x['term']) ?></dt>
        <dd><?= escape($x['short']) ?></dd>
      </div>
      <?php endforeach ?>
    </dl>
  </div>
  <?php endforeach ?>
  <?php endif ?>
</section>
