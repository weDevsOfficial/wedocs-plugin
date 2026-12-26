import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import ServerPreview from '../components/ServerPreview';
import TermSelect from '../components/TermSelect';

const Edit = ({ attributes, setAttributes }) => (
    <>
        <InspectorControls>
            <PanelBody title={__('Entries', 'wedocs')}>
                <TermSelect
                    taxonomy="changelog_channel"
                    label={__('Channel', 'wedocs')}
                    value={attributes.channel}
                    onChange={(channel) => setAttributes({ channel })}
                />
                <ToggleControl
                    label={__('List of releases beside the entries', 'wedocs')}
                    checked={attributes.rail}
                    onChange={(rail) => setAttributes({ rail })}
                    __nextHasNoMarginBottom
                />
                <ToggleControl
                    label={__('Let readers switch the channel', 'wedocs')}
                    checked={attributes.switcher}
                    onChange={(switcher) => setAttributes({ switcher })}
                    __nextHasNoMarginBottom
                />
            </PanelBody>
        </InspectorControls>
        <ServerPreview block="wedocs/changelog" attributes={attributes} />
    </>
);

export default Edit;
