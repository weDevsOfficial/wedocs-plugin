/**
 * The boot data PHP prints on the admin page as `window.wedocsBoot`.
 *
 * In tests and in the standalone preview the same shape comes from
 * `tests/js/fixtures/boot.json`.
 */

export interface Offer {
  readonly title: string;
  readonly subtitle: string;
  readonly features: readonly {
    readonly title?: string;
    readonly description?: string;
  }[];
  readonly button_text: string;
  readonly button_url: string;
  readonly footer_features: readonly string[];
}

export interface Upgrade {
  /** `running`, `done` until somebody has seen it, or `close`. */
  readonly status: string;
  readonly need_upgrade: boolean;
}

export interface Boot {
  /** REST root with a trailing slash, for example `https://site.test/wp-json/`. */
  readonly restRoot: string;
  readonly nonce: string;
  readonly version: string;
  readonly isPro: boolean;
  /**
   * weDocs Pro is on the site and waits for its license: there is no key, or it is not valid any
   * more. `hidden` for a user who cannot enter one, and is told nothing.
   */
  readonly proLock?: '' | 'missing' | 'inactive' | 'hidden';
  /** weDocs Pro is too old for this weDocs and paused. Null for a user who cannot update it. */
  readonly proUpdate?: {
    readonly title: string;
    readonly text: string;
    readonly url: string;
  } | null;
  /** Whether Dokan is active: its vendors have docs of their own. */
  readonly isDokan?: boolean;
  /** Whether there is another documentation plugin to bring docs over from. */
  readonly canMigrate?: boolean;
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
  /** What to say where weDocs Pro is needed. Null while it is there. */
  readonly offer?: Offer | null;
  /** How far an update of the database is. Null for a user who cannot start it. */
  readonly upgrade?: Upgrade | null;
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

/**
 * Whether to show what weDocs Pro would add: to buy it, or to enter its license.
 * @param boot
 * @param boot.isPro
 * @param boot.proLock
 */
export const showsPro = ( {
  isPro,
  proLock,
}: Pick< Boot, 'isPro' | 'proLock' > ): boolean =>
  ! isPro && proLock !== 'hidden';

export function useBoot(): Boot {
  return readBoot();
}
