/**
 * PostCSS for the admin app only. postcss-loader takes the config nearest
 * to the stylesheet, so files under `src/admin` use this one and the blocks
 * the config at the plugin root, whose two plugins rewrite selectors for their
 * `.wedocs-document` scope.
 */

const path = require( 'path' );

const APP_ROOT = '.pui-root';

/**
 * Tailwind writes two things at document level wherever the stylesheet nests
 * its imports: the theme variables on `:root` and, for browsers without
 * `@property`, the `--tw-*` defaults on `*`. This moves both under the app
 * root, so the stylesheet sets nothing on wp-admin around the app.
 *
 * `fullscreen.css` is the one file that is meant to reach wp-admin.
 */
const scopeToAppRoot = () => ( {
  postcssPlugin: 'wedocs-scope-to-app-root',
  OnceExit( root ) {
    if ( path.basename( root.source.input.file ) === 'fullscreen.css' ) {
      return;
    }

    root.walkRules( ( rule ) => {
      if (
        rule.parent.type === 'atrule' &&
        /keyframes$/.test( rule.parent.name )
      ) {
        return;
      }

      const scoped = rule.selectors.flatMap( ( selector ) => {
        if ( selector.includes( APP_ROOT ) ) {
          return selector;
        }

        if ( selector === ':root' || selector === ':host' ) {
          return APP_ROOT;
        }

        // `*` and the pseudo-elements: the app root itself, and everything in it.
        return [
          `${ APP_ROOT }${ selector === '*' ? '' : selector }`,
          `${ APP_ROOT } ${ selector }`,
        ];
      } );

      rule.selectors = [ ...new Set( scoped ) ];

      // Written for right to left already. The build turns the rest around
      // for app-rtl.css, and these with it.
      if ( rule.selector.includes( ':dir(rtl)' ) ) {
        rule.before( '/*rtl:ignore*/' );
      }
    } );
  },
} );
scopeToAppRoot.postcss = true;

/**
 * Tailwind writes `group-has-*` as `.utility:is(.group:has(…) *)`. Browsers
 * cannot tell which elements that is about, so they work out the style of the
 * whole page again for every element that is added or removed: 0.17 seconds with
 * 300 docs on the board, several times in one drag. The same rule with the group
 * in front, `.group:has(…) .utility`, touches only the elements with that utility.
 */
const GROUP_HAS =
  /:is\((:where\(\.group(?:\\.|[\w-])*\):has\((?:[^()]|\([^()]*\))*\)) \*\)/;

const groupBeforeUtility = () => ( {
  postcssPlugin: 'wedocs-group-before-utility',
  OnceExit( root ) {
    root.walkRules( GROUP_HAS, ( rule ) => {
      rule.selectors = rule.selectors.map( ( selector ) => {
        const [ whole, group ] = selector.match( GROUP_HAS ) ?? [];

        return group
          ? selector
              .replace( whole, '' )
              .replace( `${ APP_ROOT } `, `${ APP_ROOT } ${ group } ` )
          : selector;
      } );
    } );
  },
} );
groupBeforeUtility.postcss = true;

module.exports = {
  plugins: [
    require( '@tailwindcss/postcss' ),
    scopeToAppRoot,
    groupBeforeUtility,
  ],
};
