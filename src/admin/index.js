/**
 * Settings page: Instellingen > Cookies.
 * In the style of WordPress' Connectors screen: a white stage with rounded item cards.
 * Renders the sections and fields defined in PHP (Treffend_Cookies_Admin::sections)
 * and saves them via REST.
 */
import { createRoot, useState, useEffect, useCallback } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import {
    Button,
    Notice,
    SelectControl,
    Snackbar,
    TabPanel,
    TextControl,
    TextareaControl,
    ToggleControl,
} from '@wordpress/components';
import {
    Icon,
    check,
    caution as warningIcon,
    brush,
    calendar,
    category,
    code,
    comment,
    layout,
    link,
    lock,
    search,
    settings as settingsIcon,
    shield,
    tool,
    video,
} from '@wordpress/icons';

import './index.scss';

const settings = window.treffendCookiesSettings;
const icons = { brush, calendar, category, code, comment, layout, link, lock, search, settings: settingsIcon, shield, tool, video };
const categoryOptions = (options) => Object.entries(options).map(([value, label]) => ({ value, label }));

/**
 * One field, by type
 */
function Field({ field, value, onChange }) {
    const common = {
        label: field.label,
        help: field.help,
        __nextHasNoMarginBottom: true,
    };

    switch (field.type) {
        case 'map':
            return null;

        case 'toggle':
            return <ToggleControl {...common} checked={!!value} onChange={onChange} />;

        case 'select':
            return <SelectControl {...common} __next40pxDefaultSize value={value} options={categoryOptions(field.options)} onChange={onChange} />;

        case 'textarea':
            return <TextareaControl {...common} rows={3} placeholder={field.placeholder} value={value} onChange={onChange} />;

        case 'code':
            return (
                <TextareaControl
                    {...common}
                    className="code"
                    rows={4}
                    spellCheck={false}
                    placeholder="<script>…</script>"
                    disabled={!settings.canEditCode}
                    help={settings.canEditCode ? field.help : 'Alleen gebruikers die HTML mogen plaatsen kunnen code aanpassen.'}
                    value={value}
                    onChange={onChange}
                />
            );

        case 'link':
            return (
                <fieldset className="link">
                    <legend>{field.label}</legend>
                    <TextControl __nextHasNoMarginBottom __next40pxDefaultSize type="url" label="URL" placeholder="https://" value={value.url} onChange={(url) => onChange({ ...value, url })} />
                    <TextControl __nextHasNoMarginBottom __next40pxDefaultSize label="Linktekst" placeholder={field.placeholder} value={value.title} onChange={(title) => onChange({ ...value, title })} />
                </fieldset>
            );

        case 'number':
            return <TextControl {...common} __next40pxDefaultSize type="number" min={1} placeholder={field.placeholder} value={value} onChange={onChange} />;

        default:
            return <TextControl {...common} __next40pxDefaultSize placeholder={field.placeholder} value={value} onChange={onChange} />;
    }
}

/**
 * Fields of a card. Fields marked `inline` sit next to each other.
 */
function Fields({ fields, values, setValue }) {
    const groups = [];

    fields.filter((field) => field.type !== 'map').forEach((field) => {
        const last = groups[groups.length - 1];
        if (field.inline && last && last.inline) {
            last.fields.push(field);
        } else {
            groups.push({ inline: !!field.inline, fields: [field] });
        }
    });

    return groups.map((group, index) => (
        <div key={index} className={group.inline ? 'row' : undefined}>
            {group.fields.map((field) => (
                <Field key={field.name} field={field} value={values[field.name]} onChange={(value) => setValue(field.name, value)} />
            ))}
        </div>
    ));
}

/**
 * Category select for one item in a map field (scripts, cookies)
 */
function MapSelect({ name, itemKey, fallback, options, values, setValue, label }) {
    const map = values[name] || {};

    return (
        <SelectControl
            __nextHasNoMarginBottom
            __next40pxDefaultSize
            hideLabelFromVision
            label={label}
            value={map[itemKey] || fallback}
            options={categoryOptions(options)}
            onChange={(category) => setValue(name, { ...map, [itemKey]: category })}
        />
    );
}

