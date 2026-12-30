---
id: wedocs-eval-business-questions
title: "Business questions"
status: Accepted
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
areas: [evaluation]
last_verified: 2026-12-30
---

# Business questions

80 questions as a support person or the owner of a site asks them, with the answer that weDocs 3.0.0 gives. They test the records: whoever reads only this folder must be able to answer them.

## How to run it

1. Give a reader, a person or a coding agent, the folder `docs/adr` without the folder `eval`. No access to the code.
2. Ask the questions one after the other, each with its settings. Ask for the answer and the number of the record it comes from.
3. Compare with the expected answer. **Right** means that every number, right and default in it is there and nothing contradicts it. The words can differ. **Half** means that a part is missing. **Wrong** means that something contradicts it or that the reader guessed.
4. Pass: at least 95 percent right, and none wrong in the first group, which is about who may read what.
5. For a half or wrong answer, correct the record and not the question. When the code has changed, correct both and set the new commit in the front matter.
6. To check that the expected answers still fit the code, open the places behind **Code**, or let the checker of the records find names that are gone.

Run it again after every release and after each change to a record from 0021 on.

Run of 2026-12-30: 80 questions, 73 right at once, 7 corrected.

## Docs and who may read them

### 1 Can I put articles inside an article, and how deep?

- **Settings assumed:** Defaults
- **Expected answer:** Yes. A doc can hold seven levels: sections are the first, articles the ones below. The free admin offers new articles down to the third level. Deeper ones that exist stay visible and can be edited. A place below level seven is refused with 400.
- **Code:** `free:includes/Models/Doc.php::MAX_LEVELS`, `free:includes/Services/DocAccess.php::is_too_deep()`, `free:src/admin/features/docs/model.ts::FREE_LEVELS`
- **Record:** [ADR 0021](../0021-a-doc-a-section-and-an-article-are-posts-of-one-type-told-apart-by-their-level.md)

### 2 What does the page of a section show when I wrote no text for it?

- **Settings assumed:** Defaults
- **Expected answer:** The heading "Articles" and a row for each article right below it, with its title, a short text and its icon when it has one. What is deeper is folded into the row with its number.
- **Code:** `free:includes/Services/SingleDoc.php::rows()`
- **Record:** [ADR 0021](../0021-a-doc-a-section-and-an-article-are-posts-of-one-type-told-apart-by-their-level.md)

### 3 I switched a doc to draft. Can people still open its articles with an old link?

- **Settings assumed:** Defaults
- **Expected answer:** No. Visitors get "not found" with the status 404 for every article in it, although the articles themselves are still published. People with the right to read the draft see them.
- **Code:** `free:includes/Services/DocAccess.php::can_read()`, `free:includes/Services/DocVisibility.php::hide_single_doc()`
- **Record:** [ADR 0022](../0022-a-doc-can-be-read-when-it-and-every-doc-above-it-is-published-or-readable-for-the-user.md)

### 4 I published the doc again. Do I have to publish each article, too?

- **Settings assumed:** Defaults
- **Expected answer:** No. Nothing was changed on the articles, so all come back at once.
- **Code:** `free:includes/Services/DocVisibility.php::hidden_ids()`
- **Record:** [ADR 0022](../0022-a-doc-can-be-read-when-it-and-every-doc-above-it-is-published-or-readable-for-the-user.md)

### 5 Will Google still find the articles of my private doc?

- **Settings assumed:** Defaults
- **Expected answer:** They are left out of the sitemap of WordPress, of the search, lists and feeds, and their pages answer 404. A page that Google knew before leaves its index when it is visited again.
- **Code:** `free:includes/Services/DocVisibility.php::exclude_from_sitemap()`
- **Record:** [ADR 0023](../0023-a-closed-doc-stays-out-of-every-list-search-feed-sitemap-and-link-of-the-site.md)

### 6 Another site embeds my doc. What does it show after I made the doc private?

- **Settings assumed:** Defaults
- **Expected answer:** Nothing. The embed gives no title and no link, whoever asks.
- **Code:** `free:includes/Services/DocVisibility.php::exclude_from_oembed()`
- **Record:** [ADR 0023](../0023-a-closed-doc-stays-out-of-every-list-search-feed-sitemap-and-link-of-the-site.md)

### 7 I set a password for a doc. What can people see without it?

- **Settings assumed:** Defaults
- **Expected answer:** Its title in the lists. On its page the title, the tags, the list of what is below it and the password form. No text, no short text, no reading time, no summary and no Markdown.
- **Code:** `free:includes/Services/DocsHome.php::summary()`, `free:includes/Services/SingleDoc.php::minutes()`
- **Record:** [ADR 0024](../0024-a-doc-with-a-password-shows-its-title-and-nothing-of-its-text-until-the-password-is-given.md)

