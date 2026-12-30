---
id: wedocs-decisions-index
title: "Decisions index (weDocs 3.0.0 (free plugin))"
status: Accepted
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
areas: [index]
last_verified: 2026-12-30
---

# Decisions index (weDocs 3.0.0 (free plugin))

Every record of this folder with its trade-off and with what goes wrong when it is ignored. The record is the authority; each one cites the code it describes. This page is generated from the front matter of the records.

## Index

| No | Title | Kind | Look | Key trade-off | Risk if ignored |
|---|---|---|---|---|---|
| 0001 | [One container starts every service and a service adds its hooks in one method only](0001-one-container-starts-every-service-and-a-service-adds-its-hooks-in-one-method-only.md) | architecture | both | Every object has one place where it is built and one moment when it starts, at the cost of a provider entry for each new class. | A class that adds hooks in its constructor or is built twice answers the same event twice, and a service outside a provider cannot be reached by others. |
| 0002 | [A controller asks a service and a service asks a store and only a store touches the data](0002-a-controller-asks-a-service-and-a-service-asks-a-store-and-only-a-store-touches-the-data.md) | architecture | both | Each question has one answer in one place, at the cost of passing small requests through three classes. | A query outside of a store skips the rules on who may read a doc, or gives another number than the same question somewhere else. |
| 0003 | [Every route of weDocs lives in one namespace behind a named permission check](0003-every-route-of-wedocs-lives-in-one-namespace-behind-a-named-permission-check.md) | architecture | both | Clients get one clean address space with the same errors everywhere, at the cost that the old addresses are gone. | A route without a real check opens data to visitors, and a client that still calls an old address gets a 404. |
| 0004 | [weDocs does not load below its lowest PHP and WordPress versions and switches itself off](0004-wedocs-does-not-load-below-its-lowest-php-and-wordpress-versions-and-switches-itself-off.md) | architecture | both | A site that is too old keeps working without weDocs, at the cost that its docs are not reachable until it is updated. | Newer PHP syntax in the main file, or a check after the first require, turns an old site into a white page. |
| 0005 | [weDocs and its Pro add-on run only as a matching pair](0005-wedocs-and-its-pro-add-on-run-only-as-a-matching-pair.md) | architecture | both | A site with one new and one old plugin loses the extra features for a while, but never runs half of them against code that is gone. | An old add-on that starts on a new weDocs calls code that no longer exists, and the site stops with an error. |
| 0006 | [Data of an older weDocs keeps its shape and an update runs only the steps that are needed](0006-data-of-an-older-wedocs-keeps-its-shape-and-an-update-runs-only-the-steps-that-are-needed.md) | architecture | both | The new code has to read old shapes, and in return an update changes no docs and a site can go back. | A renamed option, meta key or post type makes the docs, votes or settings of a site disappear after the update. |
| 0007 | [PHP hooks are a promise and a contract check guards every public name](0007-php-hooks-are-a-promise-and-a-contract-check-guards-every-public-name.md) | architecture | both | Old names stay even where a new one would be nicer, and code written for 2.6.6 goes on working. | A hook that is renamed or loses an argument switches off code on other sites without an error message. |
| 0008 | [The admin is one app on one page and every screen has an address of its own](0008-the-admin-is-one-app-on-one-page-and-every-screen-has-an-address-of-its-own.md) | architecture | both | Moving between screens is fast and keeps unsaved text safe, at the cost of one page that needs JavaScript. | A screen without a route shows Page not found, and a check that is only in the app leaves the data open. |
| 0009 | [Two looks of the admin are kept on two branches and only the admin source and the tests differ](0009-two-looks-of-the-admin-are-kept-on-two-branches-and-only-the-admin-source-and-the-tests-differ.md) | architecture | both | The choice between two looks can be made with both in the hand, at the cost of bringing every change to both branches until then. | A change that reaches only one branch, or a difference outside of the admin source, turns the choice of a look into a choice of features. |
| 0010 | [The admin is built from one shared kit and an add-on uses that kit from the running app](0010-the-admin-is-built-from-one-shared-kit-and-an-add-on-uses-that-kit-from-the-running-app.md) | architecture | both | An add-on gets screens that look and behave like those of weDocs without shipping a copy, at the cost of a list of names that may never shrink. | A second copy of the router, the stores or the toaster in an add-on fails without an error, and a renamed key breaks installed add-ons. |
| 0011 | [A setting is described once in PHP and the screen draws itself from that](0011-a-setting-is-described-once-in-php-and-the-screen-draws-itself-from-that.md) | architecture | both | A new setting is a few lines in one place, at the cost that a field can only look like one of the kinds the app knows. | A field that is read in the code but not described cannot be saved, and one with a wrong default changes every site that never saved. |
| 0012 | [PHP prints the whole first screen of the site and React takes it over](0012-php-prints-the-whole-first-screen-of-the-site-and-react-takes-it-over.md) | architecture | both | Readers and search engines get a finished page at once, at the cost of drawing each part twice, in PHP and in React. | When the two drawings differ, React throws the first one away and the page jumps, or a click does nothing. |
| 0013 | [A single doc page is drawn in PHP and a template file of the theme wins](0013-a-single-doc-page-is-drawn-in-php-and-a-template-file-of-the-theme-wins.md) | architecture | both | Old theme overrides, hooks and page builders keep working, at the cost that this page does not use the parts of the new site frontend. | A renamed file, class or hook of the doc page breaks themes that copied or styled it. |
| 0014 | [A template is a class with a stylesheet of its own and an add-on can add one](0014-a-template-is-a-class-with-a-stylesheet-of-its-own-and-an-add-on-can-add-one.md) | architecture | both | A new look is a small set of files that no other look notices, at the cost of drawing a docs home in PHP and in React. | A template that changes shared data or shared styles changes the other templates with it. |
| 0015 | [Site styles stay inside weDocs and never restyle the theme](0015-site-styles-stay-inside-wedocs-and-never-restyle-the-theme.md) | architecture | both | weDocs looks the same in every theme and leaves the theme alone, at the cost of heavier selectors. | A rule without the scope of weDocs changes buttons, lists or forms of the whole site. |
| 0016 | [A template file in the theme turns React off for that part](0016-a-template-file-in-the-theme-turns-react-off-for-that-part.md) | architecture | both | A theme that made its own list of docs keeps it unchanged, at the cost that this site gets no new templates for that list. | Drawing a part over the file of a theme throws away work that the owner paid for. |
| 0017 | [Built files are never in the repository and a package is checked before it ships](0017-built-files-are-never-in-the-repository-and-a-package-is-checked-before-it-ships.md) | architecture | both | A checkout does not run before it is built, and in return a release always holds exactly what its source gives. | A zip without a built file or without a package stops the sites that install it. |
| 0018 | [Tests and contract checks guard the plugin and a deprecation fails the run](0018-tests-and-contract-checks-guard-the-plugin-and-a-deprecation-fails-the-run.md) | architecture | both | A change takes longer to get through, and a mistake is found before a site finds it. | A test that is skipped, or a run that ends early without a result, looks like a pass. |
| 0019 | [An add-on extends weDocs only through hooks and published names](0019-an-add-on-extends-wedocs-only-through-hooks-and-published-names.md) | architecture | both | weDocs has to offer a place for each wish, and in return it never has to know what an add-on does inside. | An add-on that reaches into a class or a table breaks with the next release and nobody sees why. |
| 0020 | [A secret never goes to the browser and an error tells nothing about the inside](0020-a-secret-never-goes-to-the-browser-and-an-error-tells-nothing-about-the-inside.md) | architecture | both | An administrator cannot read back a key and sees a general sentence instead of the raw error, and in return neither can anybody else. | A key in the source of a page or in an error message can be used by whoever reads it. |
| 0021 | [A doc a section and an article are posts of one type told apart by their level](0021-a-doc-a-section-and-an-article-are-posts-of-one-type-told-apart-by-their-level.md) | business-rule | both | One post type gives every level the same editor and the same rules, at the cost that the level is never stored and has to be counted. | Code that asks for a type of its own for sections or articles finds nothing, and a doc below the last level cannot be placed any more. |
| 0022 | [A doc can be read when it and every doc above it is published or readable for the user](0022-a-doc-can-be-read-when-it-and-every-doc-above-it-is-published-or-readable-for-the-user.md) | business-rule | both | A closed doc closes everything in it without a change to the articles, at the cost of a look at every doc above for each read. | A list or a route that looks only at the status of the article shows content of a doc that its owner has closed. |
| 0023 | [A closed doc stays out of every list search feed sitemap and link of the site](0023-a-closed-doc-stays-out-of-every-list-search-feed-sitemap-and-link-of-the-site.md) | business-rule | both | Readers never see a link that leads to nothing, at the cost of one more condition in every query for docs. | One list without the rule tells visitors the title of a doc that the owner has closed. |
| 0024 | [A doc with a password shows its title and nothing of its text until the password is given](0024-a-doc-with-a-password-shows-its-title-and-nothing-of-its-text-until-the-password-is-given.md) | business-rule | both | Readers see that a protected doc exists and can ask for the password, at the cost that its title is public. | A new place that prints a part of the text gives away what the password protects. |
| 0025 | [A doc goes to Trash with everything in it and comes back the same way](0025-a-doc-goes-to-trash-with-everything-in-it-and-comes-back-the-same-way.md) | business-rule | both | One click removes or restores a whole tree with its old states, at the cost of a mark on each post that went along. | Without the mark a restored doc would come back empty, or with articles that the owner had deleted earlier on purpose. |
| 0026 | [Administrators and editors work on the docs and each doc is asked for its own rights](0026-administrators-and-editors-work-on-the-docs-and-each-doc-is-asked-for-its-own-rights.md) | business-rule | both | Two roles can run the docs without any setup, at the cost that authors need an add-on or a filter to take part. | A route that asks only for a login, or only for the general right, lets somebody change a doc that is not theirs. |
| 0027 | [The order of the docs is stored on each doc and a window that is out of date moves nothing](0027-the-order-of-the-docs-is-stored-on-each-doc-and-a-window-that-is-out-of-date-moves-nothing.md) | business-rule | both | The order people see in the admin is the order readers get, at the cost of a refused move when two people sort at the same time. | Saving an order from an old window would undo the work of a colleague without a word. |
| 0028 | [The list of docs can rename move and publish an entry without opening the editor](0028-the-list-of-docs-can-rename-move-and-publish-an-entry-without-opening-the-editor.md) | business-rule | both | Small changes take seconds and touch nothing else, at the cost that only a few values can be changed there. | A form that sends all its values would overwrite what somebody else changed in the editor meanwhile. |
| 0029 | [A doc or a section can have an icon that is stored as a name from a fixed list](0029-a-doc-or-a-section-can-have-an-icon-that-is-stored-as-a-name-from-a-fixed-list.md) | business-rule | both | Icons look the same everywhere and load no file, at the cost that an owner cannot upload an image. | Storing the drawing itself in place of the name would put markup from a request into every page. |
| 0030 | [The docs home is a shortcode or a block and one parameter list decides what it holds](0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md) | business-rule | both | Any page can show the docs, and several pages can show different ones, at the cost that the site has to be told which page is the docs home. | A default that changes here changes every page on which the shortcode stands without parameters. |
| 0031 | [The docs home has four looks and each look follows only its own options](0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md) | business-rule | both | An owner chooses a finished look and a few switches, at the cost that a look cannot be mixed from parts. | An option that a template does not declare has no effect there, and an owner would search for the mistake. |
| 0032 | [Help desk is made of parts that an owner switches on for the site or for one page](0032-help-desk-is-made-of-parts-that-an-owner-switches-on-for-the-site-or-for-one-page.md) | business-rule | both | One look serves a small help centre and a large one, at the cost of more switches than the other looks have. | A part that ignores the list of docs of the page would show articles of a product that the page is not about. |
| 0033 | [The page of a doc has three looks that share one markup](0033-the-page-of-a-doc-has-three-looks-that-share-one-markup.md) | business-rule | both | A look is a stylesheet on the same page, so themes and scripts keep working, at the cost that a look cannot add a part of its own without the filter for it. | Markup of its own for one look would break the scripts, the tests and the theme files that know the page. |
| 0034 | [A theme or an owner decides whether PHP blocks or Elementor draw the page of a doc](0034-a-theme-or-an-owner-decides-whether-php-blocks-or-elementor-draw-the-page-of-a-doc.md) | business-rule | both | Every kind of theme gets a page that fits it, at the cost of three ways to one page. | A change made in one way only leaves the sites that use another way without it. |
| 0035 | [The docs fill the window or keep a width that the owner chooses while the theme keeps the rest](0035-the-docs-fill-the-window-or-keep-a-width-that-the-owner-chooses-while-the-theme-keeps-the-rest.md) | business-rule | both | Docs get the room they need in almost any theme, at the cost of rules in the page that reach into the wrappers of the theme. | A rule without a limit to the pages of docs would change the width of the whole site. |
| 0036 | [The header the footer and the page title of the theme can be left out on the pages of docs](0036-the-header-the-footer-and-the-page-title-of-the-theme-can-be-left-out-on-the-pages-of-docs.md) | business-rule | both | A help centre can look like a site of its own without a theme for it, at the cost of a list of names that themes use for their header. | A part that is emptied after it was built leaves its scripts and windows on the page. |
| 0037 | [The colours of the docs follow a pick or the theme and the text on them stays readable](0037-the-colours-of-the-docs-follow-a-pick-or-the-theme-and-the-text-on-them-stays-readable.md) | business-rule | both | Any colour can be picked and still be read, at the cost that a shade on the page can differ from the pick. | Printing a picked colour without the check gives white text on yellow. |
| 0038 | [The list beside an article can be made wider and becomes a drawer on a small screen](0038-the-list-beside-an-article-can-be-made-wider-and-becomes-a-drawer-on-a-small-screen.md) | business-rule | both | Readers with long titles can make room for themselves, at the cost of a value that each browser keeps for itself. | A width without limits could push the article off the screen. |
| 0039 | [A search of the docs shows only what the reader may read with a short piece around the words](0039-a-search-of-the-docs-shows-only-what-the-reader-may-read-with-a-short-piece-around-the-words.md) | business-rule | both | Readers find a doc while they type and see why it was found, at the cost of a request for nearly every word. | A search that skips the reading rule prints titles and sentences out of closed docs. |
| 0040 | [A reader votes once on a doc and every vote counts for everybody to see](0040-a-reader-votes-once-on-a-doc-and-every-vote-counts-for-everybody-to-see.md) | business-rule | both | Voting needs no account, at the cost that visitors behind one address share one vote for a doc. | A second way to vote that does not know the first one lets each reader vote twice. |
| 0041 | [The dashboard counts what readers do and not who they are](0041-the-dashboard-counts-what-readers-do-and-not-who-they-are.md) | business-rule | both | Owners see which docs work without a service from outside, at the cost of numbers that leave some views out on purpose. | Counting without the filters would show the work of the team and of crawlers as interest of readers. |
| 0042 | [A message from a reader goes by mail to the owner and never to an address from the request](0042-a-message-from-a-reader-goes-by-mail-to-the-owner-and-never-to-an-address-from-the-request.md) | business-rule | both | Readers reach a person with one form, at the cost that the site has to be able to send mail. | A recipient that comes with the request would turn the form into a way to send mail to anybody. |
| 0043 | [FAQ are questions in groups that a page shows with one shortcode or block](0043-faq-are-questions-in-groups-that-a-page-shows-with-one-shortcode-or-block.md) | business-rule | both | Short answers are written fast in one screen, at the cost that a question has no page of its own. | Deleting a group without a look at the questions in it deletes answers for good. |
| 0044 | [Around the text of a doc stand the parts that lead on and each has a rule of its own](0044-around-the-text-of-a-doc-stand-the-parts-that-lead-on-and-each-has-a-rule-of-its-own.md) | business-rule | both | A reader always sees where they are and where to go, at the cost of many small parts around the text. | A part that asks only for published neighbours can lead into a doc that is closed. |
| 0045 | [Every doc also answers as Markdown under the same reading rules as its page](0045-every-doc-also-answers-as-markdown-under-the-same-reading-rules-as-its-page.md) | business-rule | both | AI tools read the docs without guessing at the page, at the cost of a second answer for each doc. | A Markdown answer without the reading rules would hand out the text of a closed doc. |
| 0046 | [The browser may load the next doc before the click and that load changes nothing](0046-the-browser-may-load-the-next-doc-before-the-click-and-that-load-changes-nothing.md) | business-rule | both | The next doc is there at the moment of the click, at the cost of some pages that are loaded and never read. | A link that does something when it is opened would do it while the pointer rests on it. |
| 0047 | [AI writes only with the key of the site and only what a person asks for](0047-ai-writes-only-with-the-key-of-the-site-and-only-what-a-person-asks-for.md) | business-rule | both | The owner chooses the provider and pays it directly, at the cost of getting a key first. | A route without a limit or a right would spend the money of the site. |
| 0048 | [BetterDocs articles move into one doc with a section for each category](0048-betterdocs-articles-move-into-one-doc-with-a-section-for-each-category.md) | business-rule | both | A site changes its plugin without copying a text, at the cost that BetterDocs is switched off at the end. | A second run that does not know the first one would make every section twice. |
| 0049 | [Elementor gets widgets for the parts of the docs and one ready template for the page](0049-elementor-gets-widgets-for-the-parts-of-the-docs-and-one-ready-template-for-the-page.md) | business-rule | both | Sites that build with Elementor design the doc page like any other, at the cost of parts that weDocs keeps up to date twice. | A widget that trusts what the browser sends would let a visitor choose what it queries or whom it mails. |
| 0050 | [A doc can be for Dokan vendors only and then shows in their dashboard and nowhere else](0050-a-doc-can-be-for-dokan-vendors-only-and-then-shows-in-their-dashboard-and-nowhere-else.md) | business-rule | both | A marketplace can write for its vendors in the same place as for its customers, at the cost of one more rule in every list. | A list without the rule shows customers what is meant for vendors. |
| 0051 | [The settings show a live preview and nothing changes on the site before it is saved](0051-the-settings-show-a-live-preview-and-nothing-changes-on-the-site-before-it-is-saved.md) | business-rule | both | Owners see their own page in a new look before they choose, at the cost of a second way to read each value. | A preview that works from any link could show a site other than it is. |
| 0052 | [Without the Pro add-on its features are named in the admin and never shown to readers](0052-without-the-pro-add-on-its-features-are-named-in-the-admin-and-never-shown-to-readers.md) | business-rule | both | Owners see what the add-on would bring at the place where they would use it, at the cost of entries that open an offer. | A locked feature that reaches the site would show readers something that does not work. |
| 0053 | [The address of an article holds its doc and its section and there is no archive](0053-the-address-of-an-article-holds-its-doc-and-its-section-and-there-is-no-archive.md) | business-rule | both | An address tells a reader where they are, at the cost that moving an article changes its address. | Changing the first part of the address breaks every link to the docs at once. |
| 0054 | [The docs can be read in any language in both directions and without a mouse](0054-the-docs-can-be-read-in-any-language-in-both-directions-and-without-a-mouse.md) | business-rule | both | Everybody can use the docs, at the cost of a check of each new part with a keyboard, a screen reader and a language from right to left. | A part that works with the mouse only shuts out readers without a word. |
| 0055 | [Data about the use of a site is sent only after an administrator agrees](0055-data-about-the-use-of-a-site-is-sent-only-after-an-administrator-agrees.md) | business-rule | both | The makers learn which versions and languages matter from sites that agree, at the cost of a question after the installation. | Sending anything before the answer would break the rules of the plugin directory and the trust of the owner. |
| 0056 | [The settings know which pages show the docs and can put a shortcode on a page](0056-the-settings-know-which-pages-show-the-docs-and-can-put-a-shortcode-on-a-page.md) | business-rule | both | Owners need not remember where a shortcode stands, at the cost of a look through the pages when the panel opens. | A docs home without the shortcode is an empty page for readers, and nobody notices. |
| 0057 | [The browser of a reader keeps only what the reader did and nothing for tracking](0057-the-browser-of-a-reader-keeps-only-what-the-reader-did-and-nothing-for-tracking.md) | business-rule | both | Comfort works without an account, at the cost that it stays on one device. | A new value in the browser without a look at this list can make a site need a consent that it does not ask for. |
| 0058 | [Every open request has a limit for one address and a full limit answers 429](0058-every-open-request-has-a-limit-for-one-address-and-a-full-limit-answers-429.md) | business-rule | both | The site stays usable when somebody sends many requests, at the cost that people behind one address share a limit. | An open route without a limit can fill the database, the mailbox or the bill of an AI provider. |
| 0059 | [The first activation makes a page for the docs gives the rights and opens weDocs once](0059-the-first-activation-makes-a-page-for-the-docs-gives-the-rights-and-opens-wedocs-once.md) | business-rule | both | A new site has a working docs home after one click, at the cost of a page that the owner did not make. | Running the first steps again on an old site would make a second docs page. |
| 0060 | [Three themes get a wrapper of their own and every other theme gets the general one](0060-three-themes-get-a-wrapper-of-their-own-and-every-other-theme-gets-the-general-one.md) | business-rule | both | Known themes look right without a file from the owner, at the cost of code for single themes. | Taking a hook away breaks themes that put their own wrapper around the docs. |
| 0061 | [The list of docs that WordPress has stays open beside the screen of weDocs](0061-the-list-of-docs-that-wordpress-has-stays-open-beside-the-screen-of-wedocs.md) | business-rule | both | Work on many docs at once is possible without a screen for it, at the cost of two places that show docs. | Blocking the list would take bulk editing and the columns of other plugins away. |
| 0062 | [Blocks load their stylesheets only where they stand and a block about a doc says so elsewhere](0062-blocks-load-their-stylesheets-only-where-they-stand-and-a-block-about-a-doc-says-so-elsewhere.md) | business-rule | both | Pages without docs stay light, at the cost of a filter for the few pages where weDocs cannot see its blocks. | A page that draws a block in an unusual way can lose its stylesheet. |
| 0063 | [Docs have tags of their own that lead across sections](0063-docs-have-tags-of-their-own-that-lead-across-sections.md) | business-rule | both | One article can belong to several topics without a second place in the tree, at the cost of another thing to keep in order. | Using the tags of the blog for docs would mix posts and docs on one page. |
| 0064 | [weDocs talks to another server only for a reason that is on this list](0064-wedocs-talks-to-another-server-only-for-a-reason-that-is-on-this-list.md) | business-rule | both | An owner can say what leaves the site, at the cost of a record for each new request. | A request that nobody knows about breaks a promise in the privacy text of a site. |
| 0065 | [The docs screen loads every doc once and lets a user look at it in three ways](0065-the-docs-screen-loads-every-doc-once-and-lets-a-user-look-at-it-in-three-ways.md) | business-rule | both | Searching and changing the view are instant, at the cost of loading all titles when the screen opens. | Loading the texts along with the titles would make the screen slow on a site with many docs. |
| 0066 | [A single block draws one part of the docs and its author sets how it looks](0066-a-single-block-draws-one-part-of-the-docs-and-its-author-sets-how-it-looks.md) | business-rule | both | An owner can build a page of a doc from parts, at the cost that the settings for templates do not reach these parts. | A changed default in a block changes every page on which the block was saved without that value. |
| 0067 | [Every block with a text offers the fonts of WordPress and all its text follows](0067-every-block-with-a-text-offers-the-fonts-of-wordpress-and-all-its-text-follows.md) | business-rule | both | One font picker that every owner knows from WordPress, at the cost of no choice of a font on a site whose theme names no fonts | A block that draws its frame by hand and is left out of the rule shows the font in the editor and not on the site |

