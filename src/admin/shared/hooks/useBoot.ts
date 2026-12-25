/**
 * The boot data PHP prints on the admin page as `window.wedocsBoot`.
 *
 * In tests and in the standalone preview the same shape comes from
 * `tests/js/fixtures/boot.json`.
 */

export interface Boot {
  /** REST root with a trailing slash, for example `https://site.test/wp-json/`. */
  readonly restRoot: string;
  readonly nonce: string;
  readonly version: string;
  readonly isPro: boolean;
  /** Whether Dokan is active: its vendors have docs of their own. */
  readonly isDokan?: boolean;
  /** The site's title, as plain text. */
  readonly siteName: string;
  readonly user: {
    readonly id: number;
    readonly name: string;
    /** The weDocs capabilities this user holds. */
    readonly caps: readonly string[];
  };
  readonly urls: {
    /** wp-admin URL with a trailing slash. */
    readonly admin: string;
    readonly docsHome: string;
    /** The plugin's assets folder, without a trailing slash. */
    readonly assets: string;
  };
  readonly locale: string;
  readonly isRtl: boolean;
}

/** For code that runs outside a component: the request layer, the store, the router. */
export function readBoot(): Boot {
  if ( ! window.wedocsBoot ) {
    throw new Error(
      'weDocs: window.wedocsBoot is missing. The admin page did not print the boot data.'
    );
  }

  return window.wedocsBoot;
}

export function useBoot(): Boot {
  return readBoot();
}
