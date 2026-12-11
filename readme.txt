=== Readwell Bar ===
Contributors: lenrique5454
Tags: accessibility, accessibility checker, wcag, a11y, accessibility statement
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accessibility checker with plain-language WCAG 2.2 results, fixes you can switch on, a statement generator and an optional visitor toolbar.

== Description ==

Readwell Bar helps you find and fix the accessibility problems on your WordPress site, in plain words. It has three parts, plus an optional extra:

1. **Accessibility Check**: lists the problems in your content and pages, how serious each one is, why it matters, how to fix it, and the WCAG 2.2 rule behind it.
2. **Fixes you can switch on**: small, real corrections to your pages' own HTML and CSS for the problems a plugin can fix safely, such as a missing page language or a theme that blocks zoom.
3. **Accessibility statement generator**: fill in a short form and get a draft statement page, with sections for the European Accessibility Act and the ADA.
4. **Visitor toolbar (optional, off on new installs)**: lets each visitor adjust text size, spacing, contrast and more for themselves.

No account to create, no external service, no tracking. Everything runs on your own site.

= Accessibility Check =

**Tools > Accessibility Check** has two checks.

**Content** reads every published post, page and other public item, one by one, and lists:

* images without alt text
* links and buttons with no text (for example an icon link with no label)
* link text that does not say where it goes ("click here", "read more")
* form fields without a label
* embedded frames (videos, maps) without a title
* video or audio that plays sound on its own
* tables without header cells
* elements forced into the keyboard Tab order (tabindex above 0)
* empty headings and skipped heading levels

**Full page** loads one page you choose (your home page or any published page) as visitors get it, theme and plugins included, and checks the page language, pinch zoom, the skip link, the main content landmark and the page title, plus every link, image, heading and field on the page.

Every result says how serious it is (critical, serious or moderate), why it matters to people who use a screen reader, a keyboard or zoom, what to do about it, and which WCAG 2.2 success criterion it relates to, with a link to the W3C's explanation. Each content item links to its editor. The content check runs in small batches from your browser, so it works on large sites and on cheap hosting.

Automated checks find only part of what matters. Also test your site with a keyboard and a screen reader.

= Fixes you can switch on =

In **Settings > Accessibility**. Each fix is off until you switch it on, and each one only acts where your theme or content leaves something out. They apply to every visitor, whether or not the toolbar is shown.

* **Skip to content link**, added when the page has none (WCAG 2.4.1).
* **Visible focus outline** on links, buttons and fields for keyboard users (WCAG 2.4.7).
* **Page language**: adds `lang` to the `<html>` tag from your site language when the theme leaves it out (WCAG 3.1.1).
* **Let visitors zoom on phones**: removes `user-scalable=no` and a low `maximum-scale` from the theme's viewport tag (WCAG 1.4.4).
* **Name form fields that have no label**, from their placeholder text (WCAG 1.3.1).
* **Name icon links and buttons** when it can be told for sure: email and phone links, links to well-known sites (Facebook, YouTube, LinkedIn...) and icons named in the theme's code (search, menu, close) (WCAG 2.4.4).

The last four change the HTML your server sends, so they work for every visitor and every assistive technology, with or without JavaScript. Nothing is guessed: a field with no placeholder or a link with no recognizable address is left as it is, and the Accessibility Check keeps listing it so you can fix it properly.

= Accessibility statement generator =

Fill in your organization, a contact email, the standard you aim for (WCAG 2.2 or 2.1 level AA), how well the site meets it today, how you checked it, known limitations and where your visitors are. Readwell Bar creates a draft page that follows the structure the W3C recommends, adds the parts expected in the European Union (European Accessibility Act, a route for complaints) or the United States (ADA), and links it from the toolbar once you publish it. Parts you still need to complete are in [brackets].

The generator is a template, not legal advice. It does not make your site compliant with any law, and it does not guarantee that the statement meets the rules that apply to you.

= Visitor toolbar (optional) =

Switch it on in **Settings > Accessibility**. Visitors open it to make your pages easier for them to read:

* **Text size**: five steps, up to 150%.
* **Line height** and **letter spacing**.
* **Readable font**: switches the page to a plain sans-serif font.
* **High contrast**: dark (white on black) or light (black on white).
* **Grayscale**.
* **Underline links**, so links don't depend on color.
* **Highlight focus**.
* **Stop animations**: stops CSS animations and transitions and pauses autoplaying video.
* **Big cursor** and **reading guide**.
* **Reset all**.

Each visitor's choices are remembered in their own browser (localStorage). No cookies are set and nothing is sent anywhere. The toolbar is drawn in a shadow root, so your theme's CSS and the toolbar's styles stay apart, and it works with a keyboard and a screen reader.

The toolbar does not fix accessibility problems on your site; it gives visitors extra reading adjustments. The checker and the fixes are what improve the site itself.

= Built to stay out of the way =

* Nothing changes on your pages until you switch a fix or the toolbar on.
* The server-side fixes load no script or stylesheet. The toolbar loads one small script and one small stylesheet, with no jQuery, no CDN and no web fonts.
* Nothing is added to the WordPress dashboard except its two screens. No upsells, no notices.

= What this plugin does not do =

