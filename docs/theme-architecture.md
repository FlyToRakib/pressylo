# Pressylo Daily Theme: Architecture

> **Status:** version 15, 30 December 2026. New: places for "Get notifications" and the reader's bell.
> **What** the theme shows is in [pressylo.md](pressylo.md), Section 23. The functions it uses are in [plugin-architecture.md](plugin-architecture.md), Section 22.
> "Plan §" means pressylo.md, "Plugin §" means plugin-architecture.md. "§" alone means this document.

## Contents

1. Rules · 2. Folders · 3. How a page is made · 4. Templates · 5. Front page · 6. Section and list pages · 7. Article pages · 8. Parts · 9. Pages of the plugin · 10. Ad slots · 11. Design · 12. Appearance settings · 13. Images · 14. CSS and JavaScript · 15. Speed · 16. Accessibility and languages · 17. Without the plugin · 18. Security · 19. WordPress.org · 20. Tests · 21. Order of work · 22. Search and AI search · 23. Child themes

---

## 1. Rules

1. **The theme presents. It decides nothing.** No data, no queries of its own for news, no counting, no SEO data. It gives search engines clean HTML (§22).
2. **Complete HTML from the server.** Reading works without JavaScript.
3. **The same page for every reader,** so it can be cached.
4. **It works without the plugin** as a good news theme (§17).
5. **Its own design.** No copy of an existing newspaper.
6. **Ready at once, then easy to change.** A complete newspaper without any setting. Ready styles and eight clear choices instead of a hundred options (§12).
7. **A full newspaper, not a minimal theme.** Every kind of content has its own place and look (§3.2).

---

## 2. Folders

```
theme/                        → zip folder: pressylo-daily/
├── style.css                 Header only
├── theme.json                Colors, fonts, spacing, editor
├── functions.php             Loads inc/
├── readme.txt  screenshot.png
├── front-page.php  home.php  single.php  page.php  archive.php
├── category.php  tag.php  author.php  date.php  search.php
├── 404.php  index.php  comments.php  header.php  footer.php  searchform.php
├── page-templates/           Full width, no sidebar
├── pressylo/                 Look of the plugin's pages (§9)
├── template-parts/
│   ├── card/                 card (lead, standard, compact, headline, list), card-opinion
│   ├── front/                layout-{key} for each layout, look-{key} for each block look (§5.3), and one file for each special zone
│   ├── article/              article, header, byline, lead-media, corrections, end, more
│   └── site/                 masthead, large-menu, footer, page-head, author-head, list, search-choices, reader-services
├── patterns/                 About, team, contact, advertise, editorial rules, terms, accessibility statement
├── inc/                      setup, support, assets, contract, fallback, appearance, menus, template-tags, plugin-notice
├── assets/
│   ├── css/  js/             Plain files, readable as they are
│   └── fonts/
└── languages/
```

All functions begin with `pressylo_daily_`. The text domain is `pressylo-daily`.

---

## 3. How a page is made

```
template → inc/contract.php → plugin function, or fallback → template part → escaped HTML
```

- **Templates never call the plugin directly.** `inc/contract.php` has one small function for each need, for example `pressylo_daily_get_front_page()`. It uses the plugin if it is there, and otherwise `inc/fallback.php`. So no template contains "is the plugin active?".
- Template parts get their data through the `$args` of `get_template_part()`. They ask nothing themselves.
- Everything is escaped where it is printed.

### 3.1 From the plugin to the reader

```
1. Plugin   prepares the lists when something is published, before anyone asks
2. Theme    asks through PHP functions, for example pressylo_get_front_page()
3. Theme    prints complete HTML
4. Cache    keeps this page: plugin or host, and Cloudflare
5. Reader   gets a finished file, like a static page
6. Browser  loads the small rest afterwards: ads, live entries, account name
```

- **No REST call for the content.** The text is in the HTML, so it is fast and every search engine and AI robot can read it.
- **The theme keeps no cache and clears none.** The plugin does both (Plugin §24.4). This is also a rule of WordPress.org.
- **Nothing personal and no security code in the HTML.** So one page fits every reader and can be kept for a day.
- The theme shows what the plugin says about AI: the label, and "Reviewed by" if wanted. It decides nothing.

### 3.2 Everything a newspaper shows

The plugin holds the data, the theme gives it a face. Each line has both sides, so nothing is without a place.

| What the reader sees | Data from the plugin | Look in the theme |
|---|---|---|
| Front page | `pressylo_get_front_page()` | §5, four layouts |
| Sections and subsections | `pressylo_get_section_page()` | §6, two layouts |
| Article of every format | `pressylo_get_article()` | §7 |
| Contents list of an article | `pressylo_get_article_outline()` | §7.1 |
| Authors | `pressylo_get_byline()`, `pressylo_get_author()` | Byline, author page |
| Breaking news | `pressylo_get_breaking_items()`, `pressylo_get_breaking_look()` | Breaking bar: slides, scrolls or stands still |
| Live blogs | `pressylo_get_live_updates()` | Article, zone `live_now` |
| Topics of the day | `pressylo_get_trending_topics()` | Line below the menu, zone `topics_line` |
| Special coverage | `pressylo_get_coverage()` | Own page and zone |
| Most read, latest, related | Three functions of Plugin §22.2 | Lists |
| E-paper, classifieds, polls, tips, newsletters, reader account | Pages and hooks of the plugin | §9 |
| Advertising | Hook `pressylo_ad_slot` | §10 |
| Imprint, contact, social profiles | `pressylo_get_publication()` | Footer |