/**
 * Found trackers and external scripts, with a category per item
 */
function Detected({ values, setValue, detected }) {
    if (!detected.length) {
        return <p className="empty">Nog geen scripts gevonden. Ze verschijnen hier zodra iemand de site bezoekt, of na een cookie-scan.</p>;
    }

    return (
        <ul className="list">
            {detected.map((item) => (
                <li key={item.key}>
                    <div>
                        <strong>{item.label}</strong>
                        <span className="meta">
                            {item.unknown ? 'Extern script, niet herkend' : item.consentMode ? 'Google-tag, via Consent Mode' : 'Herkend als ' + settings.categories[item.category]}
                        </span>
                    </div>
                    <MapSelect
                        name="script_categories"
                        itemKey={item.key}
                        fallback={item.consentMode && !values.google_strict ? 'necessary' : item.category}
                        options={settings.categories}
                        values={values}
                        setValue={setValue}
                        label={'Categorie voor ' + item.label}
                    />
                </li>
            ))}
        </ul>
    );
}

/**
 * Load one page in a hidden iframe and collect its cookies and storage keys
 */
function scanPage(url, cookies, storage, storageBefore, found) {
    return new Promise((resolve) => {
        const frame = document.createElement('iframe');
        let done = false;

        const finish = () => {
            if (done) return;
            done = true;
            try {
                frame.contentDocument.cookie.split(';').forEach((part) => {
                    const name = part.split('=')[0].trim();
                    if (name) cookies.add(name);
                });
                Object.keys(frame.contentWindow.localStorage).forEach((key) => {
                    if (!storageBefore.includes(key)) storage.add(key);
                });
                // More than one Consent Mode default: something else (e.g. GTM) sets consent too
                const defaults = (frame.contentWindow.dataLayer || []).filter((item) => item && item[0] === 'consent' && item[1] === 'default');
                found.consentDefaults = Math.max(found.consentDefaults, defaults.length);
            } catch (e) {}
            frame.remove();
            resolve();
        };

        frame.className = 'scan-frame';
        frame.setAttribute('aria-hidden', 'true');
        frame.tabIndex = -1;
        frame.onload = () => setTimeout(finish, 4000);
        setTimeout(finish, 15000);
        frame.src = url;
        document.body.appendChild(frame);
    });
}

/**
 * Cookie scan: button, progress and the cookies found
 */
