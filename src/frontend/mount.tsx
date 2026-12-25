import { hydrateRoot } from '@wordpress/element';
import { Component } from 'react';
import type { ComponentType, ReactNode } from 'react';

/** What a part gets: the data its PHP drawing was made of, and its element. */
export interface PartProps< Data > {
  data: Data;
  root: HTMLElement;
}

type Loader = () => Promise< { default: ComponentType< PartProps< any > > } >;

const loaders: Record< string, Loader > = {
  'docs-home': () =>
    import( /* webpackChunkName: "docs-home" */ './parts/docs-home' ),
  'docs-home-help-desk': () =>
    import(
      /* webpackChunkName: "docs-home-help-desk" */ './parts/home/help-desk'
    ),
  'docs-home-directory': () =>
    import(
      /* webpackChunkName: "docs-home-directory" */ './parts/home/directory'
    ),
  'docs-home-tiles': () =>
    import( /* webpackChunkName: "docs-home-tiles" */ './parts/home/tiles' ),
  faq: () => import( /* webpackChunkName: "faq" */ './parts/faq' ),
  feedback: () =>
    import( /* webpackChunkName: "feedback" */ './parts/feedback' ),
};

/** Puts the server's HTML back when a part fails: its links still work. */
class Fallback extends Component<
  { html: string; children: ReactNode },
  { failed: boolean }
> {
  override state = { failed: false };

  static getDerivedStateFromError() {
    return { failed: true };
  }

  override render() {
    return this.state.failed ? (
      <div
        className="wedocs-fe-part"
        dangerouslySetInnerHTML={ { __html: this.props.html } }
      />
    ) : (
      this.props.children
    );
  }
}

async function takeOver( root: HTMLElement, load: Loader ) {
  const first = root.querySelector< HTMLElement >( ':scope > .wedocs-fe-part' );
  const json = root.querySelector( ':scope > script[type="application/json"]' );

  if ( ! first || ! json ) {
    return;
  }

  const { default: Part } = await load();

  // React keeps the elements that are there, with the focus and what is open.
  hydrateRoot(
    first,
    <Fallback html={ first.innerHTML }>
      <Part data={ JSON.parse( json.textContent ?? '' ) } root={ root } />
    </Fallback>,
    {
      // A plugin has changed the HTML on its way out. React then draws the part anew, which looks the same.
      onRecoverableError: () => {},
    }
  );
}

// Let React take over every part in an element that it does not have yet.
export function mount( scope: ParentNode = document ): void {
  scope
    .querySelectorAll< HTMLElement >( '[data-wedocs-part]' )
    .forEach( ( root ) => {
      const load = loaders[ root.dataset.wedocsPart ?? '' ];

      if ( load && ! ( 'wedocsTaken' in root.dataset ) ) {
        root.dataset.wedocsTaken = '';
        // The server's HTML stays when a file does not load.
        takeOver( root, load ).catch( () => {
          delete root.dataset.wedocsTaken;
        } );
      }
    } );
}

// Add a part that PHP prints with `Frontend\Renderer::part()`.
export function register( name: string, load: Loader ): void {
  loaders[ name ] = load;
  mount();
}
