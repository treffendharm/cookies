# Treffend Cookies

WordPress-plugin voor een cookiebanner met Google Consent Mode v2. Instellingen staan onder **Instellingen > Cookies**. ACF is niet meer nodig.

## Installeren

1. Download `cookies.zip` bij de [laatste release](https://github.com/treffendharm/cookies/releases/latest).
2. WordPress: **Plugins > Nieuwe plugin > Plugin uploaden** en activeer.

Vanaf versie 3.1.0 werkt de plugin zichzelf bij via GitHub Releases. Sites met een oudere versie moeten **eenmalig handmatig** naar 3.1.0 (of nieuwer) worden geüpdatet: upload de zip en kies *Vervang huidige door geüploade*. Daarna komen updates vanzelf binnen bij **Dashboard > Updates**, net als bij andere plugins (inclusief automatische updates als je die aanzet).

## Toestemming en AVG

- **Consent Mode v2**: alles staat op *denied* vóór de eerste tag (`wp_head` prioriteit 1); alleen noodzakelijke opslag is *granted*.
- **Eén codeveld** (tab Scripts en cookies): plak al je scripts op één plek. Bekende trackers (Meta Pixel, TikTok, LinkedIn, Pinterest, Bing, Snapchat, X, HubSpot, Leadinfo, Hotjar, Clarity, Matomo) houdt de plugin vanzelf tegen tot er toestemming is, ook als ze uit het thema of een andere plugin komen (`type="text/plain"` + `data-cookie-category`). Google-tags lopen via Consent Mode, of worden ook tegengehouden met *Google-tags ook tegenhouden*. Per gevonden script is de categorie aan te passen; onbekende externe scripts worden getoond maar niet geblokkeerd tot je een categorie kiest. Lijst uitbreiden: `includes/known.php` of filter `treffend_cookie_known`. Nooit blokkeren: `data-cookie-allow`.
- **Cookie-scan**: knop in de instellingen laadt een paar pagina's met alles geaccepteerd en deelt de gevonden cookies in (bekende lijst; onbekend = zelf kiezen). `[treffend_cookie_tabel]` toont ze per categorie op je cookiebeleid-pagina. Intrekken ruimt ook de gescande cookies op.
- **Code per categorie** (Geavanceerd): voor scripts die de plugin niet herkent. Wordt een categorie ingetrokken terwijl code al draait, dan herlaadt de pagina.
- **GTM**: bij elke pagina met toestemming en bij elke wijziging komt er een dataLayer-event `treffend_consent` met `consent_action` (`load`/`update`) en `consent_analytics`, `consent_marketing`, `consent_preferences` (`granted`/`denied`).
- **Verlopen** (tab Toestemming): na 12 maanden vraagt de banner opnieuw. Verhoog de *consentversie* als je nieuwe tools toevoegt, dan kiest iedereen opnieuw.
- **Intrekken** ruimt first-party cookies van die categorie op (`_ga`, `_gcl`, `_fbp`, `_hj` enz.). Aanvullen kan met de filter `treffend_cookie_js_config`.
- **Consent-log** (standaard aan): per keuze een SHA-256-hash van een willekeurig toestemmings-ID, de keuze, de versie en het tijdstip. Geen IP of user agent. Na 24 maanden automatisch weg. Bekijken en zoeken op ID onder **Instellingen > Cookies > Toestemming**; de bezoeker ziet zijn ID in de cookie-instellingen.
- **Link naar instellingen**: `[treffend_cookie_settings_link]`, `treffend_cookie_settings_link()`, een menulink naar `#cookie-settings` of een element met `data-cookie-settings`.

## Zo zet je een standaard site goed neer

1. Installeer de plugin en open **Instellingen > Cookies**. De tab *Overzicht* laat zien wat nog ontbreekt.
2. **Banner**: vul de links naar privacyverklaring en cookiebeleid in. Pas de tekst aan als de site meer doet dan analytics en marketing.
3. **Scripts en cookies**: plak de Google Tag Manager-code (of losse scripts) in *Je code*. Laat *Trackers automatisch tegenhouden* aan.
4. **Embeds**: staan er YouTube-, Vimeo- of Maps-embeds op de site, zet blokkeren aan.
5. Klik **Scan de site** en kies een categorie voor cookies die niet herkend zijn.
6. Zet `[treffend_cookie_tabel]` op de cookiebeleid-pagina.
7. Nieuwe tool toegevoegd? Scan opnieuw en verhoog de consentversie (*Toestemming*).

### Google Tag Manager

- **De plugin is de enige bron van Consent Mode.** Zet in GTM géén consent-default-tag of CMP-template (Cookiebot, CookieYes, enz.): twee bronnen kunnen elkaar overschrijven. De scan waarschuwt als er meer dan één `consent default` is.
- Google-tags (GA4, Google Ads, Floodlight) volgen Consent Mode vanzelf.
- Bekende trackers die GTM toevoegt (Meta Pixel, TikTok, LinkedIn, Hotjar, enz.) houdt de plugin in de browser tegen tot er toestemming is, ook als ze in een Custom HTML-tag of template zitten.
- Voor andere tags: zet in GTM bij de tag *Toestemmingsinstellingen > Extra toestemming vereist* op `ad_storage` (marketing) of `analytics_storage` (analytics), of laat de tag afgaan op het custom event `treffend_consent` met een voorwaarde op `consent_marketing` / `consent_analytics` = `granted`.

## Embeds blokkeren

Optioneel, standaard uit: **Instellingen > Cookies > Embeds**. Iframes van YouTube, Vimeo en Google Maps laden dan pas na toestemming. Tot die tijd staat er een melding met de knop *Accepteren en laden*; die zet alleen de categorie van die dienst aan (standaard Marketing, per dienst instelbaar).

- Werkt op de hele pagina-output (content, blocks, ACF-velden, thema).
- Een iframe nooit blokkeren: geef hem `data-cookie-allow`.
- Eigen diensten toevoegen: filter `treffend_cookie_embed_services`.
- Optie *youtube-nocookie.com* zet YouTube-embeds om naar het privacyvriendelijkere domein.

## Een update uitbrengen

1. Pas de code aan. Gewijzigde JS of SCSS? Draai eerst `npm run build` en commit `dist/` en `style.css` mee.
2. Commit en push naar `main`.
3. Tag met een korte omschrijving en push:

   ```bash
   git tag -a v3.1.2 -m "Wat er veranderd is" && git push origin v3.1.2
   ```

   Meerdere regels? Zet elke wijziging op een eigen regel in de tagtekst (`git tag -a v3.1.2` zonder `-m` opent je editor).

Dat is alles. De GitHub Action (**Actions > Release**):
- zet het versienummer uit de tag in `treffendCookies.php` en `readme.txt`,
- zet de tagtekst als changelog in `readme.txt` (dit ziet de klant bij *Details bekijken*),
- commit dat als "Versie x.y.z" op `main`,
- bouwt `cookies.zip` zonder dev-bestanden en zet die bij de release.

Doe daarna even `git pull`, want de Action heeft een commit op `main` gezet.

Sites zien de update binnen een paar uur. Direct testen kan via **Dashboard > Updates > Opnieuw controleren**.

### Cookie-database verversen

De scan herkent cookies met een eigen lijst (`includes/known.php`) en daarna de [Open Cookie Database](https://github.com/jkwakman/Open-Cookie-Database) (Apache 2.0, ruim 2.000 cookies), gebundeld in `data/`. Ververs hem voor een release:

```bash
npm run update:cookies
```

### Wat niet in de zip komt

Alles in `.distignore`: `src/`, `bin/`, `node_modules`, `package*.json`, `.env*`, `.github` en deze README. De npm-pakketten zijn alleen bouwgereedschap; Dependabot-meldingen daarover raken de plugin op sites niet.

## Development

```bash
npm install
npm run dev        # banner (src/js, src/scss)
npm run dev:admin  # instellingenpagina (src/admin, React met @wordpress/components)
```

`npm run build` bouwt beide. De velden van de instellingenpagina staan op één plek: `Treffend_Cookies_Admin::sections()`. Waarden worden opgeslagen als `options_treffend_cookie-{naam}`, dezelfde rijen als de oude ACF-pagina, dus bestaande sites houden hun instellingen.

Kopieer `.env.example` naar `.env` en zet `DEV_HOST` op je lokale site.

Updates komen via [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (`vendor/plugin-update-checker`).
