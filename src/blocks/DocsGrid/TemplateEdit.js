/** The block with a template of the docs home: what applies to it, and a preview as the site draws it. */
import { InspectorControls } from '@wordpress/block-editor';
import {
    FormTokenField,
    PanelBody,
    SelectControl,
    TextControl,
    ToggleControl,
} from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import ServerPreview from '../components/ServerPreview';
import TemplatePicker from '../components/TemplatePicker';

const COUNTS = [
    { label: __('All', 'wedocs'), value: 'all' },
    ...Array.from({ length: 10 }, (_, i) => ({ label: String(i + 1), value: String(i + 1) })),
];

/** The parts of Help desk by attribute. The settings say what shows until the block does. */
const PARTS = {
    trending: __('Trending articles', 'wedocs'),
    recent: __('Recently updated', 'wedocs'),
    products: __('Browse by product', 'wedocs'),
    darkTopics: __('Dark background for the docs', 'wedocs'),
    categories: __('Browse by category', 'wedocs'),
};

const TemplateEdit = ({ attributes, clientId, setAttributes }) => {
    const { docsPerPage, excludeDocs, heading, showHeading, order, orderBy, sectionsPerDoc, template } = attributes;
    const set = (name) => (value) => setAttributes({ [name]: value });
    const docs = useSelect(
        (select) =>
            select(coreStore).getEntityRecords('postType', 'docs', {
                status: 'publish',
                per_page: -1,
                parent: 0,
                _fields: 'id,title',
            }) || [],
        []
    );
    // With its number: two docs can have one name.
    const label = ({ id, title }) => `${decodeEntities(title.rendered)} (#${id})`;
    const shown = excludeDocs.map((id) => {
        const doc = docs.find((item) => String(item.id) === String(id));

        return doc ? label(doc) : `#${id}`;
    });
    const exclude = (tokens) =>
        setAttributes({
            excludeDocs: tokens.map((token) => token.match(/#(\d+)\)?$/)?.[1]).filter(Boolean),
        });

    return (
        <>
            <TemplatePicker kind="home" none={__('Block grid', 'wedocs')} noneThumb="cards" attributes={attributes} clientId={clientId} setAttributes={setAttributes} />
            <InspectorControls>
                <PanelBody title={__('Docs', 'wedocs')}>
                    {'cards' === template || 'panel' === template ? null : (
                        <ToggleControl
                            label={__('Show heading', 'wedocs')}
                            checked={showHeading}
                            onChange={set('showHeading')}
                            __nextHasNoMarginBottom
                        />
                    )}
                    {'cards' === template || 'panel' === template || !showHeading ? null : (
                        <TextControl
                            label={__('Heading', 'wedocs')}
                            help={__('Left empty, the one of the weDocs settings shows.', 'wedocs')}
                            value={heading}
                            onChange={set('heading')}
                            __next40pxDefaultSize
                            __nextHasNoMarginBottom
                        />
                    )}
                    <SelectControl
                        label={__('Docs per page', 'wedocs')}
                        value={docsPerPage}
                        options={COUNTS}
                        onChange={set('docsPerPage')}
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                    />
                    <SelectControl
                        label={__('Sections per doc', 'wedocs')}
                        value={sectionsPerDoc}
                        options={COUNTS}
                        onChange={set('sectionsPerDoc')}
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                    />
                    <FormTokenField
                        label={__('Exclude Docs', 'wedocs')}
                        value={shown}
                        suggestions={docs.map(label)}
                        onChange={exclude}
                        __experimentalExpandOnFocus
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                    />
                    <SelectControl
                        label={__('Order by', 'wedocs')}
                        value={orderBy}
                        options={[
                            { label: __('weDocs Order', 'wedocs'), value: 'menu_order' },
                            { label: __('ID', 'wedocs'), value: 'id' },
                            { label: __('Name', 'wedocs'), value: 'title' },
                        ]}
                        onChange={set('orderBy')}
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                    />
                    <SelectControl
                        label={__('Order', 'wedocs')}
                        value={order}
                        options={[
                            { label: __('Ascending', 'wedocs'), value: 'asc' },
                            { label: __('Descending', 'wedocs'), value: 'desc' },
                        ]}
                        onChange={set('order')}
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                    />
                    {'help-desk' === template &&
                        Object.entries(PARTS).map(([name, title]) => (
                            <SelectControl
                                key={name}
                                label={title}
                                value={attributes[name]}
                                options={[
                                    { label: __('As in the settings', 'wedocs'), value: '' },
                                    { label: __('Show', 'wedocs'), value: 'on' },
                                    { label: __('Hide', 'wedocs'), value: 'off' },
                                ]}
                                onChange={set(name)}
                                __next40pxDefaultSize
                                __nextHasNoMarginBottom
                            />
                        ))}
                    <p>
                        {__('Columns, icons, colours and the search are those of weDocs, Settings, Templates.', 'wedocs')}
                    </p>
                </PanelBody>
            </InspectorControls>
            <ServerPreview
                block="wedocs/wedocs-docs-grid"
                attributes={{
                    template,
                    heading,
                    showHeading,
                    docsPerPage,
                    sectionsPerDoc,
                    excludeDocs,
                    order,
                    orderBy,
                    ...Object.fromEntries(Object.keys(PARTS).map((name) => [name, attributes[name]])),
                }}
            />
        </>
    );
};

export default TemplateEdit;
