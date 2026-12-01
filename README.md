# Treffend Cookies

WordPress-plugin voor een cookiebanner met Google Consent Mode v2. Instellingen staan onder **Instellingen > Cookie Options** (ACF).

## Installeren

1. Download `cookies.zip` bij de [laatste release](https://github.com/treffendharm/cookies/releases/latest).
2. WordPress: **Plugins > Nieuwe plugin > Plugin uploaden** en activeer.

Vanaf versie 3.1.0 werkt de plugin zichzelf bij via GitHub Releases. Sites met een oudere versie moeten **eenmalig handmatig** naar 3.1.0 (of nieuwer) worden geüpdatet: upload de zip en kies *Vervang huidige door geüploade*. Daarna komen updates vanzelf binnen bij **Dashboard > Updates**, net als bij andere plugins (inclusief automatische updates als je die aanzet).

## Een update uitbrengen

1. Pas de code aan. Gewijzigde JS of SCSS? Draai eerst `npm run build` en commit `dist/` en `style.css` mee.
2. Verhoog het versienummer op drie plekken (alle drie gelijk):
   - `Version:` in de header van `treffendCookies.php`
   - `TREFFENDCOOKIE_PLUGIN_VERSION` in `treffendCookies.php`
   - `Stable tag:` in `readme.txt`
3. Zet bovenaan bij `== Changelog ==` in `readme.txt` wat er veranderd is. Dit ziet de klant bij *Details bekijken*.
4. Commit en push naar `main`.
5. Tag en push:

   ```bash
   git tag v3.1.1 && git push origin v3.1.1
   ```

De GitHub Action (**Actions > Release**) controleert of de tag gelijk is aan de versie, bouwt `cookies.zip` zonder dev-bestanden en zet die bij de release. Binnen een paar uur zien sites de update; direct testen kan via **Dashboard > Updates > Opnieuw controleren**.

Mislukt de Action op *Check version*? Dan klopt een van de drie versienummers niet met de tag. Verwijder de tag, fix de versie en tag opnieuw.

### Wat niet in de zip komt

Alles in `.distignore`: `src/`, `node_modules`, `package*.json`, `.env*`, `.github` en deze README.

## Development

```bash
npm install
npm run dev
```

Kopieer `.env.example` naar `.env` en zet `DEV_HOST` op je lokale site.

Updates komen via [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (`vendor/plugin-update-checker`).
