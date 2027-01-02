# Open points

Decisions and tests for the owner. Work goes on without them. Each point says what is done until it is decided. On 31 December 2026 the owner took the suggested decisions; they are marked "Decided". What the plan promises and is not built stands in the [gap list](gap-list.md).

| # | Phase | Point | Until then, or decided |
|---|---|---|---|
| 1 | 0 | **Photocards:** are the ten designs good as they are? | They are used as they are |
| 2 | 0 | **AI:** test keys of two AI services are needed for proof P3 | Tested with a real key of Anthropic on 1 January 2027. A key of a second service is still missing |
| 3 | 0 | **Traffic** was measured in a simulation. A real test needs three kinds of hosting | The numbers count as an estimate |
| 4 | 0 | **Repository settings** on GitHub, only the owner can set them: alerts for unsafe packages, search for secrets, private reports of security problems, and the rule that `done` must be green before a merge | Our own checks run for each part |
| 5 | 0 | **Search** looks at the newest 5,000 articles first, then at 20,000, then at all. With a million articles a page of results takes under 0.1 s, a word of medium frequency up to 0.85 s the first time. Of a frequent word people see the newest hits, not all. A separate search service would find all, but is one more thing to run | **Decided:** stays as it is: WordPress's database with cached results |
| 6 | 1 | A background job that was given up can only be started again with a command. No screen for it was planned | **Decided and built:** the button "Start again" (gap H1) |
| 7 | 2 | **Second step:** at first it is needed for people who publish, manage people, settings, money or keys. Should it be for all staff? | **Decided:** no. `important` stays |
| 8 | 3 | **Bangla words:** all 5,100 texts of plugin and theme are translated and built in. A journalist should read them once in the Newsroom. The words lie in `tools/translations/`, `node tools/translations/build-words.mjs` makes the files | They are used as they are |
| 9 | 5 | **Photo review** as an own stage: the plan names it, but no role has a permission for it. Credit and description of the picture are on the checklist | **Decided:** no own stage, the checklist is enough |
| 10 | 5 | **"Approve" on a push message:** a tap opens the article, where the button is. Approving on the locked screen would work without a sign-in check | **Decided:** no, it opens the article |
| 11 | 8 | **Google ads and WordPress.org:** before the plugin is sent in, ask plugins@wordpress.org whether Google's ad script is allowed. If not, Google becomes a small extra plugin | It is built in and off |
| 12 | 8 | **Advertisers:** do they sign in and send in their pictures? | **Decided:** advertisers sign in, as the plan says in 9.4. The note here was wrong (gap B3) |
| 13 | 8 | **Consent for ads** outside of Bangladesh: Europe, the UK and Switzerland need a consent plugin that Google has certified. Which one do we recommend? | Decided when the newspaper has readers in Europe. Our scripts wait for every plugin that uses the WP Consent API |
| 14 | 10 | **Photocards:** a photo whose licence is not known is allowed on a card, with a warning in the media library | **Decided:** it is refused (gap H2) |
| 15 | 10 | **X** takes money for each post, much more with a link. Shall posts at X go without a link? | **Decided:** posts at X go without a link (gap H3) |
| 16 | 10 | **LinkedIn** must approve the app of the newspaper, and the connection ends every 60 days. The limit of 3,000 letters is not confirmed | We tell people before it ends |
| 17 | 10 | **Social networks and email services** were tested with pretended answers. A real test needs the accounts and keys of the owner. To look at: "leave" headers at Brevo and Microsoft, the extra link that Postmark adds. Google and Microsoft are not meant for newsletters | Built after their documentation |
| 18 | 10 | **Automations** guess the weekend as Friday and Saturday | **Decided:** stays as it is: as in Bangladesh |
| 19 | 10 | **Readers** have a photo only through Gravatar. Registration needs the switch "Anyone can register" of WordPress | **Decided:** stays as it is: as WordPress does it |
| 20 | 10 | **Openings of a newsletter** count every opening, not people. More would need data about each person | **Decided:** stays as it is: only the number |
| 21 | 10 | **Push messages on real phones,** above all iPhones, need a test by a person | Tested with a pretended push service |
| 22 | 10 | **Link to "Send us a tip"** is not in the menu by itself | **Decided:** stays as it is: the owner puts it there |
| 23 | 10 | **Polls:** people behind one connection with the same browser may be refused as a second vote | **Decided:** stays as it is: honest text beside the result |
| 24 | 11 | **Apps that cannot change the form of their message** cannot send articles directly. Zapier, Make or n8n can translate between them | **Decided:** stays as it is: not built |
| 25 | 11 | **Lists of sensitive words** in English and Bangla need the eyes of an editor | A first list. More words with a filter |
| 26 | 12 | **AI services** were tested with a pretended service that answers in their form. Anthropic was tested with a real key on 1 January 2027. Keys for OpenAI and Google are still needed once (point 2); only they can write down sound | OpenAI and Google: built after their documentation |
| 27 | 12 | **AI apps** such as Claude and ChatGPT can only connect to a website with a public https address. A real test needs one. Claude Code on the same computer reaches a local address too | Tested with our own test program, both versions of the protocol. Claude Code signed in and connected on 1 January 2027 |
| 28 | 12 | **Web search with Google's AI** is not used, because its rules ask for a display of its own under each answer | **Decided:** stays as it is: Anthropic and OpenAI can search. With Google the person gives the sources |
| 29 | 12 | **How much AI may do by itself:** which tasks shall start as "automatic"? | **Decided:** nothing at first. Everything starts as "suggest" |
| 30 | 14 | **Terms and privacy pages** of Microsoft and Mailgun, and the page for Cloudflare's keys, refuse programs. A person must open these links once: `plugin/readme.txt`, "External services" | All other addresses were opened by a program and work |
| 31 | 14 | **Caches:** LiteSpeed Cache is now tested on the real server OpenLiteSpeed: pages come from the cache, a change is there at once, the Newsroom is never kept | **Done.** All five cache plugins are tested |
| 32 | 14 | **By hand before the first release:** Android phone, iPhone, tablet, one screen reader, and five people who set up a newspaper without help | Tested with the engines of Chrome, Firefox and Safari |
| 33 | 14 | **WPML** costs money and was not tested | Polylang is tested |
| 34 | 14 | **WordPress.org:** the owner sends in both products from the own account. After that: a protected environment `wordpress-org` on GitHub with name and password, and the variable `WORDPRESS_ORG_READY` = `yes` | The release stops at GitHub |
| 35 | 14 | **Name:** "Pressylo" begins with "Press". Our rules (`wp_extra_compliance.md`, 1.2) also forbid words blended from "WordPress", such as "PricesPress". Somebody at WordPress.org may see it so. Ask plugins@wordpress.org together with point 11 | The name stays |
| 36 | 14 | **Order at WordPress.org:** the plugin must be there before the theme is sent in, because the theme recommends it. The owner checks that the account `degird` in the readme is the own one | Nothing is sent in |
| 37 | 14 | **Personal data:** WordPress's tools for export and deletion do not find classified notices, news tips and the log of emails. Shall they? | **Decided:** yes (gap H4) |
| 38 | 14 | **Imported texts without an article** have no section. Everybody who may publish somewhere sees them | **Decided:** stays as it is |
| 39 | 14 | **Pages of the e-paper as pictures** keep the name of their file, so an address can be guessed before the day. A PDF cannot be guessed | **Decided:** yes, names nobody can guess (gap H5) |
| 40 | 14 | **Number of the first version:** 0.1.0 or 1.0.0? | **Decided and set:** 1.0.0 |
| 41 | 14 | **Pictures** for WordPress.org were made from the sample newspaper: `tools/release/wordpress-org/`. Are they good as they are? Icon and banner are decided: [brand guideline](brand/README.md) | They are used as they are |
| 42 | 14 | **Small wishes from the walk as owner:** Comments and Language always show "Save", other settings only after a change. Credit and description of a picture are only changed in Media, not in the article. Both work as they are | They stay as they are |
| 43 | 14 | **Changing the own email address** is only possible on the account page of Pressylo, where it is confirmed. The plain API of WordPress refuses it for people who may not manage accounts, because it asks for no confirmation. An app for phones that changes it directly gets this message | Built |