function Scan({ values, setValue, setDetected, notify }) {
    const [scan, setScan] = useState(settings.scan);
    const [progress, setProgress] = useState(null);
    const options = settings.sections.flatMap((section) => section.cards).find((card) => card.component === 'scan').fields[0].options;

    const run = async () => {
        try {
            const urls = await apiFetch({ path: '/treffend-cookies/v1/scan' });
            const cookies = new Set();
            const storage = new Set();
            const storageBefore = Object.keys(window.localStorage);
            const found = { consentDefaults: 0 };

            for (let i = 0; i < urls.length; i++) {
                setProgress({ page: i + 1, total: urls.length });
                await scanPage(urls[i], cookies, storage, storageBefore, found);
            }

            const response = await apiFetch({
                path: '/treffend-cookies/v1/scan',
                method: 'POST',
                data: { cookies: [...cookies], storage: [...storage, 'consentMode', 'consentTimestamp', 'consentVersion', 'consentId'], pages: urls.length, consentDefaults: found.consentDefaults },
            });

            setScan(response.scan);
            settings.scan = response.scan;
            setDetected(response.detected);
            notify({ status: 'success', text: 'Scan klaar: ' + response.scan.items.length + ' cookies gevonden.' });
        } catch (error) {
            notify({ status: 'error', text: error.message || 'De scan is niet gelukt.' });
        }
        setProgress(null);
    };

    const unknown = scan ? scan.items.filter((item) => !item.known).length : 0;

    return (
        <>
            <div className="scan-bar">
                <span className="meta">
                    {progress ? `Pagina ${progress.page} van ${progress.total} laden…` : scan ? `Laatste scan: ${scan.date}, ${scan.pages} pagina's` : 'Nog niet gescand.'}
                </span>
                <Button variant="secondary" size="compact" onClick={run} isBusy={!!progress} disabled={!!progress}>
                    {scan ? 'Opnieuw scannen' : 'Scan de site'}
                </Button>
            </div>

            {unknown > 0 && (
                <Notice status="warning" isDismissible={false}>
                    {unknown === 1 ? '1 cookie is' : unknown + ' cookies zijn'} niet herkend. Kies zelf de categorie; zoek de naam op als je twijfelt.
                </Notice>
            )}

            {scan && scan.items.length > 0 && (
                <ul className="list">
                    {scan.items.map((item) => (
                        <li key={item.type + item.name}>
                            <div>
                                <code>{item.name}</code>
                                {item.known ? (
                                    <span className="meta">{item.provider} · {item.purpose} · {item.duration}</span>
                                ) : (
                                    <span className="meta badge">Niet herkend</span>
                                )}
                            </div>
                            <MapSelect
                                name="cookie_categories"
                                itemKey={item.name}
                                fallback={item.category}
                                options={options}
                                values={values}
                                setValue={setValue}
                                label={'Categorie voor ' + item.name}
                            />
                        </li>
                    ))}
                </ul>
            )}

            {scan && (
                <p className="meta">
                    Zet <code>[treffend_cookie_tabel]</code> op je cookiebeleid-pagina voor een overzicht van deze cookies per categorie.
                    {' '}Herkenning: eigen lijst en de Open Cookie Database.
                </p>
            )}
        </>
    );
}

/**
 * Consent log: totals, search on consent ID, latest choices
 */
