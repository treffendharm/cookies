# Treffend Cookies

WordPress-plugin voor een cookiebanner met Google Consent Mode v2. Instellingen staan onder **Instellingen > Cookie Options** (ACF).

## Installeren

1. Download `cookies.zip` bij de [laatste release](https://github.com/treffendharm/cookies/releases/latest).
2. WordPress: **Plugins > Nieuwe plugin > Plugin uploaden** en activeer.

Vanaf versie 3.1.0 werkt de plugin zichzelf bij via GitHub Releases. Sites met een oudere versie moeten **eenmalig handmatig** naar 3.1.0 (of nieuwer) worden geüpdatet: upload de zip en kies *Vervang huidige door geüploade*. Daarna komen updates vanzelf binnen bij **Dashboard > Updates**, net als bij andere plugins (inclusief automatische updates als je die aanzet).

## Embeds blokkeren

Optioneel, standaard uit: **Cookie Options > Embeds**. Iframes van YouTube, Vimeo en Google Maps laden dan pas na toestemming. Tot die tijd staat er een melding met de knop *Accepteren en laden*; die zet alleen de categorie van die dienst aan (standaard Marketing, per dienst instelbaar).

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

### Wat niet in de zip komt

Alles in `.distignore`: `src/`, `node_modules`, `package*.json`, `.env*`, `.github` en deze README.

## Development

```bash
npm install
npm run dev
```

Kopieer `.env.example` naar `.env` en zet `DEV_HOST` op je lokale site.

Updates komen via [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (`vendor/plugin-update-checker`).