### 8 Does the password of a doc protect its articles, too?

- **Settings assumed:** Defaults
- **Expected answer:** No. Each article has its own setting and opens without the password. Only the search shows no text for articles below such a doc. To close all of it, make the doc private.
- **Code:** `free:includes/Services/SearchExcerpt.php::around()`
- **Record:** [ADR 0024](../0024-a-doc-with-a-password-shows-its-title-and-nothing-of-its-text-until-the-password-is-given.md)

### 9 Who can write docs on my site?

- **Settings assumed:** No add-on
- **Expected answer:** Administrators and editors. Authors, contributors and subscribers can only read, also for a doc they once wrote.
- **Code:** `free:includes/functions.php::wedocs_user_documentation_handling_capabilities()`
- **Record:** [ADR 0026](../0026-administrators-and-editors-work-on-the-docs-and-each-doc-is-asked-for-its-own-rights.md)

### 10 Can an editor change the weDocs settings?

- **Settings assumed:** No add-on
- **Expected answer:** No. That needs an administrator. A site can change it with the filter `wedocs_current_user_can_manage_settings`.
- **Code:** `free:includes/Services/Settings.php::current_user_can_manage()`
- **Record:** [ADR 0026](../0026-administrators-and-editors-work-on-the-docs-and-each-doc-is-asked-for-its-own-rights.md)

### 11 I gave authors the right to edit docs with another plugin and it was gone later. Why?

- **Settings assumed:** Defaults
- **Expected answer:** weDocs sets the rights for docs each time it is activated: administrators and editors get them, every other role loses them.
- **Code:** `free:includes/functions.php::wedocs_user_documentation_handling_capabilities()`
- **Record:** [ADR 0026](../0026-administrators-and-editors-work-on-the-docs-and-each-doc-is-asked-for-its-own-rights.md)

## Working on the docs

### 12 I deleted a doc by mistake. Are its articles lost?

- **Settings assumed:** Trash is not switched off
- **Expected answer:** No. They went to Trash together and come back together, each with the status it had.
- **Code:** `free:includes/Services/DocTrash.php::untrash_descendants()`, `free:includes/Services/DocTrash.php::keep_previous_status()`
- **Record:** [ADR 0025](../0025-a-doc-goes-to-trash-with-everything-in-it-and-comes-back-the-same-way.md)

### 13 Why can I not restore this article?

- **Settings assumed:** Defaults
- **Expected answer:** A doc above it is in Trash, too. Restore that first. The message names it when you may edit it. The status is 409.
- **Code:** `free:includes/Services/DocTrash.php::restore()`
- **Record:** [ADR 0025](../0025-a-doc-goes-to-trash-with-everything-in-it-and-comes-back-the-same-way.md)

### 14 When is a doc in Trash gone for good?

- **Settings assumed:** WordPress default
- **Expected answer:** On the day shown beside it: the day it was deleted plus the number of days in `EMPTY_TRASH_DAYS`, which WordPress sets to 30.
- **Code:** `free:includes/Services/DocTrash.php::listing()`
- **Record:** [ADR 0025](../0025-a-doc-goes-to-trash-with-everything-in-it-and-comes-back-the-same-way.md)

### 15 My order of sections jumped back and I read that nothing was moved. What happened?

- **Settings assumed:** Defaults
- **Expected answer:** Somebody else moved sections of this doc after you had opened the screen. Your move was refused with 409, and the screen now shows the new order. Move it again.
- **Code:** `free:includes/Services/DocTree.php::reorder()`
- **Record:** [ADR 0027](../0027-the-order-of-the-docs-is-stored-on-each-doc-and-a-window-that-is-out-of-date-moves-nothing.md)

### 16 Where does a new article appear in the order?

- **Settings assumed:** Defaults
- **Expected answer:** At the end of its section.
- **Code:** `free:includes/Stores/DocStore.php::next_position()`
- **Record:** [ADR 0027](../0027-the-order-of-the-docs-is-stored-on-each-doc-and-a-window-that-is-out-of-date-moves-nothing.md)

### 17 Two articles have the same place number. Which comes first?

- **Settings assumed:** Defaults
- **Expected answer:** On the site the one whose title comes first in the alphabet. In the admin the older one.
- **Code:** `free:includes/Stores/DocStore.php::published_rows()`
- **Record:** [ADR 0027](../0027-the-order-of-the-docs-is-stored-on-each-doc-and-a-window-that-is-out-of-date-moves-nothing.md)

