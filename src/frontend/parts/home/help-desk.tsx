import { Drawing, Pagination, cx } from '../../kit';
import type { PartProps } from '../../mount';

import { SearchField, target, useDocsHome } from './shared';
import type { Entry, HomeData } from './shared';

interface CardGroup {
  id: string;
  label: string;
  cards: ( Pick< Entry, 'id' | 'title' | 'url' | 'icon' > & {
    note: string;
  } )[];
}

interface DeskData extends HomeData {
  heading: string;
  popular: NonNullable< HomeData[ 'popular' ] >;
  /** Places in `docs` whose icons make up the band. */
  pattern: number[];
  /** Articles as cards, above the docs. */
  groups: CardGroup[];
  /** The sections of the docs as cards, below them. */
  categories: CardGroup | null;
  /** Whether the list of docs shows. */
  products: boolean;
  /** Its name, '' while it stands alone. */
  productsLabel: string;
  /** Whether it stands on a dark band. */
  dark: boolean;
}

function Topic( { entry, newTab }: { entry: Entry; newTab: boolean } ) {
  return (
    <li
      className="wedocs-fe-desk__topic wedocs-docs-single"
      data-testid={ `wedocs-home-doc-${ entry.id }` }
    >
      { !! entry.icon?.length && (
        <span className="wedocs-fe-desk__icon">
          <Drawing shapes={ entry.icon } />
        </span>
      ) }
      <div className="wedocs-fe-desk__about">
        <h3 className="wedocs-fe-desk__title">
          <a
            className="wedocs-fe-desk__open"
            href={ entry.url }
            data-testid={ `wedocs-home-doc-link-${ entry.id }` }
            { ...target( newTab ) }
          >
            { entry.title }
          </a>
        </h3>
        { entry.text && <p className="wedocs-fe-desk__text">{ entry.text }</p> }
        { entry.count && (
          <p className="wedocs-fe-desk__count">{ entry.count }</p>
        ) }
      </div>
    </li>
  );
}

function Group( {
  group: { id: name, label, cards },
  newTab,
}: {
  group: CardGroup;
  newTab: boolean;
} ) {
  return (
    <section
      className="wedocs-fe-desk__group"
      data-testid={ `wedocs-home-${ name }` }
    >
      <h3 className="wedocs-fe-desk__subheading">{ label }</h3>
      <ul className="wedocs-fe-desk__cards">
        { cards.map( ( { id, title, url, icon, note } ) => (
          <li key={ id }>
            <a
              className="wedocs-fe-desk__card"
              href={ url }
              data-testid={ `wedocs-home-${ name }-${ id }` }
              { ...target( newTab ) }
            >
              { !! icon?.length && <Drawing shapes={ icon } /> }
              <span>{ title }</span>
              { note && <span className="wedocs-fe-desk__note">{ note }</span> }
            </a>
          </li>
        ) ) }
      </ul>
    </section>
  );
}

// The docs home as a help desk. The PHP drawing is `Frontend\Templates\HelpDesk`.
export default function HelpDesk( {
  data: first,
  root,
}: PartProps< DeskData > ) {
  const { data, list, show, moved } = useDocsHome( first, root );

  return (
    <>
      <div className="wedocs-fe-desk__band" data-testid="wedocs-home-band">
        { data.pattern.length > 0 && (
          <div className="wedocs-fe-desk__pattern" aria-hidden="true">
            { data.pattern.map( ( place, index ) => (
              <Drawing
                key={ index }
                shapes={ data.docs[ place ]?.icon ?? [] }
              />
            ) ) }
          </div>
        ) }
        { data.heading && (
          <h2 className="wedocs-fe-desk__heading">{ data.heading }</h2>
        ) }
        { data.search && <SearchField data={ data } /> }
        { data.popular.docs.length > 0 && (
          <div
            className="wedocs-fe-desk__popular"
            data-testid="wedocs-home-popular"
          >
            <span className="wedocs-fe-desk__label">
              { data.popular.label }
            </span>
            <ul className="wedocs-fe-desk__links">
              { data.popular.docs.map( ( { id, title, url } ) => (
                <li key={ id } className="wedocs-fe-desk__item">
                  <a
                    className="wedocs-fe-desk__link"
                    href={ url }
                    data-testid={ `wedocs-home-popular-${ id }` }
                    { ...target( data.newTab ) }
                  >
                    { title }
                  </a>
                </li>
              ) ) }
            </ul>
          </div>
        ) }
      </div>
      { data.groups.map( ( group ) => (
        <Group key={ group.id } group={ group } newTab={ data.newTab } />
      ) ) }
      { data.products && data.productsLabel && (
        <h3 className="wedocs-fe-desk__subheading">{ data.productsLabel }</h3>
      ) }
      { data.products && (
        <ul
          ref={ list }
          className={ cx(
            'wedocs-fe-desk__topics',
            `wedocs-fe-desk__topics--${ data.columns }`,
            data.dark && 'wedocs-fe-desk__topics--dark',
            'wedocs-docs-list'
          ) }
          tabIndex={ moved ? -1 : undefined }
          data-testid="wedocs-home-list"
        >
          { data.docs.map( ( entry ) => (
            <Topic key={ entry.url } entry={ entry } newTab={ data.newTab } />
          ) ) }
        </ul>
      ) }
      { data.categories && (
        <Group group={ data.categories } newTab={ data.newTab } />
      ) }
      { data.pagination && ( data.products || data.categories ) && (
        <Pagination
          data={ data.pagination }
          testId="wedocs-home-pagination"
          onOpen={ show }
        />
      ) }
    </>
  );
}
