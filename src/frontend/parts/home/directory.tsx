import { Drawing, Pagination, cx } from '../../kit';
import type { PartProps } from '../../mount';

import { SearchField, target, useDocsHome } from './shared';
import type { Entry, HomeData } from './shared';

interface DirectoryData extends HomeData {
  heading: string;
  /** Name of the row of letters. */
  label: string;
  /** `docs` stands in the order of these: so many of the first letter, then of the next. */
  groups: { letter: string; size: number }[];
}

function Doc( { entry, newTab }: { entry: Entry; newTab: boolean } ) {
  return (
    <li
      className="wedocs-fe-directory__doc wedocs-docs-single"
      data-testid={ `wedocs-home-doc-${ entry.id }` }
    >
      <a
        className="wedocs-fe-directory__link"
        href={ entry.url }
        data-testid={ `wedocs-home-doc-link-${ entry.id }` }
        { ...target( newTab ) }
      >
        { !! entry.icon?.length && <Drawing shapes={ entry.icon } /> }
        <span className="wedocs-fe-directory__title">{ entry.title }</span>
        { entry.count && (
          <span className="wedocs-fe-directory__count">{ entry.count }</span>
        ) }
      </a>
    </li>
  );
}

// The docs from A to Z. The PHP drawing is `Frontend\Templates\Directory`.
export default function Directory( {
  data: first,
  root,
}: PartProps< DirectoryData > ) {
  const { data, list, show, moved } = useDocsHome( first, root );
  let start = 0;
  const groups = data.groups.map( ( { letter, size } ) => {
    const docs = data.docs.slice( start, start + size );
    start += size;
    return { letter, docs, id: `wedocs-letter-${ docs[ 0 ]!.id }` };
  } );

  return (
    <>
      <div className="wedocs-fe-directory__top">
        <h2 className="wedocs-fe-directory__heading">{ data.heading }</h2>
        { data.search && <SearchField data={ data } /> }
      </div>
      { groups.length > 1 && (
        <nav
          className="wedocs-fe-directory__bar"
          aria-label={ data.label }
          data-testid="wedocs-home-letters"
        >
          { groups.map( ( { letter, id } ) => (
            <a
              key={ id }
              className="wedocs-fe-directory__jump"
              href={ `#${ id }` }
            >
              { letter }
            </a>
          ) ) }
        </nav>
      ) }
      <ul
        ref={ list }
        className={ cx(
          'wedocs-fe-directory__list',
          `wedocs-fe-directory__list--${ data.columns }`,
          'wedocs-docs-list'
        ) }
        tabIndex={ moved ? -1 : undefined }
        data-testid="wedocs-home-list"
      >
        { groups.map( ( { letter, docs, id } ) => (
          <li key={ id } id={ id } className="wedocs-fe-directory__group">
            <h3 className="wedocs-fe-directory__letter">{ letter }</h3>
            <ul className="wedocs-fe-directory__docs">
              { docs.map( ( entry ) => (
                <Doc key={ entry.id } entry={ entry } newTab={ data.newTab } />
              ) ) }
            </ul>
          </li>
        ) ) }
      </ul>
      { data.pagination && (
        <Pagination
          data={ data.pagination }
          testId="wedocs-home-pagination"
          onOpen={ show }
        />
      ) }
    </>
  );
}
