=== Pressylo ===
Contributors: degird
Tags: news, newspaper, editorial workflow, newsroom, advertising
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A complete newsroom inside WordPress: articles, approval, advertising, newsletters, search and AI for online newspapers.

== Description ==

Pressylo makes WordPress a complete system for an online newspaper. People of the newspaper work in their own app, the Newsroom, at `/newsroom` of your website. It works on a computer and on a phone.

Everything is free. There is no paid version, and nothing is locked.

**For the newsroom**

* Articles in fifteen formats, from breaking news to live blog, gallery and fact-check
* Roles for reporters, editors, photographers, sellers of ads and the owner, limited to sections if you want
* Approval with the steps you choose, comments, assignments, a calendar and embargoes
* Front page by drag, by keyboard or by itself, breaking news, special coverage and corrections
* E-paper, classifieds and polls

**For readers**

* Reader accounts with saved articles and followed topics, comments, newsletters and push messages
* Confidential tips, stored encrypted

**For income**

* Own ads with orders, campaigns, invoices and reports
* Google AdSense and Google Ad Manager, if you connect them

**For search and speed**

* Titles, descriptions, structured data, news sitemap and `robots.txt` by itself
* Clears the pages of LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache, WP-Optimize and Cloudflare exactly when they change

**For automation**

* Makes images smaller and turns them into WebP by itself, new ones and, if you want, those you have already
* Automations, photocards, social posts, webhooks, an API with keys and import from other apps
* AI from the service of your choice, for example for headlines, translation and drafts. People decide what is published. It is off until you connect a service
* AI apps can work with your newspaper over MCP, with your permission for each app

It works with every theme. The free theme Pressylo Daily shows everything it can do.

= Start in ten minutes =

1. Install and activate Pressylo.
2. Click "Set up your newspaper" in the notice.
3. Answer the questions: name, kind of newspaper, sections, team, look. Every question can be skipped.
4. Open the Newsroom and write your first article.

= Work with it =

Every screen has a help button with short answers. A reporter writes and sends an article, an editor approves and publishes it. What waits for you stands on the page Home.

= Do you have a website already? =

Your articles, sections, topics, pictures and addresses stay as they are. Pressylo uses the normal posts of WordPress. Authors of Co-Authors Plus and PublishPress Authors can be taken over on the page Authors. When you switch Pressylo off, all articles stay in WordPress.

= Privacy =

* Visits are counted on your own server, without cookies and without names.
* Readers can download and delete their data. Pressylo adds itself to the privacy tools of WordPress.
* News tips are encrypted. The address of the sender is not stored.
* Keys of outside services are stored encrypted.
* Nothing is sent to the authors of Pressylo.

== External services ==

Pressylo works without any outside service. Each service below is contacted only after somebody of the newspaper connects it or switches it on.

= WordPress.org =

