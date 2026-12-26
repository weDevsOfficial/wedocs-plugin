/** The looks of a block, in its sidebar and its toolbar: the one it has without a choice, and the templates of the docs. */
import { BlockControls, InspectorControls } from '@wordpress/block-editor';
import { MenuGroup, MenuItemsChoice, PanelBody, ToolbarDropdownMenu, ToolbarGroup } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { __, sprintf } from '@wordpress/i18n';

import { TemplateThumb } from '../../admin/features/settings/TemplateThumb';
import './template-picker.scss';

// The icon "layout" of WordPress.
const layout = (
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
        <path d="M18 5.5H6a.5.5 0 0 0-.5.5v3h13V6a.5.5 0 0 0-.5-.5Zm.5 5H10v8h8a.5.5 0 0 0 .5-.5v-7.5Zm-10 0h-3V18a.5.5 0 0 0 .5.5h2.5v-8ZM6 4h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" />
    </svg>
);

// Blocks that got their width here, by client ID: it goes again with the template.
const widened = new Set();

/**
 * @param {Object}   props
 * @param {Object}   props.attributes    Attributes of the block, with `template`.
 * @param {string}   props.clientId      Client ID of the block.
 * @param {string}   props.kind          `home` or `article`.
 * @param {string}   props.none          Name of the look without a choice.
 * @param {string}   props.noneThumb     Template whose drawing stands for that look.
 * @param {Function} props.setAttributes Setter of the attributes.
 */
const TemplatePicker = ({ attributes, clientId, kind, none, noneThumb, setAttributes }) => {
    const { template, align } = attributes;
    // Not before: another script with this block can load ahead of the list.
    const { [kind]: { choices = {}, locked = {} } = {}, pro = '' } = window.weDocsTemplates || {};
    const name = useInstanceId(TemplatePicker, 'wedocs-template');
    const looks = [['', none], ...Object.entries(choices)];

    const choose = (value) => {
        const next = { template: value };

        if ('home' === kind && value && !align) {
            // As the shortcode does. The column of a post is narrow for a list of docs.
            next.align = 'wide';
            widened.add(clientId);
        } else if (!value && widened.delete(clientId) && 'wide' === align) {
            next.align = undefined;
        }

        setAttributes(next);
    };

    return (
        <>
        <BlockControls>
            <ToolbarGroup>
                <ToolbarDropdownMenu icon={layout} label={__('Change template', 'wedocs')}>
                    {({ onClose }) => (
                        <MenuGroup label={__('Template', 'wedocs')}>
                            <MenuItemsChoice
                                choices={looks.map(([value, label]) => ({ value, label }))}
                                value={template}
                                onSelect={(value) => {
                                    choose(value);
                                    onClose();
                                }}
                            />
                        </MenuGroup>
                    )}
                </ToolbarDropdownMenu>
            </ToolbarGroup>
        </BlockControls>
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
                                data-testid={`wedocs-block-template-${value || 'none'}`}
                            />
                            <TemplateThumb kind={kind} name={value || noneThumb} />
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
                            <TemplateThumb kind={kind} name={value} />
                            <span>{label}</span>
                            <b>{__('Pro', 'wedocs')}</b>
                        </a>
                    ))}
                </div>
            </PanelBody>
        </InspectorControls>
        </>
    );
};

export default TemplatePicker;