### 18 Can I change a title without opening the editor?

- **Settings assumed:** Defaults
- **Expected answer:** Yes, with "Quick edit" in the menu of the entry. It can also change the address and, for an article right below a section, the section.
- **Code:** `free:src/admin/features/docs/EntryDialog.tsx`
- **Record:** [ADR 0028](../0028-the-list-of-docs-can-rename-move-and-publish-an-entry-without-opening-the-editor.md)

### 19 Can I copy a whole doc?

- **Settings assumed:** No add-on
- **Expected answer:** No. The free plugin copies only groups of FAQ.
- **Code:** `free:includes/Services/Faqs.php::duplicate_group()`
- **Record:** [ADR 0028](../0028-the-list-of-docs-can-rename-move-and-publish-an-entry-without-opening-the-editor.md)

### 20 Can I upload my own icon for a doc?

- **Settings assumed:** Defaults
- **Expected answer:** No. You choose from two sets that are part of the plugin. weDocs stores the name of the icon only.
- **Code:** `free:includes/Frontend/Icons.php::has()`
- **Record:** [ADR 0029](../0029-a-doc-or-a-section-can-have-an-icon-that-is-stored-as-a-name-from-a-fixed-list.md)

### 21 I moved an article to another section and the old link is dead. Is that right?

- **Settings assumed:** Defaults
- **Expected answer:** Yes, the address holds the doc and the section, so it changes with a move. weDocs makes no redirect. Set one with a plugin for that.
- **Code:** `free:includes/Post_Types.php::register_post_type()`
- **Record:** [ADR 0053](../0053-the-address-of-an-article-holds-its-doc-and-its-section-and-there-is-no-archive.md)

### 22 Where do I set another author for twenty articles?

- **Settings assumed:** Defaults
- **Expected answer:** In the list that WordPress has for docs, at edit.php?post_type=docs in the admin. Select the articles and choose "Edit". The screens of weDocs have no link to it.
- **Code:** `free:includes/Post_Types.php::register_post_type()`, `free:includes/Admin/Docs_List_Table.php::register_hooks()`
- **Record:** [ADR 0061](../0061-the-list-of-docs-that-wordpress-has-stays-open-beside-the-screen-of-wedocs.md)

### 23 I sorted the WordPress list by votes and many docs are missing. Why?

- **Settings assumed:** Defaults
- **Expected answer:** Sorting by votes shows only docs that have a "yes" vote stored.
- **Code:** `free:includes/Admin/Docs_List_Table.php::sort_docs()`
- **Record:** [ADR 0061](../0061-the-list-of-docs-that-wordpress-has-stays-open-beside-the-screen-of-wedocs.md)

### 24 What are the tags of docs for?

- **Settings assumed:** Defaults
- **Expected answer:** They join articles from different sections. Each tag has a page with its docs, and the first tag by name stands above the title.
- **Code:** `free:includes/Services/SingleDoc.php::label()`, `free:includes/Post_Types.php::register_taxonomy()`
- **Record:** [ADR 0063](../0063-docs-have-tags-of-their-own-that-lead-across-sections.md)

### 25 How many docs can the docs screen show?

- **Settings assumed:** Defaults
- **Expected answer:** All of them. It loads 50 with each request and shows 20 on a page, with a search in all titles.
- **Code:** `free:src/admin/stores/docs/index.ts::PER_PAGE`, `free:src/admin/shared/components/Pager.tsx::PER_PAGE`
- **Record:** [ADR 0065](../0065-the-docs-screen-loads-every-doc-once-and-lets-a-user-look-at-it-in-three-ways.md)

## The docs home

### 26 My docs home is empty. What is missing?

- **Settings assumed:** A page is chosen as weDocs Home
- **Expected answer:** The page needs the shortcode `[wedocs]` or the block Docs Grid. Below the setting a note says so, with a button that adds it.
- **Code:** `free:src/admin/features/settings/PageCheck.tsx::PageCheck`
- **Record:** [ADR 0056](../0056-the-settings-know-which-pages-show-the-docs-and-can-put-a-shortcode-on-a-page.md)

### 27 How do I show only two of my docs on a page?

- **Settings assumed:** Defaults
- **Expected answer:** With `[wedocs include="12,34"]`, the numbers being the IDs of the docs. The panel Shortcodes writes it for you.
- **Code:** `free:includes/Services/DocsHome.php::page()`
- **Record:** [ADR 0030](../0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md)

