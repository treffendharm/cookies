=== Treffend Cookies ===
Contributors: treffendharm
Tags: cookies, cookie banner, consent mode, gdpr
Requires at least: 6.6
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 3.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookiebanner voor WordPress met Google Consent Mode v2.

== Description ==

Voegt een cookiebanner en een instellingenvenster toe aan je WordPress-site. Werkt met Google Consent Mode v2. Teksten, links en knopklassen stel je in via Instellingen > Cookie Options (ACF).

Updates komen automatisch binnen via GitHub Releases van treffendharm/cookies.

== Credits ==

Cookie-herkenning in de scan gebruikt de Open Cookie Database (https://github.com/jkwakman/Open-Cookie-Database), Apache License 2.0. Zie data/open-cookie-database-LICENSE.txt.

== Changelog ==

= 3.1.1 =
* Releaseproces vereenvoudigd: versie en changelog komen uit de tag
* Build-tooling bijgewerkt (beveiligingsupdates, niet in de plugin zelf)

= 3.1.0 =
* Automatische updates via GitHub Releases.
* Plugin-header uitgebreid met Requires at least, Requires PHP en Update URI.
* Pluginmap wordt niet meer hardcoded als `cookies` verwacht.

= 3.0.5 =
* Standaardteksten als een optie leeg is.
* Knopklassen instelbaar (primair en secundair), standaard `.btn` uit het thema.
* Opties en teksten in banner en modal worden ge-escaped.
