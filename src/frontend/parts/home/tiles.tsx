import { Drawing, Icon, Pagination, cx } from '../../kit';
import type { PartProps } from '../../mount';

import { SearchField, target, useDocsHome } from './shared';
import type { Entry, HomeData } from './shared';

interface TilesData extends HomeData {
  heading: string;
}

function Tile( { entry, newTab }: { entry: Entry; newTab: boolean } ) {
  return (
    <li
      className="wedocs-fe-tiles__section"
      data-testid={ `wedocs-home-section-${ entry.id }` }
    >
      <a
        className="wedocs-fe-tiles__tile"
        href={ entry.url }
        data-testid={ `wedocs-home-section-link-${ entry.id }` }
        { ...target( newTab ) }
      >
        { !! entry.icon?.length && (
          <span className="wedocs-fe-tiles__icon">
            <Drawing shapes={ entry.icon } />
          </span>
        ) }
        <span className="wedocs-fe-tiles__about">
          <span className="wedocs-fe-tiles__name">{ entry.title }</span>
          { entry.count && (
            <span className="wedocs-fe-tiles__count">{ entry.count }</span>
          ) }
        </span>
      </a>
    </li>
  );
}

function Doc( { entry, data }: { entry: Entry; data: TilesData } ) {
  const { more, empty } = data.text;

  return (
    <li
      className="wedocs-fe-tiles__doc wedocs-docs-single"
      data-testid={ `wedocs-home-doc-${ entry.id }` }
    >
      <div className="wedocs-fe-tiles__head">
        <h3 className="wedocs-fe-tiles__title">
          { !! entry.icon?.length && <Drawing shapes={ entry.icon } /> }
          <a
            className="wedocs-fe-tiles__open"
            href={ entry.url }
            data-testid={ `wedocs-home-doc-link-${ entry.id }` }
            { ...target( data.newTab ) }
          >
            { entry.title }
          </a>
        </h3>
        { more && (
          <a
            className="wedocs-fe-tiles__more"
            href={ entry.url }
            aria-label={ `${ more }: ${ entry.title }` }
            data-testid={ `wedocs-home-more-${ entry.id }` }
            { ...target( data.newTab ) }
          >
            { more }
          </a>
        ) }
      </div>
      { entry.text && <p className="wedocs-fe-tiles__text">{ entry.text }</p> }
      { entry.children.length > 0 ? (
        <ul className="wedocs-fe-tiles__sections">
          { entry.children.map( ( section ) => (
            <Tile key={ section.id } entry={ section } newTab={ data.newTab } />
          ) ) }
        </ul>
      ) : (
        <p
          className="wedocs-fe-empty"
          data-testid={ `wedocs-home-empty-${ entry.id }` }
        >
          <Icon name="info" />
          <span className="wedocs-fe-empty__text">{ empty }</span>
        </p>
      ) }
    </li>
  );
}

// Each doc with its sections as tiles. The PHP drawing is `Frontend\Templates\Tiles`.
export default function Tiles( { data: first, root }: PartProps< TilesData > ) {
  const { data, list, show, moved } = useDocsHome( first, root );

  return (
    <>
      <div className="wedocs-fe-tiles__top">
        <h2 className="wedocs-fe-tiles__heading">{ data.heading }</h2>
        { data.search && <SearchField data={ data } /> }
      </div>
      <ul
        ref={ list }
        className={ cx(
          'wedocs-fe-tiles__list',
          `wedocs-fe-tiles__list--${ data.columns }`,
          'wedocs-docs-list'
        ) }
        tabIndex={ moved ? -1 : undefined }
        data-testid="wedocs-home-list"
      >
        { data.docs.map( ( entry ) => (
          <Doc key={ entry.id } entry={ entry } data={ data } />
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