### 28 I used include and exclude together. Which one counts?

- **Settings assumed:** Defaults
- **Expected answer:** `include`. The other one is then not used.
- **Code:** `free:includes/Services/DocsHome.php::page()`
- **Record:** [ADR 0030](../0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md)

### 29 Since the update docs open in the same tab. How do I get the new tab back?

- **Settings assumed:** `templates.new_tab` off
- **Expected answer:** Switch on "Open docs in a new tab" under Settings, Templates, or write `new_tab="yes"` into the shortcode.
- **Code:** `free:includes/Shortcode.php::wedocs()`
- **Record:** [ADR 0030](../0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md)

### 30 How many sections does a card show?

- **Settings assumed:** Template Cards
- **Expected answer:** Ten, unless the shortcode says another number with `items`. The other looks count or show all.
- **Code:** `free:includes/Shortcode.php::wedocs()`
- **Record:** [ADR 0030](../0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md)

### 31 Which looks does the docs home have in the free plugin?

- **Settings assumed:** Defaults
- **Expected answer:** Cards, Help desk, Tiles and Directory. Cards is the default.
- **Code:** `free:includes/Services/DocTemplates.php::homes()`
- **Record:** [ADR 0031](../0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md)

### 32 I set four columns and nothing changes. Why?

- **Settings assumed:** Template Cards
- **Expected answer:** In Cards the number of columns comes from the page, with `col`. The setting works for Help desk, Tiles and Directory.
- **Code:** `free:includes/Frontend/Templates/Cards.php::options()`
- **Record:** [ADR 0031](../0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md)

### 33 Where is a doc called "2FA" in Directory?

- **Settings assumed:** Template Directory
- **Expected answer:** Under "#", which stands before the letters.
- **Code:** `free:includes/Frontend/Templates/Directory.php::letter()`
- **Record:** [ADR 0031](../0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md)

### 34 I switched trending articles on and the links in the band are gone. Is that a mistake?

- **Settings assumed:** Template Help desk, `templates.trending` on
- **Expected answer:** No. The ten cards take the place of the four links, since both show the most read articles.
- **Code:** `free:includes/Frontend/Templates/HelpDesk.php::data()`
- **Record:** [ADR 0032](../0032-help-desk-is-made-of-parts-that-an-owner-switches-on-for-the-site-or-for-one-page.md)

### 35 My help desk page is for one product. Why are articles of another product not in "Recently updated"?

- **Settings assumed:** `[wedocs include="12" template="help-desk" recent="on"]`
- **Expected answer:** The groups keep to the docs of the page. That is how it should be.
- **Code:** `free:includes/Services/DocsHome.php::within()`
- **Record:** [ADR 0032](../0032-help-desk-is-made-of-parts-that-an-owner-switches-on-for-the-site-or-for-one-page.md)

### 36 Can I try a look before my readers see it?

- **Settings assumed:** Defaults
- **Expected answer:** Yes. The settings show your own page with every change. Readers see it only after "Save", and a copied address of the preview shows them the normal page.
- **Code:** `free:includes/Services/DocTemplates.php::tried()`
- **Record:** [ADR 0051](../0051-the-settings-show-a-live-preview-and-nothing-changes-on-the-site-before-it-is-saved.md)

## The page of a doc

### 37 Which looks does the page of a doc have?

- **Settings assumed:** No add-on
- **Expected answer:** Classic, Reader and Compact. Classic is the default.
- **Code:** `free:includes/Services/DocTemplates.php::articles()`
- **Record:** [ADR 0033](../0033-the-page-of-a-doc-has-three-looks-that-share-one-markup.md)

### 38 I chose Reader and my docs look the same as before. Why?

- **Settings assumed:** Block theme, Single Doc Template on Automatic
- **Expected answer:** On a block theme the page comes from the block template. Choose "Classic" under General, or take the template "Doc page: Reader" in the Site Editor.
- **Code:** `free:includes/functions.php::wedocs_get_single_doc_renderer()`
- **Record:** [ADR 0034](../0034-a-theme-or-an-owner-decides-whether-php-blocks-or-elementor-draw-the-page-of-a-doc.md)

### 39 I chose Elementor for my docs and see the weDocs page. What is missing?

- **Settings assumed:** `general.single_doc_template` is `elementor`
- **Expected answer:** Elementor Pro. Only its Theme Builder can draw the page. Without it weDocs uses its own.
- **Code:** `free:includes/functions.php::wedocs_elementor_can_render_single_doc()`
- **Record:** [ADR 0034](../0034-a-theme-or-an-owner-decides-whether-php-blocks-or-elementor-draw-the-page-of-a-doc.md)