A module that is switched off leaves no gap: its zone, menu entry and page disappear.

---

## 4. Templates

| File | Shows |
|---|---|
| `front-page.php` | Zones of the chosen layout. If WordPress is set to a fixed page as front page, that page is shown, as the theme rules require |
| `home.php` | Newest articles |
| `category.php` | Section page |
| `tag.php` | Topic page |
| `author.php` | Author page |
| `date.php` | Archive by day and month |
| `single.php` | Article. The format chooses the header |
| `page.php` | Pages |
| `search.php` | Search |
| `404.php` | Search field and most read |
| `index.php` | Fallback for everything else |

---

## 5. Front page

### 5.1 Layouts

| Layout (key) | Character | For |
|---|---|---|
| **Modern** (`modern`), **the default** | Large lead with picture, stories in clear blocks that change their form, much variety, short introductions visible | Every daily and online newspaper |
| **Broadsheet** (`broadsheet`) | Dense, three columns, many headlines, thin lines | Daily newspapers |
| **Magazine** (`magazine`) | Large pictures, much space | Magazines, weekly papers |
| **Local** (`local`) | Simple, two columns, clear sections | Local news, small teams |

### 5.2 Zones

| Key | Articles | Fill modes | Modern | Broadsheet | Magazine | Local |
|---|---|---|---|---|---|---|
| `topics_line` | – (5 to 10 topics) | by itself | ✓ | ✓ | – | ✓ |
| `live_now` (with the three newest entries, or one each when there are several stories) | 0 to 3 | live, manual | ✓ | ✓ | ✓ | ✓ |
| `in_depth` | 0 to 4 | newest, mixed | ✓ | ✓ | ✓ | – |
| `audio` | 0 to 5 | newest, mixed | ✓ | – | ✓ | – |
| `reader_service` | – (newsletter, e-paper, poll) | by itself | ✓ | ✓ | ✓ | ✓ |
| `lead_story` | 1 | manual, newest | ✓ | ✓ | ✓ | ✓ |
| `top_stories` | 3 to 8 | manual, mixed, newest | ✓ | ✓ | ✓ | ✓ |
| `latest` | 5 to 12 | newest | ✓ | ✓ | – | ✓ |
| `special_coverage` | 0 to 6 | coverage | ✓ | ✓ | ✓ | ✓ |
| `section_row_1` to `section_row_10` | 3 to 6 | newest, mixed | ✓ | ✓ | ✓ | ✓ |
| `opinion` | 0 to 6 | newest, mixed | ✓ | ✓ | ✓ | – |
| `video` | 0 to 5 | newest, mixed | ✓ | ✓ | ✓ | – |
| `gallery` | 0 to 5 | newest, mixed | ✓ | – | ✓ | – |
| `most_read` | 5 to 10 | most_read | ✓ | ✓ | ✓ | ✓ |

- **Built simpler:** every layout has all of these zones, and an editor hides what is not wanted. The marks above show where a zone fits best.
- Keys are the same in all layouts, so changing the layout keeps the placements.
- **Too few articles,** for example on a new site: a zone shows what there is, and a zone without any disappears. A site without articles shows one friendly sentence, never an empty frame.
- The headings of `latest`, `video`, `gallery` and `opinion` lead to `/latest/`, `/latest/video/`, `/latest/gallery/` and `/latest/opinion/`.
- Fewer than three picture stories do not fill a row. They then stand at the end of `video`, when there are videos.
- An empty zone with minimum 0 disappears completely. Section rows without a chosen section use the largest sections.

### 5.3 Eight ways to show a block

A page of equal rows is tiring. So every section row, and every zone with cards, can be shown in different ways. The layout has a good mix ready, and the editor changes a block with one click.

| Key | Look |
|---|---|
| `lead_and_list` | One large story, beside it a list of headlines |
| `lead_and_grid` | One large story, beside it four small ones |
| `card_row` | Three or four equal cards |
| `headline_list` | Only headlines and times, very dense |
| `three_columns` | Three sections side by side |
| `wide_feature` | Picture over the full width for one special story |
| `swipe_row` | A row to swipe, with visible arrows. It never moves by itself |
| `portraits` | Faces of the authors, for opinion |

**The editor can, in the Newsroom:** move blocks, hide them, rename them, choose the section, the look and the number of stories. The lead story always stays first. On phones every look becomes one simple column, only `swipe_row` remains a row.

**Limits against overload:** at most 70 stories on a front page, two `swipe_row`, one `wide_feature` next to another block with cards. The Newsroom says so in a friendly sentence.

### 5.4 Modern, as a sketch

