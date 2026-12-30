---
id: wedocs-adr-0042
title: "A message from a reader goes by mail to the owner and never to an address from the request"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [feedback, mail]
related: [wedocs-adr-0040, wedocs-adr-0049, wedocs-adr-0058]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/FeedbackMail.php
  - wedocs/includes/REST/FeedbackController.php
  - wedocs/includes/Ajax.php
  - wedocs/includes/Stores/FeedbackStore.php
  - wedocs/includes/Settings/SettingsFields.php
  - wedocs/templates/content-modal.php
  - wedocs/src/frontend/dialogs/Help.tsx
  - wedocs/src/blocks/HelpfulModal
  - wedocs/includes/Elementor/Widgets/NeedHelp.php
  - wedocs/tests/test-engagement-rest-routes.php
  - wedocs/tests/test-engagement-elementor.php
trade_off: "Readers reach a person with one form, at the cost that the site has to be able to send mail."
risk: "A recipient that comes with the request would turn the form into a way to send mail to anybody."
last_verified: 2026-12-30
---

# A message from a reader goes by mail to the owner and never to an address from the request

Status: Accepted

## Summary

"Still stuck? How can we help?" opens a form with name, address, subject and message. weDocs sends it by mail to the address in the settings. The owner answers the reader directly.

## Context

The form exists since the first versions. The rule about the recipient, the limit and the message when a mail could not be sent hold for every way the form is sent, also from the widget of Elementor.

## Rule

- **[Free]** The recipient is `general.email_to`. Several addresses stand with a comma between them. Empty means the address of the site's administrator: `free:includes/Stores/FeedbackStore.php::mail_recipient()`. The filter `wedocs_email_feedback_to` can change it.
- **[Free]** Subject and message have to be filled in. A visitor needs a valid address, too: `free:includes/Services/FeedbackMail.php::send()`. The form on the page asks a visitor for a name as well. Over the route a missing value has the status 400: `free:includes/REST/FeedbackController.php::send_mail()`.
- **[Free]** For a user who is logged in the address is always that of the account.
- **[Free]** One address may send 5 mails in an hour with each form: `free:includes/Services/FeedbackMail.php::MAILS_PER_HOUR`. After that the message is refused, over the route with the status 429.
- **[Free]** The mail is plain text: name and address of the reader, the address of the connection, the message, a link to the doc and a link to edit it. "Reply" goes to the reader: `::mail_feedback()`.
- **[Free]** The sender is `wordpress@` and the domain of the site, with the name of the reader.
- **[Free]** Filters for the rest of the mail: `wedocs_email_feedback_subject`, `wedocs_email_feedback_body` and `wedocs_email_feedback_headers`.
- **[Free]** When the site cannot send the mail, the reader sees "Your message could not be sent. Please try again later.".
- **[Free]** The widget "Need More Help" of Elementor sends to the address that is saved in the widget, else to the administrator: `::help_recipient()`, filter `wedocs_need_help_recipient`. Only the message has to be filled in. With the Pro version of Elementor it can also file the message there.
- **[Free]** weDocs itself stores no message.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.email` | Settings, General | `on` | The link and the form on the page of a doc |
| `general.email_to` | Settings, General | empty | Who gets the mail |

## Worked example

A visitor writes from the article "Refunds" with the subject "Which bank?". The owner gets a mail "[My shop] New Doc Feedback: "Which bank?"" with the message and both links, and answers with "Reply". The sixth message of this visitor within the hour is refused.

## Edge cases

- An address in the settings that is not valid is refused when the settings are saved.
- A user cannot send with another address than that of the account.
- Line breaks in the name or the subject are taken out, so a mail has only the headers that weDocs writes.
- A doc that the reader may not read cannot be the subject of a message.
- The block with the form can also stand on a public page that is no doc. The mail then names that page.

## Why

A mail reaches the owner without another screen to look at. Reading the recipient from what is saved keeps the form useful for one thing only.

## Consequences and risks

- On a host without a working mail setup nothing arrives, and the reader sees the error. The owner does not, so the form should be tried once.
- The mail holds the address of the connection of the reader. An owner who does not want that changes the text with the filter.

## Recommendations

None for 3.0.0.

## Known gaps

The block "Need more help" shows its form even when `general.email` is off. The owner takes the block out of the template.

## Rules for agents

- Do send through `FeedbackMail`, with a recipient that is stored on the site.
- Do answer an error when the mail was not sent.
- Do not add a field for the recipient to a request.

## Related

ADR 0040, ADR 0049, ADR 0058; [engagement](reference/engagement.md), [REST routes](reference/rest-routes.md), [settings](reference/settings.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
