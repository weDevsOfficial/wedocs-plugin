---
id: wedocs-ref-engagement
title: "Engagement"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [search, feedback, dashboard, faq]
last_verified: 2026-12-30
---

# Engagement

What readers do with the docs and what the owner learns from it: search, votes, views, messages and FAQ. The rules are in ADR 0039 to ADR 0043, ADR 0057 and ADR 0058. What leaves the site is in ADR 0055 and ADR 0064.

## 1 Purpose and ownership

This part answers readers who are not logged in. It finds docs, counts, stores votes and sends mail. It owns the two tables of numbers, the counters of the limits and the post type for FAQ.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| Search window on the docs home | `free:src/frontend/dialogs/Search.tsx` |
| Search window on the page of a doc | `free:assets/js/frontend.js::loadSingleDocSearchModal()` |
| Search widget of WordPress | `free:includes/Widget.php::widget()` |
| Search page of the theme, for docs | `free:includes/Frontend.php::docs_search_filter()` |
| Vote | `free:templates/content-feedback.php`, the block "weDocs Helpful Feedback", the widget "Was This Helpful" |
| Help form | `free:templates/content-modal.php` on the page of a doc, `free:src/frontend/dialogs/Help.tsx` for an add-on, the block and the widget "Need More Help" |
| Dashboard | `free:src/admin/features/dashboard/DashboardScreen.tsx` |
| FAQ screen | `free:src/admin/features/faq/FaqScreen.tsx` |
| `[wedocs_faq]` | `free:includes/Shortcode.php::faq_shortcode()` |

## 3 Key classes

| Class | Job |
|---|---|
| `free:includes/Services/Search.php::Search` | Every search of docs |
| `free:includes/Services/SearchExcerpt.php::SearchExcerpt` | The piece of text in a result |
| `free:includes/Services/Voting.php::Voting` | Votes and comments |
| `free:includes/Services/FeedbackMail.php::FeedbackMail` | Mails from readers |
| `free:includes/Services/Analytics.php::Analytics` | Counts, and the numbers of the dashboard |
| `free:includes/Services/RateLimiter.php::RateLimiter` | The limit for each address or user |
| `free:includes/Services/Faqs.php::Faqs` | Questions and groups |
| `free:includes/Stores/StatsStore.php::StatsStore` | The two tables |
| `free:includes/Stores/FeedbackStore.php::FeedbackStore` | Votes, who voted, comments |

## 4 Flow

### A search

1. The reader types. 250 milliseconds after the last key the browser asks.
2. The limit is checked, then WordPress searches in title, excerpt and text of the docs that the reader may read.
3. Each result gets a piece of its text. On the docs home it also has its path.
4. After 1500 milliseconds without a key the search is counted, with the number of results. Searches of crawlers and of people with `edit_docs` are not counted.

### A vote

1. The limit is checked, then whether this reader voted on this doc before: cookie, account or address.
2. The number of the doc goes up by one, and the reader is remembered.
3. The action `wedocs_helpful_feedback_voted` lets the dashboard count the day.

### A message

1. The fields and the limit are checked.
2. The recipient is read from the settings or from the saved widget.
3. The mail goes out, or the reader sees that it did not.

### A view

1. The page of a doc is shown. Crawlers, previews and people who may edit the doc are left out.
2. The same visitor counts once in six hours.
3. The total of the doc and the number of the day go up.

### What is counted when

| Event | Total of the doc | Day | Words |
|---|---|---|---|
| View | `wedocs_views` | yes | |
| Vote | `positive`, `negative` | yes | |
| Search | | yes | yes, without personal ones |
| Search without a result | | yes | yes, shown on the dashboard |
| Reading as Markdown | | no | |

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_search_excerpt` | Change or leave out the text of a result |
| `wedocs_client_ip` | Name the address of the reader behind a proxy |
| `wedocs_anonymous_vote_ttl` | How long a vote of a visitor is remembered |
| `wedocs_helpful_feedback_voted` | After a vote |
| `wedocs_email_feedback_to`, `wedocs_email_feedback_subject`, `wedocs_email_feedback_body`, `wedocs_email_feedback_headers` | The mail about a doc |
| `wedocs_need_help_recipient` | Who gets the mail of the Elementor widget |
| `wedocs_dashboard_stats` | Add numbers to the dashboard |
| `wedocs_faq_shortcode_query_args`, `wedocs_get_faq_listing_template_args` | The list of FAQ |

## 6 Data

| What | Where | How long |
|---|---|---|
| Views of a doc | Post meta `wedocs_views` | With the doc |
| Votes of a doc | Post meta `positive` and `negative` | With the doc |
| Vote of a user | Post meta that starts with `wedocs_helpful_vote_user_`, user meta `wedocs_response` | With the doc or the user |
| Vote of a visitor | Cookie `wedocs_response`; a hash of the address on the server | 1 week; 30 days |
| Comments after a vote | Post meta `_wedocs_helpful_feedback`, with date and address | The last 100 of a doc |
| Seen by a visitor | Transient that starts with `wedocs_view_` | 6 hours |
| Numbers of a day | Table `wedocs_stats` | 400 days |
| Words of searches | Table `wedocs_search_terms` | 400 days, at most 1000 terms |
| Counters of the limits | Transients that start with `wedocs_rl_` | One minute or one hour |
| Questions | Posts of the type `wedocs_faq` | Until deleted |
| Messages | Not stored | |

## 7 REST

| Route | Who | Limit for one address |
|---|---|---|
| `GET /search`, `GET /search/quick` | Everybody | 300 in a minute |
| `POST /search/count` | Everybody | 120 in an hour are counted |
| `POST /feedback/{id}/vote` | Who may read the doc | 60 in an hour |
| `POST /feedback/{id}/mail` | Who may read the doc | 5 in an hour |
| `POST /analytics/view` | Who may read the doc | 600 in an hour are counted |
| `GET /analytics` | Who sees the dashboard | none |
| `/faqs`, `/faq-groups` and the routes below them | Who works on the docs | none |

The page of a doc, the blocks and the Elementor widgets use admin-ajax for votes, mails and their search. The same services answer.

## 8 Permissions

- A reader can only find, vote on or write about a doc that he or she may read.
- The dashboard needs `manage_categories` or `edit_docs`. A doc that the user may not read is not named.
- FAQ need `edit_docs`, a new question also `publish_docs`, a change the right for that question.

## 9 Differences between the two admin looks

| | New look | Classic look |
|---|---|---|
| Dashboard | A click on a number shows its graph | Numbers and graphs below each other |
| FAQ, first view | Board | List with the questions inside their group |

The numbers and the routes are the same.

## 10 Dependencies

- WordPress for the search, for mail and for comments.
- The site has to be able to send mail for the forms.
- Elementor and Elementor Pro for the widgets. Both are optional.

## 11 Extension points

- An add-on puts its own lists on the dashboard with `wedocs_dashboard_stats` and the filter for its sections in the admin app.
- A site behind a proxy names the address of the reader with `wedocs_client_ip`.
- `window.wedocs.frontend` opens the search and the help form from another script: `free:src/frontend/index.ts::frontend`.

## Known gaps

- Pages from a full page cache are not counted, see ADR 0041.
- The widget "Was This Helpful" and the block "Need More Help" do not follow the switches under General, see ADR 0040 and ADR 0042.
- FAQ are not part of the search, see ADR 0039.

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