```
Computer                                       Phone
┌──────────────────────────────────────────┐   ┌──────────────┐
│ NAME      date    search · account · ≡   │   │ NAME     ⌕ ≡ │
│ Politics Business Sports World Opinion … │   │ sections →   │
│ Topics: budget · election · cricket …    │   │ topics →     │
├──────────────────────────────────────────┤   ├──────────────┤
│ breaking news                            │   │ breaking     │
├────────────────────────────┬─────────────┤   │ large picture│
│                            │ top story   │   │ LEAD STORY   │
│   LARGE PICTURE            │ top story   │   │ introduction │
│   LEAD STORY               │ top story   │   │ top stories  │
│   introduction             │ latest 10:42│   │ ● live       │
├────────────────────────────┴─────────────┤   │ [ ad ]       │
│ ● LIVE  key moment · key moment          │   │ latest       │
├──────────────────────────────────────────┤   │ blocks of    │
│               [ ad 970×250 ]             │   │ the sections │
├──────────────────────────────────────────┤   │ video →      │
│ Politics   lead_and_grid                 │   │ opinion      │
│ Business | Sports | World  three_columns │   │ most read    │
│ Video      swipe_row, dark area      ← → │   │ newsletter   │
│ Opinion    portraits                     │   │ footer       │
│ In depth   wide_feature                  │   └──────────────┘
│ Most read 1 2 3 4 5 │ newsletter, e-paper│
└──────────────────────────────────────────┘
```

**Why this order:** in a study with 2,671 people, pages made of blocks with pictures were read more than a classic front page. But people remembered more when a short introduction was already visible on the front page (Engaging News Project, 2015, a laboratory test). So `modern` has both. How long our readers really stay is measured in the trial newsroom.

### 5.5 Broadsheet, as a sketch

```
Computer                                       Phone
┌──────────────────────────────────────────┐   ┌──────────────┐
│ date                  search · account   │   │ ≡   NAME   ⌕ │
│              NAME OF THE PAPER           │   │ sections →   │
│ Politics Business Sports World Opinion … │   ├──────────────┤
├──────────────────────────────────────────┤   │ breaking     │
│ breaking news                            │   │ LEAD STORY   │
├───────────┬──────────────────┬───────────┤   │ picture      │
│ top story │   LEAD STORY     │ latest    │   │ top stories  │
│ top story │   large picture  │ 10:42 …   │   │ [ ad ]       │
│ top story │   standfirst     │ 10:30 …   │   │ latest       │
│           │                  │ [ ad ]    │   │ section rows │
├───────────┴──────────────────┴───────────┤   │ opinion      │
│               [ ad 970×250 ]             │   │ most read    │
├──────────────────────────────────────────┤   │ footer       │
│ Politics →   card  card  card  card      │   └──────────────┘
│ Opinion  →   portrait + headline ×4      │
│ Most read    1  2  3  4  5               │
└──────────────────────────────────────────┘
```

### 5.6 Ready after installation

**Both installed, nothing set:** the site is at once a complete newspaper in the layout `modern`. Header, menu of the largest sections, front page, section, article, author, search and footer work with the articles that exist.

| Situation | What the visitor sees |
|---|---|
| New site, setup wizard used (Plan §22.1) | Sections, menus, pages and filled front page, with own name, logo and color |
| New site, sample newspaper chosen | About 40 marked sample articles in all formats, so every block can be seen. One click removes them |
| Site with articles | The same articles in the new look. Addresses, menus and pages stay |
| Theme without the plugin | §17. New sites get WordPress's own starter content in the Customizer |

The sample newspaper comes from the plugin, because themes may not import content. Its texts are invented without real persons, its pictures are our own or free.

---

## 6. Section and list pages

- **Section:** name, subsections, lead story, cards, then a list. The editor can fill the top like the front page (layouts `section_standard` and `section_large`).
- **Topic:** short description, follow button, list.
- **Follow button** on section, topic and author pages and under each article: "Follow", and beside it a bell for push on this device. "Get notifications" for breaking news stands in the footer and in the top line of the large menu, beside "Close"; on a phone only its bell is seen there. When it is on, it says "Notifications on" with a full bell, and its window has "Stop notifications". All are printed by the plugin (Plan §21.2) and are missing if the module is off. No window opens by itself.
- **Author:** photo, position, biography, links, list.
- **Date:** calendar to go to other days, under `/date/…`.
- **Search:** field, number of results, section and date filter as a normal form.
- **More articles:** numbered pages with their own address. JavaScript turns "Next" into "Load more" and changes the address. Search engines and readers without JavaScript see normal pages.

---

## 7. Article pages

| Format | Header | Special |
|---|---|---|
| Standard, breaking, analysis, explainer, interview, fact-check, press release | Headline, standfirst, byline, picture as wide as the text | – |
| With wide picture | Picture over the full width, headline below | For long stories |
| Video, audio | Player on top | Transcript |
| Photo gallery | Large pictures with caption and credit | Keyboard, swipe, each picture has an address after `#`, so search engines see one page |
| Opinion, editorial | Portrait of the author, label "Opinion" | Other headline style |
| Review | Rating box | – |
| Live blog | Status "Live", key moments, entries | New entries with a button, so the text never jumps |
| Sponsored | Label and sponsor above everything, different background | No byline of the newsroom unless true |

**Order on every article**
1. Breadcrumbs and section
2. Label, kicker, headline, standfirst, notice about paid links if there are any
3. Byline, time of publication and update, reading time
4. Share, smaller text, larger text, save, print: five equal buttons with an icon, each with its name for the mouse and for screen readers. Print is not shown on phones
5. Picture with caption and credit
6. **Correction, if there is one, above the text**
7. Text, with ad slots between paragraphs
8. Topics, about the author
9. Related stories, newsletter, comments
10. Most read

**Places on a computer.** One grid for all formats, so nothing jumps between two articles:

| Place | What stands there |
|---|---|
| Over the text and the contents list | Headline, standfirst, byline, tools. For videos and photo galleries also the player or the pictures, because there the picture is the story |
| In the middle, 728 px | Picture, ad `article_top`, text. 728 px is the usual wide ad, so it fits |
| On the left | Contents list, beside the picture. Without a list the place stays free |
| On the right, 300 px, from the height of the headline | Ad `article_side`, most read, widgets. The last part stays in view |

The picture is small on purpose: headline, picture and the first ad are seen without scrolling, and the text begins sooner. The file of the picture stays 1280 px wide for sharp screens, and search engines get 1200 px.

**Share** opens a list at its own left edge, mirrored from right to left: the signs of the services in the color of the text, with their names, and "Copy link", which shows a green check mark when it has worked. On phones and tablets it opens the window of the device. "Copy link", WhatsApp and Telegram use the short address (`/national/212`), because people see it there. It leads to the full one, which stays the only address for search engines.

A **retracted** article shows only the explanation. The **print view** has text, pictures, byline, address and date, no ads or menus.

### 7.1 Long articles and long pages

| Part | When | Behaviour |
|---|---|---|
| **Contents list** | From three main headings (H2), however long the text is. Not when the text is hidden: password, taken back | Links to the parts. Beside the text on computers, folded above it on phones |
| **Key points** | When the editor or AI wrote them | Box above the text |
| **Reading progress** | Long articles | Thin line |
| **More of this series** | Article belongs to a special coverage | Previous, next, all parts |
| **Next story** | End of the article | One large card from the same section. The next article never opens by itself, because that makes the footer unreachable and the address wrong |
| **Archive** | Millions of articles | Numbered pages, calendar and search. Never one endless list |

---

## 8. Parts

| Part | Detail |
|---|---|
| **Cards** | Six kinds (§2). A photo gallery says how many pictures it has. One heading, one link that covers the card, no button inside a link. Time as "12 minutes ago" for today, made in the browser, with the full date in the HTML |
| **Date line** | Today's date, with the Bangla or Hijri date if chosen. The HTML contains today and tomorrow, and a tiny script shows the right one. So a cached page never shows yesterday's date after midnight |
| **Masthead** | Logo or name in the headline font. Small and fixed after scrolling, can be switched off |
| **Menus** | Places: main, footer 1 to 3, social, legal |
| **Large menu** | Button "All" (its full name for screen readers is "All sections"): every section with its subsections in columns, services, search. Only links, no articles, so the page stays light. Keyboard and Escape |
| **Topics line** | Five to ten topics of the day, to swipe on phones. Disappears when there are none |
| **Phone menu** | Full screen, opens from a real button, sections and subsections, works without JavaScript through a link to the footer menu |
| **Breaking bar** | Text and link, can be closed for this item. No moving text |
| **Widget areas** | Article side, section side, footer (`page-end`: an area called `footer` gets the widgets that WordPress puts into a new website, such as Archives) |
| **Comments** | Closed at first behind "Show comments", with number. Standard WordPress form |
| **Footer** | Name, imprint (publisher, editor, address, registration number, from the plugin), social profiles, menus, copyright of the publication. A credit to the theme is off by default |
| **Reader menu, share, save, forms** | Printed by the plugin's hooks, styled here |

---

## 9. Pages of the plugin

Files in the folder `pressylo/`, used as described in Plugin §22.5. They only arrange data that the plugin gives.

| File | Page |
|---|---|
| `account.php` | Reader area: sign in, register, saved, following with "New for you", messages (bell), profile |
| `latest.php` | Newest articles, all or one format |
| `newsletters.php` | Sign-up, confirmation, leaving, an issue in the browser |
| `coverage.php` | Special coverage |
| `corrections.php` | All corrections |
| `epaper.php` | Archive and one edition |
| `classifieds.php` | List, one notice and the form for readers |
| `tips.php` | Form for news tips. No ads, no counting, no foreign content |

---

## 10. Ad slots

| Key | Place | Phone | Computer |
|---|---|---|---|
| `header_top` | Above the masthead | 320×100, 320×50 | 970×90, 728×90 |
| `below_header` | Below the menu | 320×100 | 970×250, 970×90 |
| `sponsor_line` | Beside the name of a section, coverage page or live blog | 160×60 | 160×60 |
| `front_1`, `front_2`, `front_3` | Between front page zones | 300×250 | 970×250, 728×90 |
| `front_side` | Beside the lead | – | 300×250, 300×600 |
| `section_top` | Below the section name | 320×100 | 970×90, 728×90 |
| `list_inline` | After every 6th article in lists | 300×250 | 728×90 |
| `article_top` | Below the picture | 320×100 | 728×90 |
| `article_inline` | Between paragraphs | 300×250 | 300×250, 336×280 |
| `article_end` | After the text | 300×250 | 728×90 |
| `article_side` | Beside the headline, at the top. From 1120 px | – | 300×600, 160×600, 300×250 |
| `phone_sticky` | Bottom edge, can be closed. **Only own ads, never Google** | 320×50 | – |

These are the sizes at first. The ad team can add own sizes up to the largest width and height of each place. Tablets use the computer size that fits, otherwise the phone size.

- The theme only fires the hook with the key. The plugin puts `article_inline` between paragraphs by itself, and it alone decides whether a page may have ads (Plugin §14.1).
- The height of the largest size chosen for the slot is reserved, so nothing jumps. A smaller ad gives back the rest while its slot is still below the view. An empty slot that is known on the server takes no space.
- `header_top` and `below_header` are never used together by default.
- Own slots of the ad team work in the widget areas and in the text, through the block "Ad slot".

