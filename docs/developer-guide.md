# Pressylo: Developer Guide

> **Status:** version 1, 30 December 2026. The examples of sections 3 and 5 are taken out of this file and run by the tests.
> **For developers only.** A normal user needs the plugin and the theme Pressylo Daily, and nothing from this file.

## Contents

1. Which way? · 2. Where the data comes from · 3. Child theme in five steps · 4. What can be replaced · 5. An own front page layout · 6. Functions · 7. Hooks · 8. Rules · 9. A completely own theme · 10. Extending the plugin · 11. Checklist

---

## 1. Which way?

| You want | Way |
|---|---|
| Other color, font, logo, header | Settings in the Newsroom. No code |
| A few own templates, or an own layout beside ours | **Child theme** (sections 3 to 5) |
| A completely different website | Own theme (section 9) |
| New functions, not design | Small own plugin (section 10) |

**Never change files of Pressylo or Pressylo Daily themselves.** The next update overwrites them.

---

## 2. Where the data comes from

```
Pressylo (plugin): articles, sections, ads, SEO, cache
        ↓  PHP functions and hooks
Theme or child theme: HTML and CSS
        ↓
Reader
```

A template asks for data, prints it, and decides nothing. No SQL, no `WP_Query` for news lists, no REST calls for the content.

---

## 3. Child theme in five steps

**1.** Install and keep Pressylo Daily. The child theme needs it.

**2.** Make a folder `wp-content/themes/my-newspaper/`.

**3.** Add `style.css`. The line `Template` connects both themes:

<!-- file: style.css -->
```css
/*
Theme Name: My Newspaper
Template: pressylo-daily
Version: 1.0.0
Requires PHP: 8.3
Text Domain: my-newspaper
*/

.pressylo-daily-card__title {
	letter-spacing: -0.01em;
}

/* For the layout in Section 5. */
.my-newspaper-zone {
	width: min(1280px, 100% - 32px);
	margin: 24px auto 40px;
}

@media (min-width: 900px) {
	.my-newspaper-zone--in_depth {
		display: grid;
		grid-template-columns: repeat(4, minmax(0, 1fr));
		gap: 24px;
	}

	.my-newspaper-zone--in_depth h2 {
		grid-column: 1 / -1;
	}
}
```

**4.** Copy only the files you want to change, with the same path. Example: `template-parts/article/header.php`.

**5.** Activate the child theme under Appearance → Themes. Colors, fonts and menus are taken over once by itself.

**Other colors or spacing:** a `theme.json` with only the values that differ.

---

## 4. What can be replaced

| Part | File |
|---|---|
| News cards | `template-parts/card/card.php`, or for one kind only `card-{lead, standard, compact, headline, list, opinion}.php` |
| Front page | `template-parts/front/layout-{key}.php`, `look-{key}.php`. In names of looks `-` stands instead of `_` |
| Parts of an article | `template-parts/article/{header, byline, lead-media, corrections, series, end, more}.php` |
| Header, menu, breaking bar | `template-parts/site/…` |
| Special coverage, newest articles, corrections and other pages of the plugin | `pressylo/{page}.php` |
| News blocks in the text | `pressylo/blocks/{name}.php`, for example `related-story.php`. `$args` holds what the editor chose |
| Whole page types | `single.php`, `category.php`, `author.php` … Only if the parts above are not enough |

- Data arrives in `$args`. The comment at the top of each file lists it.
- Each file has a line `@version`. If ours becomes newer than your copy, Health in the Newsroom names it. Compare and take over what matters.
- Files in `inc/` are internal. Do not copy or call them.

---

## 5. An own front page layout

**1. Declare it** in `functions.php` of the child theme. It then appears in the Newsroom beside our four, and editors fill it as usual:

<!-- file: functions.php -->
```php
<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'pressylo_daily_support', 'my_newspaper_add_layout' );

/**
 * Adds the layout "Weekend" to the Newsroom.
 *
 * @param array $support What the theme declares to Pressylo.
 * @return array
 */
function my_newspaper_add_layout( $support ) {
	$support['front_page_layouts']['my_newspaper_weekend'] = array(
		'label' => __( 'Weekend', 'my-newspaper' ),
		'zones' => array(
			array(
				'key'        => 'lead_story',
				'label'      => __( 'Lead story', 'my-newspaper' ),
				'min'        => 1,
				'max'        => 1,
				'fill_modes' => array( 'mixed', 'newest' ),
			),
			array(
				'key'        => 'in_depth',
				'label'      => __( 'Long reads', 'my-newspaper' ),
				'min'        => 0,
				'max'        => 4,
				'fill_modes' => array( 'newest', 'mixed' ),
				'looks'      => array( 'card_row', 'wide_feature' ),
				'is_movable' => true,
			),
		),
	);

	return $support;
}
```