Used when somebody chooses a language that Pressylo brings along and WordPress does not have yet. WordPress then fetches its own words for it, as it does under Settings, General. The version of WordPress and what WordPress always sends to WordPress.org are sent: [privacy](https://wordpress.org/about/privacy/)

= AI services =

Used when you connect one and somebody uses an AI function, or a task that you allowed runs by itself. The text of the article or question in work, pictures for descriptions, and the files and notes that you choose as material are sent. So are texts from import sources for which you switched AI on. With web search, search words are sent too.

* Anthropic: [terms](https://www.anthropic.com/legal/commercial-terms), [privacy](https://www.anthropic.com/legal/privacy)
* OpenAI: [terms](https://openai.com/policies/services-agreement/), [privacy](https://openai.com/policies/privacy-policy/)
* Google Gemini: [terms](https://ai.google.dev/gemini-api/terms), [privacy](https://policies.google.com/privacy)
* Microsoft Azure OpenAI: [terms](https://azure.microsoft.com/en-us/support/legal/), [privacy](https://www.microsoft.com/en-us/privacy/privacystatement)
* Another service whose address you enter yourself, or the one that is set up in WordPress. Its own terms apply.

When you give AI an address as a source, your server asks that website for the page.

= AI apps =

People of the newspaper can connect an AI app of their own, for example Claude ([terms](https://www.anthropic.com/legal/consumer-terms), [privacy](https://www.anthropic.com/legal/privacy)) or ChatGPT ([terms](https://openai.com/policies/terms-of-use/), [privacy](https://openai.com/policies/privacy-policy/)). Nothing happens before a signed-in person allows the app. Then your server reads the description of the app at the app's own address, and the app gets what this person may see and asks for, such as articles.

= Email services =

Used when you connect one, for every email of the website. Address, subject and content of the emails are sent. Services report whether an email arrived. For Amazon SES these reports come through Amazon SNS: your server confirms them there and loads its certificate.

* Amazon SES: [terms](https://aws.amazon.com/service-terms/), [privacy](https://aws.amazon.com/privacy/)
* Brevo: [terms](https://www.brevo.com/legal/termsofuse/), [privacy](https://www.brevo.com/legal/privacypolicy/)
* Mailgun: [terms](https://www.mailgun.com/legal/terms/), [privacy](https://www.mailgun.com/legal/privacy-policy/)
* Postmark: [terms](https://postmarkapp.com/terms-of-service), [privacy](https://postmarkapp.com/privacy-policy)
* Resend: [terms](https://resend.com/legal/terms-of-service), [privacy](https://resend.com/legal/privacy-policy)
* SendGrid (Twilio): [terms](https://www.twilio.com/en-us/legal/tos), [privacy](https://www.twilio.com/en-us/legal/privacy)
* Google (Gmail): [terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy)
* Microsoft 365: [terms](https://www.microsoft.com/servicesagreement), [privacy](https://www.microsoft.com/en-us/privacy/privacystatement)

= Social networks =

Used when you connect an account and somebody posts, or an automation does. The text, picture and link of the post are sent.

* Facebook: [terms](https://developers.facebook.com/terms/), [privacy](https://www.facebook.com/privacy/policy/)
* X: [terms](https://docs.x.com/developer-terms/agreement), [privacy](https://x.com/en/privacy)
* Telegram: [terms](https://telegram.org/tos), [privacy](https://telegram.org/privacy)
* LinkedIn: [terms](https://www.linkedin.com/legal/l/api-terms-of-use), [privacy](https://www.linkedin.com/legal/privacy-policy)

= Google ads =

Google AdSense and Google Ad Manager are used when you enter your number. The browser of the visitor then loads a script from Google, and Google gets the address of the page and data about the browser. Where consent is needed, nothing is loaded before the visitor agrees. [AdSense terms](https://www.google.com/adsense/localized-terms), [Google terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy)

= Google Analytics =

Used when you enter your number, and only for visitors who agree. The browser of the visitor loads a script from Google and sends which pages are read. [Terms](https://marketingplatform.google.com/about/analytics/terms/us/), [privacy](https://policies.google.com/privacy)

= IndexNow =

Used when you switch it on. The addresses of new and changed articles are sent, so that Bing and other search engines look at them. [Terms](https://www.indexnow.org/terms), [privacy of Microsoft Bing](https://www.microsoft.com/en-us/privacy/privacystatement)

= Cloudflare =

Used when you connect it. The addresses of changed pages are sent to clear them, and two rules for the cache are set. [Terms](https://www.cloudflare.com/terms/), [privacy](https://www.cloudflare.com/privacypolicy/)

= Push messages =

Used when you switch them on and a person allows them on a device. The encrypted message goes to the push service of the browser.

* Google (Chrome and others): [terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy)
* Mozilla (Firefox): [terms](https://www.mozilla.org/en-US/about/legal/terms/services/), [privacy](https://www.mozilla.org/en-US/privacy/firefox/)
* Apple (Safari): [terms](https://www.apple.com/legal/internet-services/terms/site.html), [privacy](https://www.apple.com/legal/privacy/)
* Microsoft (Edge): [terms](https://www.microsoft.com/servicesagreement), [privacy](https://www.microsoft.com/en-us/privacy/privacystatement)

= Links in the interface =

Some screens and pages link to other services: buttons for sharing and the pages that explain robots of search engines and AI services. Nothing is sent before somebody clicks. Those not named above:

* WhatsApp: [terms](https://www.whatsapp.com/legal/terms-of-service), [privacy](https://www.whatsapp.com/legal/privacy-policy)
* Perplexity: [terms](https://www.perplexity.ai/hub/legal/terms-of-service), [privacy](https://www.perplexity.ai/hub/legal/privacy-policy)
* Mistral: [terms](https://legal.mistral.ai/terms), [privacy](https://legal.mistral.ai/terms/privacy-policy)
* Common Crawl: [terms](https://commoncrawl.org/terms-of-use), [privacy](https://commoncrawl.org/privacy-policy)

= Videos and posts inside articles =

When a writer puts the address of a video or post into an article, WordPress shows it from that service, for example YouTube, Vimeo, Instagram, TikTok or Spotify. Pressylo adds none by itself. You can choose that readers click first: then nothing is loaded from the service before.

= Addresses that you enter yourself =

Feeds and programs for imports are asked for articles. Webhooks get the event that you chose. When you switch on the check of links, your server asks the websites that your articles link to whether the pages still exist, and sends nothing else. While an ad runs, your server looks once a day whether the page of the advertiser still opens. Terms and privacy are those of the service you enter.

== Installation ==

1. In WordPress, open Plugins, Add Plugin and search for Pressylo.
2. Install and activate it.
3. Follow the notice "Set up your newspaper".

Your server needs PHP 8.3 with the extension GD or Imagick for pictures. PDF files of an e-paper become pages when Imagick can read PDF. Otherwise readers get the PDF, or you upload pictures of the pages.

== Frequently Asked Questions ==

= Do I need a special theme? =

No. Every theme shows your articles. The free theme Pressylo Daily adds front page layouts, live blogs, places for ads and more.

= Do I need AI? =

No. Everything works without it.

= Does AI publish articles by itself? =

Only if you allow it. At first AI suggests and a person decides.

= Do I need another plugin for search engines? =

No. If you use one already, Pressylo leaves its work to it, so that nothing appears twice.

= How many readers can visit at the same time? =

That depends on your server and on a page cache. Use a cache plugin or Cloudflare for a newspaper with many readers.

= What happens when I delete the plugin? =

Articles, pictures, comments, sections and accounts stay. Data of Pressylo is only deleted if you have chosen that in its settings before.

= Can programs work with it? =

Yes. Everything people can do is an action with a name. Actions are open to the API with keys, to the abilities of WordPress, to WP-CLI and to AI apps. Developers find the guide on GitHub.

== Screenshots ==

1. The Newsroom: today's work, plans and numbers.
2. The editor with checklist, authors and settings of an article.
3. The board shows where every article stands.
4. The front page is put together with a preview.
5. A finished newspaper with the free theme Pressylo Daily.

== Source code and build ==

The readable source of all scripts is public: [github.com/FlyToRakib/pressylo](https://github.com/FlyToRakib/pressylo). It is in the folder `plugin/app`. You need Node.js 22, PHP 8.3 and Composer 2.

1. `npm ci --ignore-scripts`
2. `npm run build`
3. `sh tools/release/package.sh`

The finished plugin is then in `dist/pressylo.zip`.

= Libraries and fonts =

Fonts are files with the endings `.woff2` (for the screen) and `.ttf` (to draw photocards, share pictures and PDF files on the server). They come with the plugin, and no font is loaded from another website.

* Action Scheduler 4.2.0, GPL-3.0-or-later, [source](https://github.com/woocommerce/action-scheduler)
* MCP Adapter 0.7.4 and PHP MCP Schema 0.2.0 of WordPress, GPL-2.0-or-later, [adapter](https://github.com/WordPress/mcp-adapter), [schema](https://github.com/WordPress/php-mcp-schema)
* React Aria Components 1.23.0 and `@internationalized/date` 3.12.4 of Adobe, Apache-2.0, [source](https://github.com/adobe/react-spectrum)
* TanStack Query 5.109.0, MIT, [source](https://github.com/TanStack/query), and TanStack Router 1.172.1, MIT, [source](https://github.com/TanStack/router)
* React Hook Form 7.94.0, MIT, [source](https://github.com/react-hook-form/react-hook-form)
* Lucide 1.97.0, ISC, [source](https://github.com/lucide-icons/lucide)
* qrcode.react 4.2.0, ISC, [source](https://github.com/zpao/qrcode.react)
* Tailwind CSS 4.3.5, MIT, [source](https://github.com/tailwindlabs/tailwindcss)
* Inter, SIL Open Font License 1.1, [source](https://github.com/rsms/inter)
* Noto Sans, Noto Sans Bengali and Noto Naskh Arabic, SIL Open Font License 1.1, [source](https://github.com/notofonts). The server draws photocards with them.
* Tables of letters made from the Unicode Character Database 15.1, Unicode License v3, [source](https://www.unicode.org/Public/15.1.0/ucd/)

The full licence texts are in the file `build/third-party-licenses.txt`.

The pictures of the sample newspaper were drawn for Pressylo and have the licence of the plugin.

== Changelog ==

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.0.0 =
First version.