**Ready on every page type.** Nobody has to place anything. Create an ad or connect AdSense, and it appears:

| Page | Ready places |
|---|---|
| Every page that may have ads | `header_top` or `below_header`, `phone_sticky` |
| Front page | `front_side`, `front_1` after the 1st block, `front_2` after the 4th, `front_3` after the 9th. Counted by position, so moving blocks never breaks it. Fewer blocks, fewer ads |
| Section | `sponsor_line`, `section_top`, `list_inline` |
| Topic, author, latest, date, search | `section_top`, `list_inline` |
| Article of every format | `article_top`, `article_inline`, `article_end`, `article_side` |
| Live blog, special coverage | `sponsor_line`, `list_inline`, `article_end` |
| E-paper, classifieds | `section_top`, `list_inline`, own ads only |
| Account, tips, contact, legal pages, corrections, error page | None, on purpose |

A place without an ad is invisible. The rules of Plugin §14.1 decide which kind of ad is allowed.

**Distances and look,** because accidental clicks break Google's rules
- At least 24 px between an ad and text, 50 px to menus, "Next", "Load more", players, gallery arrows and download links.
- An ad is never styled like an article card. Native ads have the label, a line around them and a different background.
- No arrows, no movement, no headline above an ad except the label.
- `article_side` may stay in view while scrolling, on computers only: one ad, 300 px wide at most, never over the footer or another ad.
- The bottom slot has a close button, covers no text or cookie message, and leaves space at the end of the page. It is not shown together with an open menu.
- Ads never come between headline and standfirst or inside a correction.

---


## 11. Design

### 11.1 Character

Calm, serious, clear. White paper, dark ink, one strong red used sparingly: labels, breaking news, links on hover. Links inside the text are always underlined, so color is never the only sign. Headlines in cards and menus need no line, because their place shows that they are links. Thin lines instead of boxes and shadows. The text is the most important thing on every page.

`#B80000` is also a familiar color of large news brands. So the theme does not use a full red masthead with white letter blocks, to keep its own face.

### 11.2 Colors

| Name in `theme.json` | Light | Dark |
|---|---|---|
| `accent` | `#B80000` | `#FF8A80` for text, `#B80000` for areas |
| `background` | `#FFFFFF` | `#15171C` |
| `surface` | `#F7F8FA` | `#1E2128` |
| `text` | `#0F172A` | `#F1F5F9` |
| `muted` | `#475569` | `#A9B4C4` |
| `line`, only decoration | `#E2E8F0` | `#343A46` |
| `control-border` for fields | `#7C8798` | `#7D8899` |

The same values as in the Newsroom (Plan §8.5), all calculated: text at least 4.5:1, borders of fields at least 3:1.

### 11.3 Fonts

| Use | Font | Scripts |
|---|---|---|
| Headlines | Source Serif 4 | Latin, Cyrillic, Greek |
| Text and interface | Inter, or Source Serif 4 for the text | Same |
| Bangla | Noto Serif Bengali, Noto Sans Bengali | Loaded only for Bangla |
| Arabic | Noto Naskh Arabic | Loaded only for Arabic script |
| Others | Font of the device | – |

All have the Open Font License and lie in the theme. **Two font files at most** on a normal page. A matching device font is prepared in `base.css` (Arial or Times with the measures of our fonts, `size-adjust`), so lines do not jump when the real one arrives.

### 11.4 Measures

- Text 18 px on phones, 20 px on computers, 65 to 75 letters in a line.
- Headline sizes grow smoothly with the screen.
- Page 1280 px at most, text 728 px, steps of 4 px.
- Line height 1.6 for text, 1.75 for Bangla and Arabic, 1.2 for headlines, 1.4 for Bangla headlines, so no sign above or below a letter is cut.

### 11.5 Fully responsive

| Width | Page | Cards in a row | Side column | Menu |
|---|---|---|---|---|
| **320 to 599 px** | One column, 16 px at the sides | 1, small ones with the picture beside the text | Below the text | Phone menu, sections as a line to swipe |
| **600 to 899 px** | One or two columns | 2 | Below the text | Phone menu, sections as a line |
| **900 to 1199 px** | Two columns | 3 | On the front page and in lists. In articles from 1120 px, where text and side column both have room | Full menu |
| **1200 px and more** | Full layout, 1280 px at most | 4 | Everywhere. Articles also have the contents list on the left | Full menu |

Cards adapt to their own space with container queries, so they fit in every zone and widget area.

**Inside articles,** whatever the editor puts there:

| Content | Behaviour |
|---|---|
| Pictures, wide pictures | Never wider than the screen. Upright pictures 80% of the screen height at most |
| Videos and embeds | Keep their shape at every width |
| Tables | Scroll inside their own area, reachable by keyboard, with a sign that there is more |
| Columns | One below the other on phones |
| Long words and web addresses | Break instead of widening the page |

**Fixed bars**
- Header, breaking bar, cookie message and phone ad together never cover more than a quarter of the screen. When the cookie message is open, the phone ad waits.
- With a screen height below 480 px, such as a phone held sideways, nothing stays fixed.
- Safe areas of phones are respected. Focus and jump targets never land behind the header.