No plugin can make a website accessible or "compliant" with a law such as the ADA or the European Accessibility Act on its own. Real accessibility comes from the content and the theme: alt text, headings, labels, contrast and keyboard support, checked by people. Readwell Bar helps you find and fix common problems, fixes a few things it can fix safely, and helps you write an honest statement. It does not claim more than that.

= For developers =

Readwell Bar has actions and filters so themes and other plugins can extend it: `oatb_check_post_types`, `oatb_issue_types`, `oatb_post_issues`, `oatb_check_finished`, `oatb_page_check`, `oatb_check_screen_after`, `oatb_apply_fixes`, `oatb_fixed_page_html`, `oatb_fix_keywords`, `oatb_vague_link_texts`, `oatb_statement_sections` and `oatb_show_toolbar`. See the README in the plugin's GitHub repository for what each one receives.

== Installation ==

1. Install and activate Readwell Bar from **Plugins > Add New**.
2. Go to **Tools > Accessibility Check** and click **Check my content**. Then pick a page under **Full page** and click **Check this page**.
3. Go to **Settings > Accessibility** and switch on the fixes your site needs. The check tells you which ones.
4. On the same screen, fill in the **Accessibility statement generator** and create a draft statement page. Complete it and publish it.
5. If you want the visitor toolbar, switch it on in **Settings > Accessibility** and choose the tools, position, size and color.

== Frequently Asked Questions ==

= Does it make my site ADA, EAA or WCAG compliant? =

No. No plugin can do that by itself. Accessibility depends on your content and theme, and has to be checked by people as well as by software. Readwell Bar helps you find common problems, fixes a few of them, and helps you write an accessibility statement. The statement generator is a template, not legal advice.

= Is this an "overlay"? =

The checker and the fixes change your site itself: the fixes correct the HTML your server sends, for every visitor and every assistive technology. The visitor toolbar is a separate, optional extra that only changes how the page looks for the visitor who uses it. It is off on new installs.

= Will the fixes change my pages? =

Only the fixes you switch on, and only where something is missing: a page language, a zoom block, a field or icon link with no name that can be worked out for sure. Your posts and theme files are not edited; the change is made as the page is sent. Switch a fix off and the page is as before. If you use a page cache, clear it after switching a fix on or off.

= Does it set cookies or need a consent banner? =

No cookies are set. The toolbar stores each visitor's choices in their own browser's localStorage; they are never sent to your server or anyone else.

= Will it slow my site down? =

The checks run only when you start them in the dashboard. The server-side fixes read the page once as it is sent, which takes a few milliseconds. The toolbar's script and stylesheet are small, have no dependencies and load with `defer`.

= Which content does the content check read? =

Published content of every public post type except media attachments. Blocks and shortcodes are rendered first, so images and frames they produce are checked. Developers can change the list with the `oatb_check_post_types` filter.

= Can I hide the toolbar on some pages? =

Yes, with the `oatb_show_toolbar` filter. For example, return false on a landing page. The `oatb_apply_fixes` filter does the same for the server-side fixes.

= Does it work with page builders and caching plugins? =

Yes. The toolbar runs in the visitor's browser. The server-side fixes work on the finished page, whatever built it.

== External services ==

This plugin does not use any third-party or external service and sends no data to anyone.

The one network request it makes is from **Tools > Accessibility Check**, when you click **Check this page** under Full page. WordPress then requests the page you chose (your home page, or one of your own published pages) from your own server, to read its HTML. The request goes only to your own site, only when you start that check, and nothing from it is stored or sent elsewhere.

The results link to the W3C's public "Understanding WCAG 2.2" pages (w3.org). These are ordinary links that open only if you click them; the plugin does not contact w3.org.

== Screenshots ==

1. The optional visitor toolbar on the front end.
2. Settings: fixes you can switch on, the optional toolbar and the statement generator.
3. Accessibility Check: problems found in your content, with the fix for each.

== Changelog ==

= 1.1.0 =
* The Accessibility Check now shows how serious each problem is, why it matters and its WCAG 2.2 reference, sorted by severity.
* New content checks: link text that does not say where it goes, video or audio that plays sound on its own, tables without header cells, and tabindex above 0.
* The theme check is now a full-page check of any page you choose: page language, zoom, skip link, main landmark, page title, and every element on the page.
* New fixes you can switch on: page language, pinch zoom, names for unlabelled form fields and for icon links and buttons. All off by default.
* Accessibility statement generator: a short form that creates a draft statement with sections for the European Accessibility Act and the ADA.
* The visitor toolbar is now optional and starts switched off on new installs. Sites that already show it keep it.
* Settings moved to Settings > Accessibility.
* Developer hooks for extending the checks, the fixes and the statement.

= 1.0.1 =
* The Accessibility Check total now counts problems beyond the 20 listed per item, so it no longer reads lower than the real number.
* readme: added the External services section (the theme check requests your own home page).
* Packaging: removed the bundled translation template; translations are provided through translate.wordpress.org.

= 1.0.0 =
* First release: visitor toolbar with 12 tools, Accessibility Check for content and theme, skip link and focus outline fixes, accessibility statement draft.

== Upgrade Notice ==

= 1.1.0 =
Accessibility Check with severity and WCAG references, new opt-in fixes and a statement generator. The visitor toolbar is now optional (kept on for existing sites).

= 1.0.1 =
The problem total in Accessibility Check is now accurate for items with many problems.

= 1.0.0 =
First release.