### 40 Can one doc have another layout than the others?

- **Settings assumed:** Block theme, WordPress 6.7 or newer
- **Expected answer:** Yes. Choose a template "Doc page: ..." in the Template setting of that doc. It wins over the setting.
- **Code:** `free:includes/Templates/SiteTemplates.php::use_chosen()`
- **Record:** [ADR 0034](../0034-a-theme-or-an-owner-decides-whether-php-blocks-or-elementor-draw-the-page-of-a-doc.md)

### 41 My docs are wider than the rest of my site. How do I change that?

- **Settings assumed:** `templates.width` is `full`
- **Expected answer:** Under Settings, Templates choose "As your theme has it", or a width of your own from 600 to 3000 pixels.
- **Code:** `free:includes/Services/DocTemplates.php::max_width()`
- **Record:** [ADR 0035](../0035-the-docs-fill-the-window-or-keep-a-width-that-the-owner-chooses-while-the-theme-keeps-the-rest.md)

### 42 Can I hide the header of my theme on the docs only?

- **Settings assumed:** Defaults
- **Expected answer:** Yes, with the switch "Site header". It works on the docs home and on every doc and leaves the rest of the site alone. "Site footer" does the same for the footer.
- **Code:** `free:includes/Frontend/PageFrame.php::start()`
- **Record:** [ADR 0036](../0036-the-header-the-footer-and-the-page-title-of-the-theme-can-be-left-out-on-the-pages-of-docs.md)

### 43 My brand colour is yellow. Will people be able to read the buttons?

- **Settings assumed:** `templates.theme_color` on
- **Expected answer:** Yes. Text on a light colour turns black, and a colour used as text gets darker, until the contrast is 4.5 to 1.
- **Code:** `free:includes/Frontend/Colors.php::text_on()`
- **Record:** [ADR 0037](../0037-the-colours-of-the-docs-follow-a-pick-or-the-theme-and-the-text-on-them-stays-readable.md)

### 44 Long titles are cut in the list beside the article. What can I do?

- **Settings assumed:** Defaults
- **Expected answer:** Switch on "Readers can resize the list of docs". Each reader can then drag the edge, from 200 pixels to 40 percent of the page, and the browser remembers it.
- **Code:** `free:src/frontend/list-handle.ts::startListHandle`
- **Record:** [ADR 0038](../0038-the-list-beside-an-article-can-be-made-wider-and-becomes-a-drawer-on-a-small-screen.md)

### 45 Where is the list of docs on a phone?

- **Settings assumed:** Defaults
- **Expected answer:** Behind the button "Browse this doc". It opens as a drawer on screens of up to 860 pixels.
- **Code:** `free:templates/docs-sidebar.php`
- **Record:** [ADR 0038](../0038-the-list-beside-an-article-can-be-made-wider-and-becomes-a-drawer-on-a-small-screen.md)

### 46 How is the reading time worked out?

- **Settings assumed:** Defaults
- **Expected answer:** 200 words in a minute, or 500 letters in scripts without spaces, and at least one minute.
- **Code:** `free:includes/Services/SingleDoc.php::WORDS_PER_MINUTE`
- **Record:** [ADR 0044](../0044-around-the-text-of-a-doc-stand-the-parts-that-lead-on-and-each-has-a-rule-of-its-own.md)

### 47 "Next" goes to another section. Is that right?

- **Settings assumed:** Defaults
- **Expected answer:** Yes. It follows the order of the whole doc: a section, its articles, the next section. It ends with the doc.
- **Code:** `free:includes/Services/DocTree.php::neighbours()`
- **Record:** [ADR 0044](../0044-around-the-text-of-a-doc-stand-the-parts-that-lead-on-and-each-has-a-rule-of-its-own.md)

### 48 I allowed comments in WordPress and see none on my docs. Why?

- **Settings assumed:** `general.comments` off
- **Expected answer:** Comments on docs have a switch of their own under General, and it is off by default.
- **Code:** `free:templates/doc-page.php`
- **Record:** [ADR 0044](../0044-around-the-text-of-a-doc-stand-the-parts-that-lead-on-and-each-has-a-rule-of-its-own.md)

### 49 What is the address with .md for?

- **Settings assumed:** `general.markdown` on
- **Expected answer:** It gives the text of a doc as Markdown for AI tools and developers. `/llms.txt` lists all docs that a visitor can read. Nobody gets more than on the page.
- **Code:** `free:includes/Frontend/MarkdownPages.php::send_doc()`
- **Record:** [ADR 0045](../0045-every-doc-also-answers-as-markdown-under-the-same-reading-rules-as-its-page.md)

