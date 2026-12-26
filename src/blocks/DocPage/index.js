import { registerBlockType } from '@wordpress/blocks';
import Edit from './edit';
import metadata from './block.json';
import './style.scss';
import './editor.scss';

registerBlockType(metadata.name, {
    edit: Edit,
    save: () => null,
    icon: (
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3 4h4v16H3zm6 0h12v3H9zm0 5h8v2H9zm0 4h8v2H9zm0 4h5v2H9z" fill="#3B82F6" />
        </svg>
    ),
});
