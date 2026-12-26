/** The looks of the block: its own grid, or a template of the docs home. */
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { __, sprintf } from '@wordpress/i18n';

import { TemplateThumb } from '../../admin/features/settings/TemplateThumb';

// Blocks that got their width here, by client ID: it goes again with the template.
const widened = new Set();

const TemplatePicker = ({ attributes, clientId, setAttributes }) => {
    const { template, align } = attributes;
    // Not before: another script with this block can load ahead of the list.
    const { choices = {}, locked = {}, pro = '' } = window.weDocsTemplates || {};
    const name = useInstanceId(TemplatePicker, 'wedocs-template');
    const looks = [['', __('Block grid', 'wedocs')], ...Object.entries(choices)];

    const choose = (value) => {
        const next = { template: value };

        if (value && !align) {
            // As the shortcode does. The column of a post is narrow for a list of docs.
            next.align = 'wide';
            widened.add(clientId);
        } else if (!value && widened.delete(clientId) && 'wide' === align) {
            next.align = undefined;
        }

        setAttributes(next);
    };

    return (
        <InspectorControls>
            <PanelBody title={__('Template', 'wedocs')}>
                <div
                    className="wedocs-template-picker"
                    role="radiogroup"
                    aria-label={__('Template', 'wedocs')}
                >
                    {looks.map(([value, label]) => (
                        <label key={value} htmlFor={`${name}-${value}`}>
                            <input
                                id={`${name}-${value}`}
                                type="radio"
                                name={name}
                                value={value}
                                checked={template === value}
                                onChange={() => choose(value)}
                                data-testid={`wedocs-block-template-${value || 'grid'}`}
                            />
                            <TemplateThumb kind="home" name={value || 'cards'} />
                            <span>{label}</span>
                        </label>
                    ))}
                    {Object.entries(locked).map(([value, label]) => (
                        <a
                            key={value}
                            href={pro}
                            target="_blank"
                            rel="noreferrer"
                            data-testid={`wedocs-block-template-${value}-locked`}
                            aria-label={sprintf(
                                /* translators: %s: name of a template. */
                                __('%s is part of weDocs Pro', 'wedocs'),
                                label
                            )}
                        >
                            <TemplateThumb kind="home" name={value} />
                            <span>{label}</span>
                            <b>{__('Pro', 'wedocs')}</b>
                        </a>
                    ))}
                </div>
            </PanelBody>
        </InspectorControls>
    );
};

export default TemplatePicker;