### 50 My server log shows docs being loaded that nobody opened. What is that?

- **Settings assumed:** Defaults
- **Expected answer:** The browser gets the next doc ready when the pointer rests on its link. Such a load is not counted as a view. The filter `wedocs_prerender_docs` switches it off.
- **Code:** `free:includes/Frontend/Prerender.php::print_rules()`
- **Record:** [ADR 0046](../0046-the-browser-may-load-the-next-doc-before-the-click-and-that-load-changes-nothing.md)

### 51 Does weDocs work in Arabic?

- **Settings assumed:** Defaults
- **Expected answer:** Yes. The page and the admin are mirrored, code stays from left to right, and all texts can be translated.
- **Code:** `free:includes/Core/Localization.php::localization_setup()`
- **Record:** [ADR 0054](../0054-the-docs-can-be-read-in-any-language-in-both-directions-and-without-a-mouse.md)

## Search, votes, numbers and messages

### 52 Who finds a draft with the search?

- **Settings assumed:** Defaults
- **Expected answer:** Nobody on the site: the search windows of the docs home and of the page of a doc show published docs only, also to people who write the docs. They find a draft on the docs screen in the admin.
- **Code:** `free:includes/Services/Search.php::quick()`, `free:assets/js/frontend.js::getSearchDocs()`
- **Record:** [ADR 0039](../0039-a-search-of-the-docs-shows-only-what-the-reader-may-read-with-a-short-piece-around-the-words.md)

### 53 Does the search look into the text or only at titles?

- **Settings assumed:** Defaults
- **Expected answer:** Into title, excerpt and text. The result shows about 160 letters around the words.
- **Code:** `free:includes/Services/SearchExcerpt.php::LENGTH`
- **Record:** [ADR 0039](../0039-a-search-of-the-docs-shows-only-what-the-reader-may-read-with-a-short-piece-around-the-words.md)

### 54 Does the search find my FAQ?

- **Settings assumed:** Defaults
- **Expected answer:** No. It looks at docs only.
- **Code:** `free:includes/Stores/SearchStore.php::matches()`
- **Record:** [ADR 0039](../0039-a-search-of-the-docs-shows-only-what-the-reader-may-read-with-a-short-piece-around-the-words.md)

### 55 Can a reader vote twice?

- **Settings assumed:** Defaults
- **Expected answer:** Not on the same doc. A user is known by the account, a visitor by a cookie for a week and a hash of the address for 30 days. The second vote is refused, over the route with 409.
- **Code:** `free:includes/Services/Voting.php::vote()`
- **Record:** [ADR 0040](../0040-a-reader-votes-once-on-a-doc-and-every-vote-counts-for-everybody-to-see.md)

### 56 Five colleagues in one office want to vote and only the first can. Why?

- **Settings assumed:** They are not logged in
- **Expected answer:** They share one internet address, and a visitor is known by it. With an account each of them can vote.
- **Code:** `free:includes/functions.php::wedocs_has_anonymous_voted()`
- **Record:** [ADR 0040](../0040-a-reader-votes-once-on-a-doc-and-every-vote-counts-for-everybody-to-see.md)

### 57 I opened my article ten times and the views did not change. Why?

- **Settings assumed:** Defaults
- **Expected answer:** Views of people who may edit the doc are not counted.
- **Code:** `free:includes/Services/Analytics.php::count_view()`
- **Record:** [ADR 0041](../0041-the-dashboard-counts-what-readers-do-and-not-who-they-are.md)

### 58 Why does the dashboard show no comparison with last month?

- **Settings assumed:** Updated to 3.0.0 a week ago
- **Expected answer:** The numbers for each day start on the day of the update. The comparison shows when all days of both periods were counted.
- **Code:** `free:includes/Services/Analytics.php::stats()`
- **Record:** [ADR 0041](../0041-the-dashboard-counts-what-readers-do-and-not-who-they-are.md)

### 59 Does weDocs keep what my visitors searched for?

- **Settings assumed:** Defaults
- **Expected answer:** The words without the person, for 400 days at most. Words with an email address, or with six digits or more in a row, are not kept. Searches of people who may edit docs are not counted at all.
- **Code:** `free:includes/Services/Analytics.php::PERSONAL`
- **Record:** [ADR 0041](../0041-the-dashboard-counts-what-readers-do-and-not-who-they-are.md)

### 60 Where do messages from "Still stuck?" go?

