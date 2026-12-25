/**
 * PostCSS for the new admin app only. postcss-loader takes the config nearest
 * to the stylesheet, so files under `src/admin` use this one and the old app
 * keeps the config at the plugin root, whose two plugins rewrite selectors for
 * its `.wedocs-document` scope.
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
    } );
  },
} );
scopeToAppRoot.postcss = true;

module.exports = {
  plugins: [ require( '@tailwindcss/postcss' ), scopeToAppRoot ],
};
