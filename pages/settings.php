<?php

use Klxm\Glossary\Settings;
use Redaxo\Core\Form\Form;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Message;

$fixed = null !== Settings::$fixed;
$settings = $fixed ? Settings::$fixed : new Settings();
if (!$fixed) {
    Settings::storage()->load($settings);
}
$form = new Form($settings, title: new Translatable('glossary_settings'), disabled: $fixed ? ['autoMark', 'mode', 'page'] : []);

if (!$fixed && $form->handleRequest()) {
    Settings::storage()->save($settings);
    Settings::reset();
    echo Message::success(I18n::msg('glossary_settings_saved'));
}
if ($fixed) {
    echo Message::info(I18n::msg('glossary_settings_fixed'));
}

echo $form->render();