- **Settings assumed:** `general.email_to` empty
- **Expected answer:** To the email address of the administrator of the site. Several other addresses can be set, with commas between them.
- **Code:** `free:includes/Stores/FeedbackStore.php::mail_recipient()`
- **Record:** [ADR 0042](../0042-a-message-from-a-reader-goes-by-mail-to-the-owner-and-never-to-an-address-from-the-request.md)

### 61 Are the messages stored somewhere?

- **Settings assumed:** Defaults
- **Expected answer:** No. weDocs sends them by mail and keeps nothing. If the mail cannot be sent, the reader is told so.
- **Code:** `free:includes/Services/FeedbackMail.php::send()`
- **Record:** [ADR 0042](../0042-a-message-from-a-reader-goes-by-mail-to-the-owner-and-never-to-an-address-from-the-request.md)

### 62 A customer reads "Too many requests" when writing to us. What does it mean?

- **Settings assumed:** Defaults
- **Expected answer:** One address may send five messages in an hour. After the hour it works again. Behind a proxy many people can share an address; the filter `wedocs_client_ip` helps.
- **Code:** `free:includes/Services/RateLimiter.php::hit()`
- **Record:** [ADR 0058](../0058-every-open-request-has-a-limit-for-one-address-and-a-full-limit-answers-429.md)

## FAQ and other tools

### 63 How do I show one group of questions on a page?

- **Settings assumed:** Defaults
- **Expected answer:** With `[wedocs_faq group="billing"]`, where "billing" is the slug of the group, or with the block FAQ.
- **Code:** `free:includes/Services/Faqs.php::for_page()`
- **Record:** [ADR 0043](../0043-faq-are-questions-in-groups-that-a-page-shows-with-one-shortcode-or-block.md)

### 64 I deleted a group. Where are its questions?

- **Settings assumed:** Defaults
- **Expected answer:** Those that were in no other group are deleted, too, for good. The others stay in their other groups.
- **Code:** `free:includes/Services/Faqs.php::delete_group()`
- **Record:** [ADR 0043](../0043-faq-are-questions-in-groups-that-a-page-shows-with-one-shortcode-or-block.md)

### 65 Do I need a key for the AI writer, and who can use it?

- **Settings assumed:** Defaults
- **Expected answer:** Yes, a key of OpenAI, Anthropic or Google. People who may edit docs can use it, 60 times in an hour each.
- **Code:** `free:includes/Services/Ai/Client.php::generate()`
- **Record:** [ADR 0047](../0047-ai-writes-only-with-the-key-of-the-site-and-only-what-a-person-asks-for.md)

### 66 Can somebody read my API key in the browser?

- **Settings assumed:** A key is stored
- **Expected answer:** No. The settings get the news that a key is stored, never the key.
- **Code:** `free:includes/Services/Settings.php::present()`
- **Record:** [ADR 0047](../0047-ai-writes-only-with-the-key-of-the-site-and-only-what-a-person-asks-for.md)

### 67 What happens to my articles when I move from BetterDocs?

- **Settings assumed:** BetterDocs is active
- **Expected answer:** They move into one new doc, with a section for each category, and keep their text, their ID and the date of publishing. The date of the last change becomes the day of the move. At the end BetterDocs is switched off.
- **Code:** `free:includes/Services/Migration.php::step()`
- **Record:** [ADR 0048](../0048-betterdocs-articles-move-into-one-doc-with-a-section-for-each-category.md)

### 68 Some BetterDocs articles did not move. Which ones?

- **Settings assumed:** Defaults
- **Expected answer:** Those without a category. Give them one and start again.
- **Code:** `free:includes/Stores/MigrationStore.php::categories()`
- **Record:** [ADR 0048](../0048-betterdocs-articles-move-into-one-doc-with-a-section-for-each-category.md)

### 69 Does an update overwrite my Elementor template?

- **Settings assumed:** Elementor active
- **Expected answer:** No. The template is imported once.
- **Code:** `free:includes/Elementor.php::import_default_templates()`
- **Record:** [ADR 0049](../0049-elementor-gets-widgets-for-the-parts-of-the-docs-and-one-ready-template-for-the-page.md)

### 70 How do I write docs that only my Dokan vendors see?

- **Settings assumed:** Dokan active, "Show Docs in Vendor Dashboard" on
- **Expected answer:** Choose "Only for vendors" in the menu of the doc. Vendors read it in their dashboard, customers get "not found". The free plugin lists one such doc.
- **Code:** `free:includes/Services/DocAccess.php::can_read_vendor_doc()`
- **Record:** [ADR 0050](../0050-a-doc-can-be-for-dokan-vendors-only-and-then-shows-in-their-dashboard-and-nowhere-else.md)