## Business rules by area

### Accessibility

- ADR 0054: [The docs can be read in any language in both directions and without a mouse](0054-the-docs-can-be-read-in-any-language-in-both-directions-and-without-a-mouse.md)

### Add on

- ADR 0052: [Without the Pro add-on its features are named in the admin and never shown to readers](0052-without-the-pro-add-on-its-features-are-named-in-the-admin-and-never-shown-to-readers.md)

### Admin

- ADR 0061: [The list of docs that WordPress has stays open beside the screen of weDocs](0061-the-list-of-docs-that-wordpress-has-stays-open-beside-the-screen-of-wedocs.md)
- ADR 0065: [The docs screen loads every doc once and lets a user look at it in three ways](0065-the-docs-screen-loads-every-doc-once-and-lets-a-user-look-at-it-in-three-ways.md)

### Ai

- ADR 0047: [AI writes only with the key of the site and only what a person asks for](0047-ai-writes-only-with-the-key-of-the-site-and-only-what-a-person-asks-for.md)

### Blocks

- ADR 0062: [Blocks load their stylesheets only where they stand and a block about a doc says so elsewhere](0062-blocks-load-their-stylesheets-only-where-they-stand-and-a-block-about-a-doc-says-so-elsewhere.md)
- ADR 0066: [A single block draws one part of the docs and its author sets how it looks](0066-a-single-block-draws-one-part-of-the-docs-and-its-author-sets-how-it-looks.md)
- ADR 0067: [Every block with a text offers the fonts of WordPress and all its text follows](0067-every-block-with-a-text-offers-the-fonts-of-wordpress-and-all-its-text-follows.md)