**2. Print it** in `template-parts/front/layout-my_newspaper_weekend.php`:

<!-- file: template-parts/front/layout-my_newspaper_weekend.php -->
```php
<?php
/**
 * Layout "Weekend".
 *
 * @var array $args {
 *     @type array $zones Zones in the order of the editor.
 * }
 */

defined( 'ABSPATH' ) || exit;

foreach ( $args['zones'] as $key => $zone ) :
	if ( empty( $zone['articles'] ) ) {
		continue;
	}
	?>
	<section class="my-newspaper-zone my-newspaper-zone--<?php echo esc_attr( $key ); ?>">
		<?php if ( 'lead_story' !== $key ) : ?>
			<h2><?php echo esc_html( $zone['label'] ); ?></h2>
		<?php endif; ?>

		<?php
		$kind = 'lead_story' === $key ? 'lead' : 'standard';
		foreach ( $zone['articles'] as $article_id ) {
			get_template_part(
				'template-parts/card/card',
				$kind,
				array(
					'article' => pressylo_get_article( $article_id ),
					'kind'    => $kind,
					'level'   => 'lead' === $kind ? 'h2' : 'h3',
				)
			);
		}
		?>
	</section>
	<?php
	if ( 'lead_story' === $key ) {
		do_action( 'pressylo_ad_slot', 'front_1' );
	}
endforeach;
```

- **Use our zone keys where the meaning is the same,** for example `lead_story`. Then the placed stories stay when somebody changes the layout.
- `fill_modes`: `manual` only what editors place, `mixed` placed stories first and then the newest, `newest`, `live`, `coverage`, `most_read`, and `by_itself` for blocks without articles.
- Own keys begin with the name of your theme.
- If the child theme is switched off, the front page returns to our layout `modern`. No story is lost.

---

## 6. Functions

The full list with all fields is in [plugin-architecture.md](plugin-architecture.md), Section 22.2. The most used:

| Need | Function |
|---|---|
| Everything about an article | `pressylo_get_article( $post )` |
| Authors of an article | `pressylo_get_byline( $post )` |
| Front page, section page | `pressylo_get_front_page()`, `pressylo_get_section_page( $section_id )` |
| Newest, most read, related | `pressylo_get_latest_articles( $args )`, `pressylo_get_most_read( $args )`, `pressylo_get_related_articles( $post, $limit )` |
| Breaking news, live blog, corrections | `pressylo_get_breaking_items()`, `pressylo_get_breaking_look()`, `pressylo_get_live_updates( $article_id, $limit )`, `pressylo_get_corrections( $post )` |
| E-paper | `pressylo_get_epaper_editions( $args )` |
| Logo and colors | `pressylo_get_brand()` |
| Name, imprint, social profiles | `pressylo_get_publication()` |

- They return **unescaped** values. Escape when printing. Fields ending in `_html` are finished HTML, print them with `wp_kses_post()`.
- Unpublished or embargoed content is never returned.
- Outside of a child theme of ours, check `function_exists()` first.

---

## 7. Hooks

**Places where the plugin prints something.** Keep them in your templates:

| Hook | Prints |
|---|---|
| `do_action( 'pressylo_ad_slot', $key )` | Ad. All keys are in [theme-architecture.md](theme-architecture.md), Section 10 |
| `do_action( 'pressylo_article_tools', $post )` | Save, follow |
| `do_action( 'pressylo_follow_button', $type, $id )` | Follow, with the bell for push |
| `do_action( 'pressylo_push_button' )` | "Get notifications" |
| `do_action( 'pressylo_reader_menu' )` | Account link |
| `do_action( 'pressylo_newsletter_form', $args )` | Sign-up form |

**Places where you can add something** without copying a file: `pressylo_daily_before_header`, `pressylo_daily_after_header`, `pressylo_daily_before_article`, `pressylo_daily_after_article`, `pressylo_daily_before_footer`, `pressylo_daily_after_footer`.

---

## 8. Rules

1. **Never leave out** the label and sponsor of paid articles, the notice about paid links, corrections, and the explanation of a retraction. Law or trust need them.
2. **Nothing personal in the HTML:** no user name, no nonce. Pages are kept in a cache and shown to everyone.
3. **Escape everything** where it is printed: `esc_html()`, `esc_attr()`, `esc_url()`.
4. **Colors only through the CSS variables** of the theme, so light and dark mode keep working.
5. **One `h1`,** then `h2` for zones and `h3` for cards.
6. **Images** through `wp_get_attachment_image()`, with their size, so nothing jumps.
7. No SEO tags, no counting and no caching in the theme. The plugin does this.
8. No scripts from foreign servers.
9. Own functions, classes and keys begin with the name of your theme.