## The add-on, privacy and setup

### 71 Will my visitors see anything about the Pro version?

- **Settings assumed:** No add-on
- **Expected answer:** No. Locked features are named in the admin only. Blocks that need the add-on draw nothing on the site.
- **Code:** `free:includes/Core/Blocks.php::gate_pro_blocks()`
- **Record:** [ADR 0052](../0052-without-the-pro-add-on-its-features-are-named-in-the-admin-and-never-shown-to-readers.md)

### 72 I switched the Pro add-on off. Is my chosen look lost?

- **Settings assumed:** A look of the add-on was chosen
- **Expected answer:** No. The docs home shows Cards meanwhile. The setting stays and works again with the add-on.
- **Code:** `free:includes/Services/DocTemplates.php::home()`
- **Record:** [ADR 0031](../0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md)

### 73 What does weDocs send to its makers?

- **Settings assumed:** Defaults
- **Expected answer:** Nothing before an administrator chooses "Allow". Then once a week data about the site, such as its address, versions and number of users, and nothing about docs or readers.
- **Code:** `free:includes/Appsero/Insights.php::get_tracking_data()`
- **Record:** [ADR 0055](../0055-data-about-the-use-of-a-site-is-sent-only-after-an-administrator-agrees.md)

### 74 Which cookies does weDocs set for readers?

- **Settings assumed:** Defaults
- **Expected answer:** One, `wedocs_response`, after a vote, for one week. Two more values about the list are kept in the storage of the browser.
- **Code:** `free:includes/Stores/FeedbackStore.php::remember_vote()`
- **Record:** [ADR 0057](../0057-the-browser-of-a-reader-keeps-only-what-the-reader-did-and-nothing-for-tracking.md)

### 75 Does weDocs load fonts or scripts from other servers for my readers?

- **Settings assumed:** Defaults
- **Expected answer:** No. Everything comes from your own site.
- **Code:** `free:includes/Frontend/Renderer.php::enqueue_style()`
- **Record:** [ADR 0064](../0064-wedocs-talks-to-another-server-only-for-a-reason-that-is-on-this-list.md)

### 76 Where does the page "Documentation" come from?

- **Settings assumed:** First activation
- **Expected answer:** weDocs made it so that your docs have a place. You can rename it, or choose another page as weDocs Home.
- **Code:** `free:includes/Installer.php::maybe_create_docs_page()`
- **Record:** [ADR 0059](../0059-the-first-activation-makes-a-page-for-the-docs-gives-the-rights-and-opens-wedocs-once.md)

### 77 There are two columns beside my doc in the theme Astra. Should that be?

- **Settings assumed:** Theme Astra, page drawn in PHP
- **Expected answer:** No. On docs weDocs asks Astra for the layout without a sidebar. A second column comes from another plugin or the theme settings for this page.
- **Code:** `free:includes/Theme/Astra.php::page_layout()`
- **Record:** [ADR 0060](../0060-three-themes-get-a-wrapper-of-their-own-and-every-other-theme-gets-the-general-one.md)

### 78 My weDocs block in a widget area has no style. What can I do?

- **Settings assumed:** Classic theme
- **Expected answer:** Return `true` from the filter `wedocs_request_can_render_blocks`. weDocs looks only into the text of the page to see whether it needs the styles.
- **Code:** `free:includes/Assets.php::request_can_render_blocks()`
- **Record:** [ADR 0062](../0062-blocks-load-their-stylesheets-only-where-they-stand-and-a-block-about-a-doc-says-so-elsewhere.md)

### 79 The first list in my quick search window shows docs I did not choose. Where do they come from?

- **Settings assumed:** Block Quick Search with its first values
- **Expected answer:** They are the ten docs with the best votes. In the block you can choose sections or articles, another number, or no list.
- **Code:** `free:src/blocks/QuickSearch/render.php`
- **Record:** [ADR 0066](../0066-a-single-block-draws-one-part-of-the-docs-and-its-author-sets-how-it-looks.md)

### 80 I set colours in the settings and the breadcrumb on my block theme did not change. Why?

- **Settings assumed:** Page of a doc made of blocks
- **Expected answer:** Each block has its own colours, sizes and texts, saved in the template. Change them in the Site Editor.
- **Code:** `free:src/blocks/Breadcrumb/render.php`
- **Record:** [ADR 0066](../0066-a-single-block-draws-one-part-of-the-docs-and-its-author-sets-how-it-looks.md)

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](../reference/verification-3.0.0.md)._
