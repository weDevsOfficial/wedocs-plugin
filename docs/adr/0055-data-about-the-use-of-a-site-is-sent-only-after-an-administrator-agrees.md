---
id: wedocs-adr-0055
title: "Data about the use of a site is sent only after an administrator agrees"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [privacy]
related: [wedocs-adr-0041, wedocs-adr-0052, wedocs-adr-0057, wedocs-adr-0064]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Appsero/Client.php
  - wedocs/includes/Appsero/Insights.php
  - wedocs/includes/Appsero/License.php
  - wedocs/includes/Admin.php
trade_off: "The makers learn which versions and languages matter from sites that agree, at the cost of a question after the installation."
risk: "Sending anything before the answer would break the rules of the plugin directory and the trust of the owner."
last_verified: 2026-12-30
---

# Data about the use of a site is sent only after an administrator agrees

Status: Accepted (retroactive: documents existing code)

## Summary

After the installation a notice asks administrators whether weDocs may collect data about the site. Nothing is collected before "Allow". The answer can be changed. When the plugin is switched off, a window asks why, and sending the answer is a choice.

## Context

weDocs uses the library Appsero for this. The library is part of the plugin and is used by many plugins. 2.6.6 did the same.

## Rule

- **[Free]** The library is started in `free:includes/Admin.php::init_appsero()`.
- **[Free]** The notice is for people with `manage_options`. It lists what would be sent.
- **[Free]** After "Allow" the data go out at once and then once a week at most, with a weekly task of WordPress: `free:includes/Appsero/Insights.php::send_tracking_data()`.
- **[Free]** What is sent: address and name of the site, the email address of the site, the name of the first administrator, versions of PHP, MySQL, the server and WordPress, some settings of PHP and WordPress such as the memory limit, the time zone and the debug mode, theme, language, number of users for each role, number of active and inactive plugins, the address of the server and the version of weDocs: `::get_tracking_data()`. The library asks the service icanhazip.com for the address of the server.
- **[Free]** No doc, no search, no vote and no reader is part of it.
- **[Free]** "No thanks" sends one message that somebody said no: `::send_tracking_skipped_request()`. It holds the number of the plugin and whether somebody had said no before. Like every message of the library it carries a hash of the address of the site: `free:includes/Appsero/Client.php::send_request()`.
- **[Free]** On the list of plugins, "Deactivate" opens a window that asks for the reason. "Submit & Deactivate" sends the reason together with the data above: `free:includes/Appsero/Insights.php::uninstall_reason_submission()`. "Skip & Deactivate" switches the plugin off without sending.
- **[Free]** The library also has a part for licences, `free:includes/Appsero/License.php`. The free plugin does not start it. It needs no licence and asks no server for one.
- **[Free]** Switching the plugin off stops the weekly task. When it is switched on again, an owner who had not agreed is asked again: `free:includes/Appsero/Insights.php::deactivation_cleanup()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

An owner installs weDocs and sees the notice. The owner reads the list and chooses "No thanks". One message that somebody said no goes out, and the notice is gone. A month later the owner switches the plugin off and chooses "Skip & Deactivate". Nothing is sent.

## Edge cases

- As long as no administrator answers the notice, nothing is sent.
- A copy of a site on another address sends its own address when the original agreed. The owner can say no in the copy.
- A server that cannot reach the internet loses the message. The plugin works on.
- The reason for switching off can hold free text. Whatever the owner types there is sent.

## Why

Knowing the versions in use decides which PHP and WordPress versions can be dropped. Asking first is what the plugin directory asks for, and what an owner expects.

## Consequences and risks

- An owner in the European Union should name the data in the privacy records when they agree.
- The reason window sends the data of the site even when the owner had said no to the weekly data. The window needs a click on "Submit & Deactivate" for that.

## Recommendations

Tell owners in the documentation that "Submit & Deactivate" sends more than the reason.

## Known gaps

None found while verifying.

## Rules for agents

- Do keep the library as it is and update it as a whole.
- Do not add a value about docs or readers to the data.
- Do not send anything from another place in the plugin without a record of its own, see ADR 0064.

## Related

ADR 0041, ADR 0052, ADR 0057, ADR 0064; [engagement](reference/engagement.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
