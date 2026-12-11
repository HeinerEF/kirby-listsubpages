<?php
      // \site\plugins\heineref_listsubpages\index.php
/**
 * listsubpages
 *
 * By using the KirbyTag "listsubpages", a dynamically generated links list with clickable links to the subpages of the respective page (or a parent page specified in the KirbyTag) and a freely selectable heading (e.g., "Select the desired page:") can be inserted into any textarea field in the panel.
 *
 * last update 2026-12-11 by HeinerEF (some more changes to the text formatting to meet the @Kirby Team's requirements)
 * update      2026-12-08 by HeinerEF (first changes to the text formatting to meet the @Kirby Team's requirements)
 *             2026-10-03 by HeinerEF (new plugin structure by Nico)
 *             2026-09-30 by HeinerEF some updates
 *             2026-08-01 by HeinerEF some updates
 *             2026-07-26 by HeinerEF add some new options
 *             2026-05-31 by HeinerEF update README.md and here
 *             2026-05-24 by HeinerEF update README.md
 *             2026-05-12 by HeinerEF add language setup for not multilang-site
 *             2025-10-12 by HeinerEF first steps for multilanguage
 *             2025-04-24 by HeinerEF ($subpage->uri() == page()->uri()) for K5
 *             2023-07-30 by HeinerEF Option: listself: no and text
 *             2023-03-08 by HeinerEF Option: parentdir
 *             2022-12-29 by HeinerEF "r(($subpage->pagetitle() == ''), $subpage->title(), $subpage->pagetitle())" is visible text
 *             2021-12-25 by HeinerEF Options: notunlisted, nostatuses
 *             2021-01-02 by HeinerEF Option: flip [returns the elements in reverse order]
 *             2020-05-23 by HeinerEF update: role() != 'fishermen'
 *             2020-03-21 by HeinerEF update for Kirby 3.3.5
 *             2019-10-27 by HeinerEF update for Kirby 3.3.0-rc2
 *             2019-03-23 by HeinerEF K3-plugin: \site\plugins\heineref_listsubpages\index.php
 *             2017-01-09 by HeinerEF K2:        \site\tags\listsubpages.php
 */


/* dump translations at the top of the webpage for development purposes:
var_dump(
  A::keyBy(A::map(
    Dir::read(__DIR__ . '/translations'),
    fn($file) => A::merge(['lang' => F::name($file),], Yaml::decode(Data::read(__DIR__ . '/translations/' . $file)))
  ), 'lang')
);
/* */

use Kirby\Toolkit\Locale;