**Buttons.** Red is only for the main action of a place, such as "Subscribe" or "Search"; with the mouse over it gets darker, the text stays white. Helpers such as "Share", "Save", text size and "Load more" have a line around them; with the mouse over they get the color `surface` and a darker line, never red. One that is switched on, such as "Saved", stays pale red.

**No pop-ups.** No newsletter, app or sign-in window covers the text. Google warns against it, and readers leave. Sign-up boxes stand in the page.

**Way of the reader**
- "Load more" keeps the place: after opening an article, Back returns to the same story in the list. Keyboard focus goes to the first new story.
- Submenus open by a button, not by hovering. Swiping in galleries always has visible arrows too.
- Everything works in the browsers of Plan §8.6.
- Reader area and forms show all states: loading, empty with a suggestion, error with "Try again", success.

### 11.6 Logo, icon and dark mode

- Header, phone header and footer take the logo from `pressylo_get_brand()`. **Both versions are in the HTML,** and CSS shows the right one, so one cached page fits both modes. Both have `loading="lazy"`, so browsers do not fetch the hidden one.
- No dark logo: the normal one on a small light area with round corners. No logo at all: the name in the headline font.
- A logo may be wide or square. Height 28 to 56 px, width at most 60% of the phone, never stretched.
- Without the plugin, WordPress's logo and icon are used with the same rule for dark.
- The color of the browser bar follows the mode. The switch in the header has a name for screen readers and two states: light and dark. Until the reader presses it, the page follows the device. It shows a moon on a light page and a sun on a dark one.
- Ads, embeds and graphics with a transparent background stand on a light area in dark mode.
- Print is always light.

---

## 12. Appearance settings

Eight, all visible in the Newsroom under "Appearance" and in the WordPress Customizer. Both change the same values.

| Key | Choices | Default |
|---|---|---|
| `style_preset` | Classic red, Ocean blue, Forest green, Ink. Sets the others with one click. Chosen in the Newsroom, not in the Customizer | Classic red |
| `accent_color` | Any color with enough contrast | `#B80000` |
| `headline_font` | Serif, sans | Serif |
| `article_title_size` | Small 26 to 36 px, normal 28 to 40 px, large 32 to 48 px, from phone to computer. Only the title on the page of an article | Normal |
| `body_font` | Sans, serif | Sans |
| `masthead_style` | Left, centered, compact | Left |
| `color_mode` | By device with switch, always light, always dark | By device with switch |
| `is_header_sticky` | On, off | On |

**Ready styles,** contrast calculated on all backgrounds, at least 6.5:1:

| Style | Light | Dark | Headlines |
|---|---|---|---|
| **Classic red** | `#B80000` | `#FF8A80` | Serif |
| **Ocean blue** | `#0B4F9E` | `#8AB8F5` | Sans |
| **Forest green** | `#14603A` | `#7CCBA0` | Serif |
| **Ink** | `#1F2937` | `#CBD5E1` | Sans |

- **Every combination looks right.** Choices are limited to what was tested together. A color with too little contrast is refused with a fitting suggestion.
- Changes are seen live before saving, on phone and computer.
- **For more:** block patterns, widget areas, own CSS in the Customizer, and for developers a child theme (§23).
- The layout of the front page is chosen in the Newsroom under "Front page". Without the plugin it is in the Customizer.
- Logo, name, icon and brand color are set once under "Brand" (Plan §22.3). `accent_color` here is the same value, not a second one.
- Everything is stored as theme settings of WordPress, in one option, each with its own check.

---

## 13. Images

| Name | Size | Use |
|---|---|---|
| `pressylo-daily-lead` | 1280×720 | Lead, article |
| `pressylo-daily-card` | 640×360 | Cards |
| `pressylo-daily-small` | 320×180 | Lists |
| `pressylo-daily-square` | 160×160 | Portraits, small lists |

- WordPress's `srcset` with exact `sizes` for each card, so phones load small files.
- Width and height always set. The first large picture is loaded at once with high priority, all others late.
- Focal point from the plugin through `object-position`.
- No picture: a clean card without a grey box.
- Credit is always shown when there is one.

---

## 14. CSS and JavaScript

**CSS**
- Plain CSS with variables, layers and nesting. No Tailwind, no framework.
- Files: `tokens` and `base` on every page, then only what the page needs: `front` or `article`. `editor` shows a text in the editor of WordPress as readers see it.
- Class names: `pressylo-daily-card`, `pressylo-daily-card__title`.
- Logical directions (`margin-inline`), so right-to-left needs no second file.

**JavaScript,** three small files, each only where used: `site` on every page, `article`, and `load-more` in lists.

| Part | Work |
|---|---|
| `menu` | Phone menu, keyboard, focus |
| `color-mode` | Light, dark or device, remembered in the browser |
| `relative-time` | "12 minutes ago" |
| `load-more` | Next page |
| `reading-progress` | Thin line in long articles |
| `text-size` | Three sizes, remembered in the browser |
| `date-line` | The right date after midnight |

Ads, counting, live blog, saved articles and forms are scripts of the plugin.

**No flash of the wrong color:** one tiny script in the head sets the mode first, printed with WordPress's function for inline scripts.

Everything is loaded with `wp_enqueue_*`, with `defer`. The files are plain CSS and JavaScript, not built, so they are their own source.

---

## 15. Speed

Limits from Plan §24.2, checked before each release on front page, section, article and live blog.

