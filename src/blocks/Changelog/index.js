import { registerBlockType } from '@wordpress/blocks';
import Edit from './edit';
import metadata from './block.json';

registerBlockType(metadata.name, {
    edit: Edit,
    save: () => null,
    icon: (
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M4 3h2v18H4zm5 1h11v4H9zm0 6h11v4H9zm0 6h7v4H9z" fill="#3B82F6" />
        </svg>
    ),
});
