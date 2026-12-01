/**
 * Settings page: Instellingen > Cookies.
 * Renders the sections and fields defined in PHP (Treffend_Cookies_Admin::sections)
 * with WordPress components and saves them via REST.
 */
import { createRoot, useState, useEffect, useCallback } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import {
    Button,
    Card,
    CardBody,
    CardHeader,
    Notice,
    SelectControl,
    Snackbar,
    TabPanel,
    TextControl,
    TextareaControl,
    ToggleControl,
} from '@wordpress/components';

import './index.scss';

const settings = window.treffendCookiesSettings;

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
        case 'toggle':
            return <ToggleControl {...common} checked={!!value} onChange={onChange} />;

        case 'select':
            return (
                <SelectControl
                    {...common}
                    __next40pxDefaultSize
                    value={value}
                    options={Object.entries(field.options).map(([key, label]) => ({ value: key, label }))}
                    onChange={onChange}
                />
            );

        case 'textarea':
            return <TextareaControl {...common} rows={3} placeholder={field.placeholder} value={value} onChange={onChange} />;

        case 'code':
            return (
                <TextareaControl
                    {...common}
                    className="code"
                    rows={5}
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
                    <TextControl
                        __nextHasNoMarginBottom
                        __next40pxDefaultSize
                        type="url"
                        label="URL"
                        placeholder="https://"
                        value={value.url}
                        onChange={(url) => onChange({ ...value, url })}
                    />
                    <TextControl
                        __nextHasNoMarginBottom
                        __next40pxDefaultSize
                        label="Linktekst"
                        placeholder={field.placeholder}
                        value={value.title}
                        onChange={(title) => onChange({ ...value, title })}
                    />
                </fieldset>
            );

        case 'number':
            return <TextControl {...common} __next40pxDefaultSize type="number" min={1} placeholder={field.placeholder} value={value} onChange={onChange} />;

        default:
            return <TextControl {...common} __next40pxDefaultSize placeholder={field.placeholder} value={value} onChange={onChange} />;
    }
}

/**
 * A card with fields. Fields marked `inline` sit next to each other.
 */
function SettingsCard({ card, values, setValue }) {
    const fields = card.fields.filter((field) => !field.showIf || values[field.showIf]);
    const groups = [];

    fields.forEach((field) => {
        const last = groups[groups.length - 1];
        if (field.inline && last && last.inline) {
            last.fields.push(field);
        } else {
            groups.push({ inline: !!field.inline, fields: [field] });
        }
    });

    return (
        <Card className="settings-card">
            <CardHeader>
                <div>
                    <h2 className="card-title">{card.title}</h2>
                    {card.description && <p className="card-description">{card.description}</p>}
                </div>
                {card.link && (
                    <Button variant="secondary" href={settings[card.link.url]}>
                        {card.link.label}
                    </Button>
                )}
            </CardHeader>
            <CardBody className="fields">
                {groups.map((group, index) => (
                    <div key={index} className={group.inline ? 'row' : undefined}>
                        {group.fields.map((field) => (
                            <Field key={field.name} field={field} value={values[field.name]} onChange={(value) => setValue(field.name, value)} />
                        ))}
                    </div>
                ))}
            </CardBody>
        </Card>
    );
}

function SettingsPage() {
    const [values, setValues] = useState(settings.values);
    const [saved, setSaved] = useState(settings.values);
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

    const initialTab = window.location.hash.slice(1);

    return (
        <>
            <div className="header">
                <div className="header-inner">
                    <div>
                        <h1>Cookies</h1>
                        <p>Cookiebanner met Google Consent Mode v2 · versie {settings.version}</p>
                    </div>
                    <Button variant="primary" onClick={save} isBusy={isSaving} disabled={isSaving || !isDirty} __next40pxDefaultSize>
                        {isDirty ? 'Opslaan' : 'Opgeslagen'}
                    </Button>
                </div>
            </div>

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
                            {section.intro && <p className="intro">{section.intro}</p>}
                            {section.cards.map((card) => (
                                <SettingsCard key={card.title} card={card} values={values} setValue={setValue} />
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