### Dashboard

- ADR 0041: [The dashboard counts what readers do and not who they are](0041-the-dashboard-counts-what-readers-do-and-not-who-they-are.md)

### Docs

- ADR 0021: [A doc a section and an article are posts of one type told apart by their level](0021-a-doc-a-section-and-an-article-are-posts-of-one-type-told-apart-by-their-level.md)
- ADR 0025: [A doc goes to Trash with everything in it and comes back the same way](0025-a-doc-goes-to-trash-with-everything-in-it-and-comes-back-the-same-way.md)
- ADR 0027: [The order of the docs is stored on each doc and a window that is out of date moves nothing](0027-the-order-of-the-docs-is-stored-on-each-doc-and-a-window-that-is-out-of-date-moves-nothing.md)
- ADR 0028: [The list of docs can rename move and publish an entry without opening the editor](0028-the-list-of-docs-can-rename-move-and-publish-an-entry-without-opening-the-editor.md)
- ADR 0029: [A doc or a section can have an icon that is stored as a name from a fixed list](0029-a-doc-or-a-section-can-have-an-icon-that-is-stored-as-a-name-from-a-fixed-list.md)
- ADR 0053: [The address of an article holds its doc and its section and there is no archive](0053-the-address-of-an-article-holds-its-doc-and-its-section-and-there-is-no-archive.md)
- ADR 0063: [Docs have tags of their own that lead across sections](0063-docs-have-tags-of-their-own-that-lead-across-sections.md)

