=== Kettle & Ledger Data Complaints Desk ===
Contributors: kettleandledger
Tags: data protection, complaints, uk gdpr, privacy, ico
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A data protection complaints form, a private log with the 30-day date worked out, and privacy notice wording. For the UK rule of 19 June 2026.

== Description ==

Since 19 June 2026, UK organisations must give people a way to complain **directly to them** about how their personal information is used (section 164A of the Data Protection Act 2018). The ICO says there are no exemptions. You must:

* give people a way to complain to you, such as a form
* acknowledge each complaint within 30 days
* look into it, keep the person informed, and tell them the outcome without undue delay
* say in your privacy notice that people can complain to you, as well as to the ICO

This plugin covers the practical side of that on your own site.

= What it does =

* **A complaints form**, as a block or the `[data_complaints_form]` shortcode. It works without JavaScript, and mistakes don't lose what the person typed.
* **An acknowledgement email**, sent straight away if you leave that switched on. You can read the wording before you use it.
* **A private log** in your dashboard. Each complaint shows the last day to acknowledge it. Add ones that arrive by phone, email, letter or in person: they count too.
* **Reminder emails** 14, 7, 3 and 1 days before day 30, on the day, and the day after, if a complaint has not been acknowledged. Complaints you have acknowledged but not closed get a nudge every 30 days.
* **A dated history** of notes, dates and the outcome, which you can download as a CSV file.
* **Privacy notice wording** with your business name and form address filled in. It also appears in the WordPress privacy policy guide.
* **Export and erase**: complaints are included in the WordPress tools for exporting and erasing personal data.

= How the 30 days are counted =

The ICO counts from the day after the complaint arrives. If day 30 is a weekend or public holiday, the ICO gives you until the next working day. The plugin always shows the plain day-30 date, so it never shows a later date than the ICO allows.

= Privacy =

Complaints are stored in your own WordPress database and can be seen only by administrators. The plugin makes no requests to other servers, sets no cookies and collects no statistics. Emails go out through your site's normal email. To limit abuse, scrambled versions of the sender's internet address are kept for one hour.

= Please read before using =

* This is a tool with general wording. **It is not legal advice**, and installing it does not by itself make you compliant: someone still has to look into complaints and answer them.
* Reminders and acknowledgements depend on your site being able to send email. Send yourself a test complaint first.
* Reminders run on WordPress's own scheduler, which needs visits to your site to run on time.
* The legal points were checked against legislation.gov.uk and ico.org.uk on 23 December 2026.

This plugin was made with AI assistance.

== Installation ==

1. Install and activate the plugin.
2. Go to Data complaints > Set up, and check your business name and email address.
3. Press "Make the page", look the draft over, and publish it.
4. Copy the wording into your privacy notice.
5. Send yourself a test complaint, check the emails arrive, then delete it.

== Frequently Asked Questions ==

= Does this apply to very small businesses? =

The ICO says every organisation the rule covers must have a process for data protection complaints, with no exemptions. You don't have to use a form or this plugin: an email address or phone number can be enough if you can handle what arrives.

= Is a complaint the same as a request for a copy of someone's data? =

No. A request for a copy (a subject access request) has its own rules and time limit. If a message contains both, deal with both.

= What happens to complaints if I delete the plugin? =

Your settings are removed. Complaint records stay in the database in case you need them, and appear again if you reinstall. To remove them, delete each one from the log first.

= Can people who are not administrators see complaints? =

No. Only users who can manage the site's settings.

= Is any part of it paid? =

No. Everything in this plugin is free, with nothing locked.

== Changelog ==

= 1.0.1 =
* Reminders are no longer lost if the daily check misses a day or an email can't be sent: the next check sends them.
* A complaint added late, with fewer than 14 days left, now gets a reminder at the next check.
* On sites behind a proxy or a service such as Cloudflare, visitors no longer share one limit of five complaints an hour.

= 1.0.0 =
* First version.