function Log() {
    const [data, setData] = useState(null);
    const [searchId, setSearchId] = useState('');

    const load = useCallback((id = '') => {
        apiFetch({ path: '/treffend-cookies/v1/log?search=' + encodeURIComponent(id) }).then(setData).catch(() => setData({ totals: {}, rows: [] }));
    }, []);

    useEffect(() => load(), [load]);

    if (!data) {
        return <p className="meta">Laden…</p>;
    }

    const mark = (value) => (value ? 'Ja' : 'Nee');

    return (
        <>
            <p className="meta">
                {data.totals.total || 0} keuzes · analytics {data.totals.analytics || 0} · marketing {data.totals.marketing || 0} · voorkeuren {data.totals.preferences || 0}
            </p>
            <form
                className="search"
                onSubmit={(event) => {
                    event.preventDefault();
                    load(searchId);
                }}
            >
                <TextControl
                    __nextHasNoMarginBottom
                    __next40pxDefaultSize
                    label="Zoek op toestemmings-ID"
                    help="De bezoeker vindt dit ID in de cookie-instellingen op de site."
                    value={searchId}
                    onChange={setSearchId}
                />
                <Button variant="secondary" type="submit" __next40pxDefaultSize>
                    Zoeken
                </Button>
            </form>
            {data.rows.length ? (
                <table className="log">
                    <thead>
                        <tr>
                            <th>Tijdstip</th>
                            <th>Analytics</th>
                            <th>Marketing</th>
                            <th>Voorkeuren</th>
                            <th>Versie</th>
                        </tr>
                    </thead>
                    <tbody>
                        {data.rows.map((row, index) => (
                            <tr key={index}>
                                <td>{row.created}</td>
                                <td>{mark(row.analytics)}</td>
                                <td>{mark(row.marketing)}</td>
                                <td>{mark(row.preferences)}</td>
                                <td>{row.version}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            ) : (
                <p className="empty">Nog geen keuzes gevonden.</p>
            )}
        </>
    );
}

/**
 * Checklist for a standard site: what is done, what still needs attention
 */
function Status({ values, detected, embedsFound }) {
    const scan = settings.scan;
    const unknownCookies = scan ? scan.items.filter((item) => !item.known && !(values.cookie_categories || {})[item.name]).length : 0;
    const unknownScripts = detected.filter((item) => item.unknown && !(values.script_categories || {})[item.key]).length;
    const hasGtm = detected.some((item) => item.key === 'google-tag-manager');

    const checks = [
        [!!values.privacy_link.url, 'Link naar de privacyverklaring staat in de banner.', 'Vul de link naar de privacyverklaring in (Banner).'],
        [!!values.cookie_policy_link.url, 'Link naar het cookiebeleid staat in de banner.', 'Vul de link naar het cookiebeleid in (Banner) en zet daar [treffend_cookie_tabel] op.'],
        [!!values.scripts_block, 'Bekende trackers worden tegengehouden tot er toestemming is.', 'Zet "Trackers automatisch tegenhouden" aan (Scripts en cookies).'],
        [!!scan, scan ? 'Cookie-scan gedaan op ' + scan.date + '.' : '', 'Doe een cookie-scan (Scripts en cookies), ook na het toevoegen van nieuwe tools.'],
        [!unknownCookies, 'Alle gevonden cookies hebben een categorie.', unknownCookies + ' cookie(s) niet herkend: kies een categorie (Scripts en cookies).'],
        [!unknownScripts, 'Alle externe scripts zijn ingedeeld.', unknownScripts + ' extern(e) script(s) niet herkend: kies een categorie of laat "Niet blokkeren" staan als het geen tracker is.'],
        [!embedsFound.length || !!values.embeds_block, embedsFound.length ? 'Video\'s en kaarten laden pas na toestemming.' : 'Geen video\'s of kaarten gevonden.', 'Er staan video\'s of kaarten op de site: zet blokkeren aan (Embeds).'],
        [!!values.log, 'Toestemming wordt gelogd als bewijs.', 'Zet "Toestemming loggen" aan (Toestemming).'],
        [!scan || scan.consentDefaults <= 1, 'Consent Mode wordt alleen door deze plugin ingesteld.', 'Consent Mode wordt ook ergens anders ingesteld, bijvoorbeeld in GTM. Haal dat daar weg: twee bronnen kunnen elkaar overschrijven.'],
    ];

    return (
        <>
            <ul className="status">
                {checks.map(([ok, good, todo], index) => (
                    <li key={index} className={ok ? 'is-ok' : 'is-todo'}>
                        <Icon icon={ok ? check : warningIcon} />
                        <span>{ok ? good : todo}</span>
                    </li>
                ))}
            </ul>
            {hasGtm && (
                <Notice status="info" isDismissible={false}>
                    Google Tag Manager gevonden. Google-tags daarin volgen Consent Mode vanzelf, en bekende trackers (zoals Meta Pixel) houdt de plugin ook binnen GTM tegen. Geef andere tags in GTM bij "Toestemmingsinstellingen" extra toestemming (ad_storage of analytics_storage), of laat ze afgaan op het event treffend_consent.
                </Notice>
            )}
        </>
    );
}

/**
 * One item card, like a connector: icon, title, description, action on the right.
 * With a toggle, the card opens when it is on; otherwise with "Aanpassen".
 */
function ItemCard({ card, values, setValue, extra }) {
    const [isOpen, setIsOpen] = useState(!!card.open);
    const hasToggle = !!card.toggle;
    const isOn = card.static || (hasToggle ? !!values[card.toggle.name] : isOpen);
    const hasBody = card.fields.some((field) => field.type !== 'map') || card.component;

    return (
        <div className="item">
            <div className="item-header">
                <span className="item-icon">
                    <Icon icon={icons[card.icon] || settingsIcon} />
                </span>
                <div className="item-text">
                    <h2>{card.title}</h2>
                    {card.description && <p>{card.description}</p>}
                </div>
                {card.static ? null : hasToggle ? (
                    <ToggleControl __nextHasNoMarginBottom label={<span className="screen-reader-text">{card.toggle.label}</span>} checked={isOn} onChange={(value) => setValue(card.toggle.name, value)} />
                ) : (
                    <Button variant="secondary" size="compact" aria-expanded={isOpen} onClick={() => setIsOpen(!isOpen)}>
                        {isOpen ? 'Sluiten' : 'Aanpassen'}
                    </Button>
                )}
            </div>
            {isOn && hasBody && (
                <div className="item-body">
                    <Fields fields={card.fields} values={values} setValue={setValue} />
                    {card.component && extra(card.component)}
                </div>
            )}
        </div>
    );
}

function SettingsPage() {
    const [values, setValues] = useState(settings.values);
    const [saved, setSaved] = useState(settings.values);
    const [detected, setDetected] = useState(settings.detected);
    const [isSaving, setIsSaving] = useState(false);
    const [message, setMessage] = useState(null);

    const isDirty = JSON.stringify(values) !== JSON.stringify(saved);

    const setValue = (name, value) => setValues((current) => ({ ...current, [name]: value }));

    const save = useCallback(() => {
        setIsSaving(true);
        apiFetch({ path: '/treffend-cookies/v1/settings', method: 'POST', data: values })
            .then((response) => {
                setValues(response.values);
                setSaved(response.values);
                setMessage({ status: 'success', text: 'Instellingen opgeslagen.' });
            })
            .catch((error) => setMessage({ status: 'error', text: error.message || 'Opslaan is niet gelukt.' }))
            .finally(() => setIsSaving(false));
    }, [values]);

    // Cmd/Ctrl + S saves; warn before leaving with unsaved changes
    useEffect(() => {
        const onKeyDown = (event) => {
            if ((event.metaKey || event.ctrlKey) && event.key === 's') {
                event.preventDefault();
                save();
            }
        };
        const onBeforeUnload = (event) => {
            if (isDirty) {
                event.preventDefault();
                event.returnValue = '';
            }
        };

        window.addEventListener('keydown', onKeyDown);
        window.addEventListener('beforeunload', onBeforeUnload);

        return () => {
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('beforeunload', onBeforeUnload);
        };
    }, [save, isDirty]);

    const extra = (component) => {
        if (component === 'detected') return <Detected values={values} setValue={setValue} detected={detected} />;
        if (component === 'scan') return <Scan values={values} setValue={setValue} setDetected={setDetected} notify={setMessage} />;
        if (component === 'log') return <Log />;
        if (component === 'status') return <Status values={values} detected={detected} embedsFound={settings.embedsFound} />;
        return null;
    };

    const initialTab = window.location.hash.slice(1);

    return (
        <>
            <header className="header">
                <div>
                    <h1>Cookies</h1>
                    <p>Cookiebanner met Google Consent Mode v2. Versie {settings.version}.</p>
                </div>
                <Button variant="primary" size="compact" onClick={save} isBusy={isSaving} disabled={isSaving || !isDirty}>
                    {isDirty ? 'Opslaan' : 'Opgeslagen'}
                </Button>
            </header>

            <TabPanel
                className="tabs"
                initialTabName={settings.sections.some((section) => section.name === initialTab) ? initialTab : undefined}
                onSelect={(name) => window.history.replaceState(null, '', '#' + name)}
                tabs={settings.sections.map((section) => ({ name: section.name, title: section.title }))}
            >
                {(tab) => {
                    const section = settings.sections.find((item) => item.name === tab.name);

                    return (
                        <div className="content">
                            {section.name === 'banner' && !values.privacy_link.url && (
                                <Notice status="warning" isDismissible={false}>
                                    Er staat nog geen link naar de privacyverklaring in de banner. Bezoekers moeten kunnen lezen wat je met hun gegevens doet.
                                </Notice>
                            )}
                            {section.cards.map((card) => (
                                <ItemCard key={card.title} card={card} values={values} setValue={setValue} extra={extra} />
                            ))}
                        </div>
                    );
                }}
            </TabPanel>

            {message && (
                <div className="snackbar">
                    <Snackbar status={message.status} onRemove={() => setMessage(null)}>
                        {message.text}
                    </Snackbar>
                </div>
            )}
        </>
    );
}

const root = document.getElementById('treffend-cookies-settings');

if (root && settings) {
    createRoot(root).render(<SettingsPage />);
}