### Docs home

- ADR 0030: [The docs home is a shortcode or a block and one parameter list decides what it holds](0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md)
- ADR 0031: [The docs home has four looks and each look follows only its own options](0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md)
- ADR 0032: [Help desk is made of parts that an owner switches on for the site or for one page](0032-help-desk-is-made-of-parts-that-an-owner-switches-on-for-the-site-or-for-one-page.md)

### Dokan

- ADR 0050: [A doc can be for Dokan vendors only and then shows in their dashboard and nowhere else](0050-a-doc-can-be-for-dokan-vendors-only-and-then-shows-in-their-dashboard-and-nowhere-else.md)

### Elementor

- ADR 0049: [Elementor gets widgets for the parts of the docs and one ready template for the page](0049-elementor-gets-widgets-for-the-parts-of-the-docs-and-one-ready-template-for-the-page.md)

### Faq

- ADR 0043: [FAQ are questions in groups that a page shows with one shortcode or block](0043-faq-are-questions-in-groups-that-a-page-shows-with-one-shortcode-or-block.md)

### Feedback

- ADR 0040: [A reader votes once on a doc and every vote counts for everybody to see](0040-a-reader-votes-once-on-a-doc-and-every-vote-counts-for-everybody-to-see.md)
- ADR 0042: [A message from a reader goes by mail to the owner and never to an address from the request](0042-a-message-from-a-reader-goes-by-mail-to-the-owner-and-never-to-an-address-from-the-request.md)

