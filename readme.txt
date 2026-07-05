=== WS Flow Mailer ===
Contributors: ecomscene
Tags: woocommerce, email, automation, abandoned cart, amazon ses
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce e-mail automation flows (abandoned cart, order follow-up) via Amazon SES — later uitbreidbaar naar Brevo/Resend.

== Description ==

WS Flow Mailer verstuurt transactionele e-mail flows voor WooCommerce:

* Abandoned cart herinneringen
* Order follow-up (review-verzoek, cross-sell)
* Versleutelde credential-opslag (AES-256, afgeleid van WordPress salts)
* Amazon SES via directe API-koppeling (SigV4) — geen zware SDK
* Test verbinding-knop die een testmail naar het admin-adres stuurt
* HPOS-compatibel

Deze versie (0.1.0) bevat de kern: instellingen, credential-opslag en de SES-provider. De flow-engine en flow-builder volgen in de volgende versies.

== Changelog ==

= 0.1.0 =
* Eerste versie: plugin bootstrap, database tabellen, versleutelde credentials, Amazon SES provider met testverbinding, GitHub self-updater.
