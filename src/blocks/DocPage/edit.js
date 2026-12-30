/** The whole doc page as one block: its template, and the page as the site draws it. */
import { useBlockProps } from '@wordpress/block-editor';
import { Placeholder } from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import TemplatePicker from '../components/TemplatePicker';

// Until the page is there and says how high it is.
const HEIGHT = 900;

/**
 * Address of the page for the preview.
 *
 * @param {string} template Template.
 * @param {string} link     Address of the doc that is edited, '' for the first article of the site.
 */
const address = (template, link) => {
    const { canvas = '', inUse = '' } = window.weDocsTemplates || {};

    if (!canvas) {
        return '';
    }

    const url = new URL(canvas, window.location.href);

    if (link) {
        const own = new URL(link, window.location.href);

        url.pathname = own.pathname;
        own.searchParams.forEach((value, name) => url.searchParams.set(name, value));
    }

    // Always one: the site takes an address without a choice for no preview.
    url.searchParams.set('wedocs_preview', JSON.stringify({ 'templates.article': template || inUse }));

    return url.href;
};

const Preview = ({ template, link }) => {
    const [height, setHeight] = useState(HEIGHT);
    const src = address(template, link);
    // Of the page itself: parts of it are as high as the window, which grows with it.
    const measure = ({ currentTarget: frame }) => {
        const page = frame.contentDocument?.querySelector('.wedocs-docpage');

        if (page) {
            setHeight(Math.ceil(page.getBoundingClientRect().bottom) + 40);
        }
    };

    return src ? (
        <iframe
            key={src}
            className="wedocs-doc-page-preview"
            title={__('Preview of the doc page', 'wedocs')}
            src={src}
            style={{ height }}
            onLoad={measure}
            tabIndex={-1}
            data-testid="wedocs-doc-page-preview"
        />
    ) : (
        <Placeholder label={__('weDocs Doc Page', 'wedocs')} instructions={__('Publish an article to see the template here.', 'wedocs')} />
    );
};

const Edit = ({ attributes, clientId, context, setAttributes }) => {
    const { choices = {} } = window.weDocsTemplates?.article || {};
    const { inUse = '' } = window.weDocsTemplates || {};
    const { postId, postType } = context;
    const { link, inText } = useSelect(
        (select) => {
            const doc = 'docs' === postType && postId ? select(coreStore).getEntityRecord('postType', 'docs', postId) : null;
            // Of the editor around it, which the preview of a template in a list does not have.
            const editor = select('core/editor');
            const edited = editor?.getCurrentPostType?.();

            return {
                link: 'publish' === doc?.status ? doc.link : '',
                inText: !!edited && 'wp_template' !== edited && 'post-only' === editor.getRenderingMode?.(),
            };
        },
        [postId, postType]
    );

    return (
        <>
            <TemplatePicker
                kind="article"
                none={sprintf(
                    /* translators: %s: name of a template. */
                    __('As in the settings (%s)', 'wedocs'),
                    choices[inUse] || ''
                )}
                noneThumb={inUse}
                attributes={attributes}
                clientId={clientId}
                setAttributes={setAttributes}
            />
            <div {...useBlockProps()}>
                {inText ? (
                    <Placeholder
                        label={__('weDocs Doc Page', 'wedocs')}
                        instructions={__('This block draws the page around a doc, so it shows only in a template. Open Appearance, Editor, Templates, Single Documentation to use it.', 'wedocs')}
                    />
                ) : (
                    <Preview template={attributes.template} link={link} />
                )}
            </div>
        </>
    );
};

export default Edit;
