import { Button, Card, Drawing, Icon, Pagination, cx } from '../kit';
import type { PartProps } from '../mount';

import { SearchField, target, useDocsHome } from './home/shared';
import type { Entry, HomeData } from './home/shared';

function Articles( {
  entries,
  newTab,
}: {
  entries: Entry[];
  newTab: boolean;
} ) {
  return (
    <ul className="wedocs-fe-articles children">
      { entries.map( ( { id, title, url, children }, index ) => (
        <li key={ index } className="wedocs-fe-articles__item">
          <a
            className="wedocs-fe-articles__link"
            href={ url }
            data-testid={ `wedocs-home-article-${ id }` }
            { ...target( newTab ) }
          >
            { title }
          </a>
          { children.length > 0 && (
            <Articles entries={ children } newTab={ newTab } />
          ) }
        </li>
      ) ) }
    </ul>
  );
}

function Section( { entry, data }: { entry: Entry; data: HomeData } ) {
  return (
    <li
      className="wedocs-fe-section"
      data-testid={ `wedocs-home-section-${ entry.id }` }
    >
      <a
        className="wedocs-fe-section__link"
        href={ entry.url }
        data-testid={ `wedocs-home-section-link-${ entry.id }` }
        { ...target( data.newTab ) }
      >
        { entry.title }
      </a>
      { entry.children.length > 0 && (
        <details
          className="wedocs-fe-section__fold"
          open={ data.open }
          data-testid={ `wedocs-home-articles-${ entry.id }` }
        >
          <summary
            className="wedocs-fe-section__toggle"
            aria-label={ data.text.toggle.replace( '%s', () => entry.title ) }
            data-testid={ `wedocs-home-section-toggle-${ entry.id }` }
          >
            <Icon name="chevron" />
          </summary>
          <Articles entries={ entry.children } newTab={ data.newTab } />
        </details>
      ) }
    </li>
  );
}

function Doc( { entry, data }: { entry: Entry; data: HomeData } ) {
  return (
    <Card
      as="li"
      className="wedocs-docs-single"
      data-testid={ `wedocs-home-doc-${ entry.id }` }
    >
      <h3 className="wedocs-fe-card__title">
        <span className="wedocs-fe-card__icon">
          { entry.icon?.length ? (
            <Drawing shapes={ entry.icon } />
          ) : (
            <Icon name="doc" />
          ) }
        </span>
        <a
          className="wedocs-fe-card__link"
          href={ entry.url }
          data-testid={ `wedocs-home-doc-link-${ entry.id }` }
          { ...target( data.newTab ) }
        >
          { entry.title }
        </a>
      </h3>
      { entry.children.length > 0 ? (
        <ul className="wedocs-fe-sections wedocs-doc-sections">
          { entry.children.map( ( section, index ) => (
            <Section key={ index } entry={ section } data={ data } />
          ) ) }
        </ul>
      ) : (
        <p
          className="wedocs-fe-empty"
          data-testid={ `wedocs-home-empty-${ entry.id }` }
        >
          <Icon name="info" />
          <span className="wedocs-fe-empty__text">{ data.text.empty }</span>
        </p>
      ) }
      { data.text.more && (
        <div className="wedocs-fe-card__foot wedocs-doc-link">
          <Button
            variant="secondary"
            className="wedocs-view-details-btn"
            href={ entry.url }
            aria-label={ `${ data.text.more }: ${ entry.title }` }
            data-testid={ `wedocs-home-more-${ entry.id }` }
            { ...target( data.newTab ) }
          >
            { data.text.more }
          </Button>
        </div>
      ) }
    </Card>
  );
}

// The docs home, `[wedocs]`. The PHP drawing is `Frontend\DocsHomePart`.
export default function DocsHome( {
  data: first,
  root,
}: PartProps< HomeData > ) {
  const { data, list, show, moved } = useDocsHome( first, root );

  return (
    <>
      { data.search && <SearchField data={ data } /> }
      <ul
        ref={ list }
        className={ cx(
          'wedocs-fe-grid',
          `wedocs-fe-grid--${ data.columns }`,
          'wedocs-docs-list',
          `col-${ data.col }`
        ) }
        tabIndex={ moved ? -1 : undefined }
        data-testid="wedocs-home-list"
      >
        { data.docs.map( ( entry ) => (
          <Doc key={ entry.url } entry={ entry } data={ data } />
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
