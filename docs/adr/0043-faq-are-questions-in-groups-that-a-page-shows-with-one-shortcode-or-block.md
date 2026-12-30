---
id: wedocs-adr-0043
title: "FAQ are questions in groups that a page shows with one shortcode or block"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [faq]
related: [wedocs-adr-0026, wedocs-adr-0028, wedocs-adr-0030, wedocs-adr-0045]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Faqs.php
  - wedocs/includes/Stores/FaqStore.php
  - wedocs/includes/REST/FaqsController.php
  - wedocs/includes/REST/FaqGroupsController.php
  - wedocs/includes/Post_Types.php
  - wedocs/includes/Frontend/FaqPart.php
  - wedocs/includes/Shortcode.php
  - wedocs/src/blocks/Faq
  - wedocs/src/admin/features/faq
  - wedocs/tests/test-faq-rest-routes.php
  - wedocs/tests/test-faq-rest-roles.php
  - wedocs/tests/test-faq-rest-parity.php
trade_off: "Short answers are written fast in one screen, at the cost that a question has no page of its own."
risk: "Deleting a group without a look at the questions in it deletes answers for good."
last_verified: 2026-12-30
---

# FAQ are questions in groups that a page shows with one shortcode or block

Status: Accepted (retroactive: documents existing code)

## Summary

FAQ are short questions with an answer, sorted into groups. The owner writes them in the weDocs admin and shows them with `[wedocs_faq]` or the block "FAQ". A group can be switched off, copied and moved.

## Context

An article is too much for a question like "Can I pay later?". 2.6.6 had the same groups, questions and shortcode. The screen for them was made anew in 3.0.0.

## Rule

- **[Free]** A question is a post of the type `wedocs_faq`, a group a term of `wedocs_faq_group`. Neither has a page of its own: `free:includes/Post_Types.php::register_faq_post_type()`.
- **[Free]** Everything in the screen needs `edit_docs`. A new question also needs the right to publish. Each question and group is asked for its own right.
- **[Free]** A new question is published at once, at the end of its group: `free:includes/Services/Faqs.php::create()`. Question and answer have to be filled in.
- **[Free]** An answer can hold what an article can hold, without scripts, forms and frames: `::clean()`. The page shows it with the blocks and embeds of WordPress.
- **[Free]** A question can stand in several groups, and it can be open when the page loads.
- **[Free]** Deleting a question deletes it for good. Deleting a group deletes the questions that are in no other group: `::delete_group()`.
- **[Free]** A copy of a group is called "... (Copy)" and holds copies of its questions. A scheduled question becomes a draft in the copy: `::duplicate_group()`.
- **[Free]** A group has a name of up to 200 letters, which no other group has, and can have a picture from the media library.
- **[Free]** The shortcode takes `group` (slugs with commas, empty for all), `limit` (-1 for all), `orderby` (`menu_order`) and `order` (`ASC`): `free:includes/Shortcode.php::wedocs_faq()`.
- **[Free]** Groups that are switched off, and groups without a published question, are left out. With nothing to show there is not even a heading.
- **[Free]** The block "FAQ" draws the same and tells its owner when it is empty.
- **[Free]** The questions open and close without JavaScript.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.show_faq` | Settings, General | `off` | FAQ below the docs on the docs home |

## Worked example

The group "Billing" (slug `billing`) has three questions, one of them a draft. `[wedocs_faq group="billing" limit="1"]` shows the heading "Frequently Asked Questions", the name of the group and its first published question. After the group is switched off the shortcode prints nothing.

## Edge cases

- The shortcode inside an answer is not drawn again.
- A question in Trash, which WordPress itself can put there, is not part of the FAQ.
- Without a file for it from the theme, weDocs draws the list. A theme can bring `shortcode-faq.php` in its folder `wedocs`.
- The search of the docs does not look into FAQ.

## Why

The post type gives the answers the editor, revisions and rights of WordPress. Leaving out a page for each question keeps thin pages out of search engines.

## Consequences and risks

- A deleted question cannot be brought back in weDocs. The screen asks before.
- The order of groups is stored in the group, the order of questions in the question. A question in two groups has one place number for both.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do go through `Faqs`, which cleans the answer for everybody.
- Do keep `[wedocs_faq]` working without parameters.
- Do not give a question an address.

## Related

ADR 0026, ADR 0028, ADR 0030, ADR 0045; [engagement](reference/engagement.md), [REST routes](reference/rest-routes.md), [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
