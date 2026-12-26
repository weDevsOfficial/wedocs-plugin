/** A choice of one term of a taxonomy by its slug, or all. */
import { SelectControl } from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

const TermSelect = ({ taxonomy, label, value, onChange }) => {
    const terms = useSelect(
        (select) => select(coreStore).getEntityRecords('taxonomy', taxonomy, { per_page: 100, _fields: 'id,slug,name' }) || [],
        [taxonomy]
    );
    const options = terms.map((term) => ({ value: term.slug, label: decodeEntities(term.name) }));

    // One that is gone, or more than one from a shortcode, stays as it is stored.
    if (value && !options.some((option) => option.value === value)) {
        options.push({ value, label: value });
    }

    return (
        <SelectControl
            label={label}
            value={value}
            options={[{ value: '', label: __('All', 'wedocs') }, ...options]}
            onChange={onChange}
            __next40pxDefaultSize
            __nextHasNoMarginBottom
        />
    );
};

export default TermSelect;
