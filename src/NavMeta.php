<?php

namespace Klxm\Nav;

use Redaxo\Core\Content\Article;
use Redaxo\Core\Form\Field\ArticlePicker;
use Redaxo\Core\Form\Field\Checkbox;
use Redaxo\Core\Form\Field\Text;
use Redaxo\Core\Form\Field\Url;
use Redaxo\Core\MetaInfo\AsMetaSchema;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaSchema;
use Redaxo\Core\MetaInfo\Translated;
use Redaxo\Core\Translation\Translatable;

/**
 * Meta fields of categories for the navigation (backend: edit category).
 *
 * - „Nicht in der Navigation zeigen“ (`meta_nav_hidden`, the same for all languages): the navigation leaves the category
 *   out with its children (unless `new Nav(hidden: true)`); it stays online, in its place and in breadcrumbs.
 *   The column is the one of navigation_array – switching keeps the values.
 * - „Titel in der Navigation“ (`meta_nav_title`, per language): short name in the navigation (`$item->label`).
 * - „Link in der Navigation“ (`meta_nav_link`) or „Externe Adresse“ (`meta_nav_url`): the item points there instead of
 *   the category (`$item->url`, `$item->external`), on request in a new window (`meta_nav_blank`, `$item->target`).
 *
 *     NavMeta::of($category)->navHidden;
 *     CategoryHandler::edit($id, $languageId, [], ['nav_hidden' => true]);
 */
#[AsMetaSchema(MetaEntity::Category)]
final class NavMeta extends MetaSchema
{
    #[Checkbox(new Translatable('nav_hidden'), note: new Translatable('nav_hidden_note'))]
    public bool $navHidden = false;

    #[Text(new Translatable('nav_title'), new Translatable('nav_title_note'), maxLength: 255)]
    #[Translated]
    public string $navTitle = '';

    #[ArticlePicker(new Translatable('nav_link'), note: new Translatable('nav_link_note'))]
    public ?Article $navLink = null;

    #[Url(new Translatable('nav_url'), new Translatable('nav_url_note'), maxLength: 2048)]
    public string $navUrl = '';

    #[Checkbox(new Translatable('nav_blank'))]
    public bool $navBlank = false;
}