### Markdown

- ADR 0045: [Every doc also answers as Markdown under the same reading rules as its page](0045-every-doc-also-answers-as-markdown-under-the-same-reading-rules-as-its-page.md)

### Migration

- ADR 0048: [BetterDocs articles move into one doc with a section for each category](0048-betterdocs-articles-move-into-one-doc-with-a-section-for-each-category.md)

### Permissions

- ADR 0026: [Administrators and editors work on the docs and each doc is asked for its own rights](0026-administrators-and-editors-work-on-the-docs-and-each-doc-is-asked-for-its-own-rights.md)

### Privacy

- ADR 0055: [Data about the use of a site is sent only after an administrator agrees](0055-data-about-the-use-of-a-site-is-sent-only-after-an-administrator-agrees.md)
- ADR 0057: [The browser of a reader keeps only what the reader did and nothing for tracking](0057-the-browser-of-a-reader-keeps-only-what-the-reader-did-and-nothing-for-tracking.md)
- ADR 0064: [weDocs talks to another server only for a reason that is on this list](0064-wedocs-talks-to-another-server-only-for-a-reason-that-is-on-this-list.md)

### Search

- ADR 0039: [A search of the docs shows only what the reader may read with a short piece around the words](0039-a-search-of-the-docs-shows-only-what-the-reader-may-read-with-a-short-piece-around-the-words.md)

