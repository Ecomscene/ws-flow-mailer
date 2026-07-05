=== WS Flow Mailer ===
Contributors: ecomscene
Tags: woocommerce, email, automation, abandoned cart, amazon ses
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce e-mail automation flows (abandoned cart, order follow-up) via Amazon SES — later uitbreidbaar naar Brevo/Resend.

== Description ==

WS Flow Mailer verstuurt transactionele e-mail flows voor WooCommerce:

* Abandoned cart herinneringen (cart tracking + periodieke check via Action Scheduler)
* Order follow-up flows (review-verzoek, cross-sell) met meerdere stappen en wachttijden
* Flow builder, template-editor met merge tags, preview en testmail
* Suppressielijst: bounces, klachten (via Amazon SNS webhook) en afmeldingen worden nooit meer gemaild
* Unsubscribe-link met niet-raadbare HMAC-tokens in elke mail
* Identity stitching (opt-in, consent-verplicht) om gasten met bekend e-mailadres te herkennen
* Versleutelde credential-opslag (AES-256, afgeleid van WordPress salts)
* Amazon SES via directe API-koppeling (SigV4) — geen zware SDK
* HPOS-compatibel, idempotente queue (geen dubbele verzending)

== Changelog ==

= 0.2.0 =
* Flow engine: abandoned cart + order completed triggers, idempotente queue processor met retry/backoff via Action Scheduler.
* Template engine met merge tags, drie meegeleverde default templates.
* Suppressielijst + Amazon SNS webhook voor bounce/complaint-afhandeling (met signature-verificatie).
* Unsubscribe-endpoint met HMAC-tokens.
* Identity stitching (opt-in, marketing-consent vereist; Complianz/CookieYes-integratie).
* Volledige admin UI: dashboard met statistieken, flows-lijst met toggle, stappen-builder, template-editor met cheatsheet/preview/testmail, suppressiebeheer en SNS-uitleg.

= 0.1.0 =
* Eerste versie: plugin bootstrap, database tabellen, versleutelde credentials, Amazon SES provider met testverbinding, GitHub self-updater.
