/** Blocks that belong to a doc say so on any other page, where the site draws nothing for them. */
import { useBlockProps } from '@wordpress/block-editor';
import { getBlockType } from '@wordpress/blocks';
import { Placeholder } from '@wordpress/components';
import { createHigherOrderComponent } from '@wordpress/compose';
import { useSelect } from '@wordpress/data';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';

const BLOCKS = [
    'wedocs/ai-summary',
    'wedocs/doc-navigation',
    'wedocs/helpful-feedback',
    'wedocs/print-button',
    'wedocs/social-share',
];

const Note = ({ name }) => (
    <div {...useBlockProps()}>
        <Placeholder
            label={getBlockType(name).title}
            instructions={__('This block belongs to a doc, so it shows only on doc pages. Add it to a doc or to the template Single Documentation.', 'wedocs')}
        />
    </div>
);

const Checked = ({ BlockEdit, ...props }) => {
    const outside = useSelect(
        (select) => {
            const type = select('core/editor')?.getCurrentPostType?.();

            return (
                !!type &&
                !['docs', 'wp_template', 'wp_template_part', 'wp_block'].includes(type) &&
                // A Query Loop can list docs on any page.
                !select('core/block-editor').getBlockParentsByBlockName(props.clientId, 'core/post-template').length
            );
        },
        [props.clientId]
    );

    return outside ? <Note name={props.name} /> : <BlockEdit {...props} />;
};

addFilter(
    'editor.BlockEdit',
    'wedocs/docs-only',
    createHigherOrderComponent(
        (BlockEdit) => (props) =>
            BLOCKS.includes(props.name) ? <Checked BlockEdit={BlockEdit} {...props} /> : <BlockEdit {...props} />,
        'withDocsOnly'
    )
);