| Part | Limit, compressed |
|---|---|
| CSS of a page | 30 KB |
| JavaScript of the theme | 15 KB |
| Fonts, first visit | 100 KB for Latin. Bangla is larger, its limit is set in Phase 0 |
| Largest content visible, phone, 4G | 2.0 s |
| Layout shift | 0.05 |
| HTML of the front page | 40 KB |

**How:** all articles of a page loaded together, zones prepared by the plugin, no query in a template part, content far below drawn later (`content-visibility`), fonts split by script, next pages prepared when the finger touches a link, as WordPress offers it.

**Google Lighthouse** measures every template before each release. The scores are in Plan §24.2: performance 90 on phones and 95 on computers, accessibility 100, SEO 100.

The theme has no page cache, because the rules forbid it. The plugin controls the cache and Cloudflare (Plugin §24.4), and works natively with LiteSpeed Cache and four other cache plugins (Plugin §24.5). The theme is tested with their options for joining and delaying files switched on, so the look and the menu do not break.

**Many readers at once** (target 10,000, Plan §24.3): pages are the same for every reader, so the page cache can answer. Lists come ready from the plugin, which builds each only once (Plugin §24.1). Without the plugin, the fallback lists are kept in WordPress's cache for 5 minutes and checked for published articles before they are shown.

---

## 16. Accessibility and languages

- WCAG 2.2 AA. The goal is the WordPress label `accessibility-ready`. Its list is rule TA4 of the theme rules file. The detailed pages behind it are read and tested before that label is used. It also needs an accessibility statement, for which a pattern is included.
- Link to the content first, landmarks, one main heading, correct order of headings also in cards.
- Everything with the keyboard, visible focus, no trap in the menu and gallery.
- New live entries are announced politely, not one by one.
- Movement stops when the person prefers less.
- Zoom to 400% without sideways scrolling. Touch areas at least 24 px, main ones 44 px.
- English and Bangla complete. Right-to-left tested with Arabic. Digits and dates follow the site's language.

---

## 17. Without the plugin

| Part | Fallback |
|---|---|
| Front page | Newest articles: sticky first, then newest, sections by size |
| Byline | WordPress author |
| Standfirst | Excerpt, only if written by hand |
| Format | WordPress post formats for video, gallery and audio |
| Related | Same section |
| Most read | **"Latest"**, not invented numbers. The same when the plugin is there but counting is off |
| Date line, footer | Date of the site, name, menus |
| Breaking, corrections, live, coverage, e-paper, ads, save, share, reader area | Not shown |

One notice for administrators recommends the plugin. It can be closed for ever. The theme never installs or downloads anything.

**Changing the theme** loses nothing, because the theme owns no content.

---

## 18. Security

- Every value is escaped for its place: `esc_html`, `esc_url`, `esc_attr`, `wp_kses_post` for `_html` fields.
- No request handling of its own except search and settings. Settings need `edit_theme_options` and are checked. The Newsroom uses the plugin's permission and then the same checks.
- No outside files. No `eval`, no foreign frames.
- Search words are printed escaped and are not indexed.
- Every PHP file stops when it is called directly.

---

## 19. WordPress.org

All rules with their numbers: [wordpress-theme-review-rules.md](wordpress-compliance/wordpress-theme-review-rules.md).

| Rule | How it is met |
|---|---|
| No tracking (TP1) | None in the theme. Counting belongs to the plugin |
| Hooks that are not presentation stay (TF2) | The theme removes none |
| Allowed files only (TD5) | Checked when the zip is made |
| No plugin functions | Blocks, share, forms, SEO, counting and ads are in the plugin |
| Hooks of a classic theme | `wp_head`, `wp_body_open`, `wp_footer`, `body_class`, `post_class`, `wp_link_pages`, `title-tag`, `automatic-feed-links` |
| Skip link, keyboard | §16 |
| Licence list | readme, section "Resources": each font, icon and picture with source |
| Only one option | Theme settings of WordPress |
| Notice can be closed | §17 |
| No redirect after activation, no demo import | None exists |
| Screenshot | 1200×900, a real view of the theme, own or free pictures, no recognizable child |
| Readable source | CSS and JavaScript are not built |
| Credit | At most one, off by default |
| Header of `style.css` | Theme Name: Pressylo Daily · Author: Degird · Requires at least: 7.0 · Requires PHP: 8.3 · License: GPL-2.0-or-later · Text Domain: pressylo-daily |

**Two points to watch**
- The folder `pressylo/` contains templates only. If the reviewers see it as plugin territory, the files move to the plugin, and the theme keeps only their CSS.
- The theme is submitted after the plugin is in the directory, because it may only recommend plugins that are there.

---

## 20. Tests

- **Three states:** theme alone, plugin with other theme, both together.
- WordPress's theme test data: very long titles, no picture, no title, many levels of comments and menus.
- Every template at 320, 375, 768, 1024, 1440 and 1920 px, upright and sideways, at 400% zoom and with larger text spacing, light and dark, English, Bangla and Arabic, compared with approved pictures.
- axe on each template, keyboard by hand, one screen reader.
- Speed limits and load test together with the plugin, before each release.
- Without JavaScript: read, search, next page, menu.
- PHP 8.3 to newest with debug on, Theme Check, WordPress standards.
- With ads: no jump, no overlap, empty slots, own sizes, distances of §10, at most 30% ads on phones and 50% on computers.
- An article with every core block, wide tables, long words, upright pictures and embeds at 320 px.
- Fixed bars together, Back after "Load more", Android phone and iPhone by hand before a release.
- All four layouts with each block look, each ready style and each choice of §12, in light and dark.
- Fresh installation of both without any setting: complete newspaper, no empty frame, no error.
- New site with 0, 1, 2 and 10 articles, page kept in a cache over midnight.
- Search: the rules of §22 on each template, with and without the plugin.
- All of this runs on GitHub (Plugin §29.1), with screenshots for the owner when a part is finished. The full list runs before each release.
- Print of an article.
- **Child theme:** the example with an own article page and an own layout. Switching there and back: settings, menus, placements and ads stay. Then without any child theme: everything complete.

