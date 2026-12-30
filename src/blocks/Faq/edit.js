import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import ServerPreview from '../components/ServerPreview';
import TermSelect from '../components/TermSelect';

const Edit = ({ attributes, setAttributes }) => (
    <>
        <InspectorControls>
            <PanelBody title={__('Questions', 'wedocs')}>
                <TermSelect
                    taxonomy="wedocs_faq_group"
                    label={__('Group', 'wedocs')}
                    value={attributes.group}
                    onChange={(group) => setAttributes({ group })}
                />
                <RangeControl
                    label={__('Questions per group', 'wedocs')}
                    help={__('0 shows all.', 'wedocs')}
                    min={0}
                    max={50}
                    value={attributes.limit}
                    onChange={(limit) => setAttributes({ limit: limit || 0 })}
                    __next40pxDefaultSize
                    __nextHasNoMarginBottom
                />
            </PanelBody>
        </InspectorControls>
        <ServerPreview block="wedocs/faq" attributes={attributes} />
    </>
);

export default Edit;