### Security

- ADR 0058: [Every open request has a limit for one address and a full limit answers 429](0058-every-open-request-has-a-limit-for-one-address-and-a-full-limit-answers-429.md)

### Settings

- ADR 0051: [The settings show a live preview and nothing changes on the site before it is saved](0051-the-settings-show-a-live-preview-and-nothing-changes-on-the-site-before-it-is-saved.md)
- ADR 0056: [The settings know which pages show the docs and can put a shortcode on a page](0056-the-settings-know-which-pages-show-the-docs-and-can-put-a-shortcode-on-a-page.md)

### Setup

- ADR 0059: [The first activation makes a page for the docs gives the rights and opens weDocs once](0059-the-first-activation-makes-a-page-for-the-docs-gives-the-rights-and-opens-wedocs-once.md)

### Single doc

- ADR 0033: [The page of a doc has three looks that share one markup](0033-the-page-of-a-doc-has-three-looks-that-share-one-markup.md)
- ADR 0034: [A theme or an owner decides whether PHP blocks or Elementor draw the page of a doc](0034-a-theme-or-an-owner-decides-whether-php-blocks-or-elementor-draw-the-page-of-a-doc.md)
- ADR 0035: [The docs fill the window or keep a width that the owner chooses while the theme keeps the rest](0035-the-docs-fill-the-window-or-keep-a-width-that-the-owner-chooses-while-the-theme-keeps-the-rest.md)
- ADR 0036: [The header the footer and the page title of the theme can be left out on the pages of docs](0036-the-header-the-footer-and-the-page-title-of-the-theme-can-be-left-out-on-the-pages-of-docs.md)
- ADR 0037: [The colours of the docs follow a pick or the theme and the text on them stays readable](0037-the-colours-of-the-docs-follow-a-pick-or-the-theme-and-the-text-on-them-stays-readable.md)
- ADR 0038: [The list beside an article can be made wider and becomes a drawer on a small screen](0038-the-list-beside-an-article-can-be-made-wider-and-becomes-a-drawer-on-a-small-screen.md)
- ADR 0044: [Around the text of a doc stand the parts that lead on and each has a rule of its own](0044-around-the-text-of-a-doc-stand-the-parts-that-lead-on-and-each-has-a-rule-of-its-own.md)
- ADR 0046: [The browser may load the next doc before the click and that load changes nothing](0046-the-browser-may-load-the-next-doc-before-the-click-and-that-load-changes-nothing.md)

### Theme

- ADR 0060: [Three themes get a wrapper of their own and every other theme gets the general one](0060-three-themes-get-a-wrapper-of-their-own-and-every-other-theme-gets-the-general-one.md)

### Visibility

- ADR 0022: [A doc can be read when it and every doc above it is published or readable for the user](0022-a-doc-can-be-read-when-it-and-every-doc-above-it-is-published-or-readable-for-the-user.md)
- ADR 0023: [A closed doc stays out of every list search feed sitemap and link of the site](0023-a-closed-doc-stays-out-of-every-list-search-feed-sitemap-and-link-of-the-site.md)
- ADR 0024: [A doc with a password shows its title and nothing of its text until the password is given](0024-a-doc-with-a-password-shows-its-title-and-nothing-of-its-text-until-the-password-is-given.md)


_Generated from free 7bc2e39c on 2026-12-30._