---

## 9. A completely own theme

1. Declare support on `init` with a priority below 10:

```php
add_theme_support(
	'pressylo',
	array(
		'api'                => 1,
		'front_page_layouts' => array( /* as in section 5 */ ),
		'ad_slots'           => array(
			'front_1' => array(
				'label'   => __( 'Front page, place 1', 'my-newspaper' ),
				'sizes'   => array(
					'phone'   => array( '300x250' ),
					'tablet'  => array( '728x90' ),
					'desktop' => array( '970x250', '728x90' ),
				),
				'largest' => array(
					'phone'   => '336x480',
					'tablet'  => '728x250',
					'desktop' => '1280x360',
				),
			),
		),
	)
);
```

2. Print the data with the functions of section 6 and fire the hooks of section 7.
3. Follow the rules of section 8.

Without this declaration a theme works too. The plugin then adds labels, corrections and some ad places to the text by itself.

---

## 10. Extending the plugin

Functions belong in a small own plugin, not in a theme. Otherwise they are gone when the design changes.

| Want | Way |
|---|---|
| React when something happens | Hooks `pressylo_{event}`, for example `pressylo_article_published`. List: [plugin-architecture.md](plugin-architecture.md), Section 23.2 |
| A whole own part: actions, automation steps, kinds of messages | A module, with the hook `pressylo_register_modules` |
| Another email provider | Hook `pressylo_register_email_providers`, a class that extends `Pressylo\Extension\EmailProvider` |
| Another AI service | Hook `pressylo_register_ai_providers`, a class that extends `Pressylo\Extension\AiProvider` |
| Another social network | Hook `pressylo_register_social_networks` |
| Other words for sensitive topics | Filter `pressylo_sensitive_words` |
| Another ad network | `pressylo_register_ad_networks`: [plugin-architecture.md](plugin-architecture.md), Section 14.4 |
| Use the counted visits | `pressylo_visits_counted` |
| Decide whether a visit may be counted, for example with an own question for consent | Filter `pressylo_may_count_visit` |
| Another kind of story | Filter `pressylo_story_formats`: name by key. It works like a standard article with its own word above the headline |
| Another list of the most read articles | Filter `pressylo_most_read`, with `period`, `section_id` and `limit` |
| Change the data for search engines | Filters `pressylo_page_data` for the whole page and `pressylo_article_data` for one article |
| End own keys when an account is in the wrong hands | Action `pressylo_account_programs_ended` with the id of the user. Runs after a new password through a link and when somebody is suspended |
| Another check for search engines | Filter `pressylo_search_checks`, a list of `SearchCheck` |
| Another step in "Your next steps" | Filter `pressylo_next_steps`, made with `NextSteps::describe()` |
| Words of an own email that the newspaper can change | A module with an `EmailText` in the registry `email_texts`, written with `EmailTexts` |
| An example of an own email in the settings | Filter `pressylo_email_samples`: label and `EmailMessage` by key |
| Form for a notice | Hook `pressylo_classified_form` in `pressylo/classifieds.php` |
| Another sitemap | Filter `pressylo_sitemaps`: name, and a function that returns the addresses |
| Connect another program | REST API and webhooks, Section 19 there |
| Connect an AI app | MCP, Section 20 there |

### Use the API

1. The owner creates a key in the Newsroom under "API", with the rights the program needs.
2. Send it with each request: `Authorization: Bearer <key>`.
3. The screen "What programs can do" lists every action with an example.

An app that delivers articles gets its own key from "Imports". It can only send articles:

```
POST /wp-json/pressylo/v1/content-import/submit-item
{ "external_id": "4711", "headline": "…", "body": "<p>…</p>", "source_urls": [ "https://…" ] }
```

**Webhooks** carry a signature. Check it before you trust a message: [plugin-architecture.md](plugin-architecture.md), Section 19.3.

---

## 11. Checklist before going live

- [ ] Front page, section, article, author, search and "not found" page opened
- [ ] Phone, tablet and computer, light and dark
- [ ] Very long headline, article without picture, empty zone
- [ ] Sponsored article, correction and live blog show their labels
- [ ] Ads appear and nothing jumps
- [ ] Usable with the keyboard only
- [ ] `WP_DEBUG` on: no notice
- [ ] Google Lighthouse compared with Pressylo Daily
