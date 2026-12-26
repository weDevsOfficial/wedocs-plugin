/** A block as the site draws it, which a click selects and does not use. */
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

const ServerPreview = ({ block, attributes }) => (
    <div {...useBlockProps()}>
        <Disabled>
            <ServerSideRender block={block} attributes={attributes} httpMethod="POST" />
        </Disabled>
    </div>
);

export default ServerPreview;