---

## 21. Order of work

| Phase (Plan §26) | Theme work |
|---|---|
| 0 | Clickable design: front page `modern`, section page, article and large menu, phone and computer, light and dark, English and Bangla, with 40 sample articles. **The owner approves the look** |
| 6 | Base: setup, `theme.json`, header, footer, cards, large menu, front page `modern` with all eight block looks, section, article, author, search, ready styles, sample newspaper, fallback, contract |
| 7 | Child theme support with example, `broadsheet`, `magazine`, `local`, moving and hiding blocks, long articles, all article formats, live blog, coverage, corrections, breaking bar |
| 8 | Ad slots |
| 9 | Breadcrumbs, dates, final speed work |
| 10 | Reader area, comments, newsletter, tips |
| 13 | E-paper, classifieds, patterns |
| 14 | Full check, readme, screenshot, submission |

**Finished when** a visitor cannot tell that it is WordPress, an editor can fill every zone from the Newsroom, the page meets its limits with ads switched on, and the theme alone passes all tests too.

---

## 22. Search and AI search

The plugin makes the data for machines (Plugin §16). The theme makes a page that machines and people understand in the same way.

| Part | Rule |
|---|---|
| **Main heading** | Exactly one `h1`: the headline of the article, the name of the section, on the front page the name of the paper |
| **Order** | `h2` for zones and parts, `h3` for cards. No level is left out |
| **Meaning** | `header`, `nav`, `main`, `article`, `aside`, `footer`, `figure` with `figcaption`, `time` with the exact date, `address` for contact |
| **Text** | Complete in the HTML, in the order of reading, before related stories and side parts. Nothing important only after a click |
| **Links** | Real links with the headline as text. Never only "Read more". Menus, sections, topics, authors and next pages work without JavaScript |
| **Pictures** | Real `img` with alt text, size and `srcset`, main picture at least 1200 px wide where the original allows it. No important picture only as CSS background |
| **Dates** | First publication and real update, both visible |
| **Author** | Name with link to the author page on every article |
| **Trust** | Links to imprint, contact, editorial rules and corrections in the footer |
| **Key points, sources, corrections** | Visible in the article, never only in the data |
| **Addresses** | Only from WordPress's functions: `get_permalink()`, `get_term_link()`, `get_author_posts_url()`, `get_day_link()`. Never put together in the theme, so each style of Plan §16.10 works |
| **Breadcrumbs** | Same path as the address: Country › Dhaka |
| **Language** | `lang` of the page, and of parts in another language |
| **Speed** | The limits of §15 |

**Nobody has to set anything in the theme for SEO.** It has no SEO settings. All rules above are built into the templates and cannot be switched off by accident.

**The theme prints no** description, canonical, social cards or structured data. WordPress.org counts these as plugin work. Without the plugin, WordPress's own title, canonical and sitemap remain, and another SEO plugin can be used.

**Empty pages** help nobody: a topic without articles or an author without articles shows a clear sentence and links to current stories, and the plugin keeps it out of the index.

---

## 23. Child themes

**Only for developers.** The theme is complete without one (Plan §23.6). Instructions are in the [developer guide](developer-guide.md). Here is what the theme does for it.

| Point | How it is solved |
|---|---|
| **Replacing a file** | All parts are loaded with `get_template_part()`, pages of the plugin with `locate_template()`. WordPress looks in the child theme first |
| **Own layout** | `front-page.php` loads `template-parts/front/layout-{key}.php`. The declaration for the plugin (Plugin §22.3) runs through the filter `pressylo_daily_support`, so a child theme adds a layout, a block look or an ad slot |
| **Colors, fonts, spacing** | A `theme.json` in the child theme only needs the values that differ. WordPress joins both |
| **Style file** | If a child theme is active, its `style.css` is loaded after ours by itself |
| **Settings when switching** | WordPress keeps theme settings for each theme separately, and only carries over the menus. So at the first switch our theme copies its settings (§12) once to the child theme. The look stays the same |
| **Layout is gone,** because the child theme was switched off | The front page uses `modern`. Placements in zones with the same key stay, the others wait (Plugin §13.1) |
| **Old copies** | Every template has a line `@version`. Health lists files in a child theme that are older than ours, so the developer can compare |

**Fixed points a child theme can rely on:** names of the files in `template-parts/`, their `$args`, the CSS variables, and these hooks: `pressylo_daily_before_header`, `pressylo_daily_after_header`, `pressylo_daily_before_article`, `pressylo_daily_after_article`, `pressylo_daily_before_footer`, `pressylo_daily_after_footer`. A change is announced two releases before. Everything in `inc/` is internal.

It costs normal users nothing: no additional query, file or setting.