Kirby::plugin(
  name: 'heineref/listsubpages',
  extends: [

    // get the translations from all php language files in "./translations"
    'translations' => A::keyBy(A::map(
      Dir::read(__DIR__ . '/translations'),
      fn($file) => A::merge(['lang' => F::name($file),], Yaml::decode(Data::read(__DIR__ . '/translations/' . $file)))
    ), 'lang'),

    'tags' => [
      'listsubpages' => [
        'attr' => array(
          'text',       // $title field
          'class',      // 'listsubpages' (default), ...
          'children',   // 'listed' (default), 'unlisted', 'drafts', ... = 'all'
          'css',        // has to include the TWO quotation marks ( 2x '"' )
          'flip',       // returns the elements in reverse order
          'nostatuses', // NO status of the subpages
          'listtag',    // 'ol' = numbered list, 'ul' = bullet point (unordered list)
          'parentdir',  // parentdir
          'listself',   // listself
        ),

        'html' => function($tag) {
          $text       = $tag->attr('text');
          $class      = $tag->attr('class', 'listsubpages');
          $children   = $tag->attr('children');
          $css        = $tag->attr('css');
          $flip       = $tag->attr('flip');
          $listself   = $tag->attr('listself');
          $nostatuses = $tag->attr('nostatuses');
          $listtag    = $tag->attr('listtag', 'ul');
          $parentdir  = page($tag->attr('parentdir'));

          $kirby = kirby();

          IF (!$parentdir) {
            $parentdir = $tag->parent();
          };

          /* "children"-options:

          |   children   | draft | unlisted | listed |  comment  |
          |--------------|-------|----------|--------|-----------|
          |              |       |    x     |   x    | (default) |
          |     all      |   x   |    x     |   x    |           |
          |  onlydraft   |   x   |          |        |           |
          | onlyunlisted |       |    x     |        |           |
          |  onlylisted  |       |          |   x    |           |
          |  notlisted   |   x   |    x     |        |           |
          | notunlisted  |   x   |          |   x    |           |

          However, drafts and unlisted pages are **only visible** if the visitor of the webpage with the KirbyTag `listsubpages` is logged in!

          */

          $subpages = $parentdir->children(); // default: gets no drafts but the rest
          if       ($children == 'all') {
            $subpages = $parentdir->childrenAndDrafts();
          } elseif ($children == 'onlydraft') {
            $subpages = $parentdir->drafts();
          } elseif ($children == 'onlyunlisted') {
            $subpages = $subpages->unlisted();
          } elseif ($children == 'onlylisted') {
            $subpages = $subpages->listed();
          } elseif ($children == 'notlisted') {
            $subpages = $parentdir->childrenAndDrafts()->not($parentdir->children()->listed());
          } elseif ($children == 'notunlisted') {
            $subpages = $parentdir->childrenAndDrafts()->not($parentdir->children()->unlisted());
          };

          /* :"children"-options */

          if (!($user = $kirby->user())) { // show invisible pages ONLY for kirby-users
            $subpages = $subpages->listed();
          };

          if ($listself == 'no') {          // add " listself: no" in the content file
            $subpages = $subpages->not(page());
          };

          if ($flip) {                      // add " flip: yes" in the content file
            $subpages = $subpages->flip(); // returns the elements in reverse order
          };


          if ($subpages->count() == 0) { // Early-Return:

            return '';  // no subpages found! => **NOTHING** is displayed in the frontend

          };

          $showstatuses = option('HeinerEF.listsubpages.showstatuses', true);
          if ($nostatuses) {
            $showstatuses = false;
          };

          // ol = numbered list, ul = bullet point (unordered list)
          $listtag = option('HeinerEF.listsubpages.listtag', $listtag);

          if ($kirby->multilang()) :
            $mylocale = $kirby->languageCode();
          else:
            if (!option('locale')) :
              $mylocale = 'en';          // default
            else:
              $mylocale = r((strlen(option('locale')[LC_ALL]) > 1), option('locale')[LC_ALL], option('locale'));
            endif;
            $mylocale = substr($mylocale, 0, 2);
          endif;

          if ($tag->attr('listsubpages')) {
            $title = $tag->attr('listsubpages');
          } else {
            $title = t('HeinerEF.listsubpages.title', 'Select the desired page:', $mylocale);
          };

          $html  = '<h3 class="' . $class . '">' . $title . '</h3>' . "\n";
          $html .= '<' . $listtag . ' class="' . $class . '"' . r($css <> '', ' style=' . $css . '') .'>' . "\n";

          foreach($subpages as $subpage) {
            $html .= '  <li>';
            $mytitle = kirbytextinline(str::unhtml(r(($subpage->pagetitle() == ''), $subpage->title(), $subpage->pagetitle())));
            if (($listself == 'text') AND ($subpage->uri() == page()->uri())) { // add " listself: text" in the content file
              $html .= $mytitle;
            } else {
              $html .= '<a title="' . $mytitle . '" href="' . $subpage->url() . '">' . $mytitle . '</a>';
            };
            if ( $showstatuses AND ($subpage->status() <> 'listed') ):
              $html .= ' <span class="mini">&nbsp;<code class="pagestatus" title="' . t('HeinerEF.listsubpages.statustitle') . '">(' . I18n::translate("page.status." . $subpage->status(), $subpage->status(), $mylocale) . ')</code></span>';
            endif;
            $html .= '</li>' . "\n";
          };

          $html .= '</' . $listtag . '>' . "\n";

          return $html;

        }

      ]
    ]
  ]
);
