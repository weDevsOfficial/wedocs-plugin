/**
 * PostCSS for the site frontend: every rule goes under `.wedocs-frontend`,
 * with the weight of an ID.
 *
 * The parts stand in a theme that may style `button`, `.entry-content a` or
 * `#content ul`. The ID in `:not()` matches nothing and only adds weight, so
 * the kit wins over such rules without `!important`, and a site owner can
 * still overrule it with one.
 *
 * Tailwind is here for its theme and `@apply`. Its base layer is not loaded:
 * it would restyle the theme around the parts.
 */

const ROOT = '.wedocs-frontend';
const HEAVY_ROOT = `${ ROOT }:not(#_)`;

const scopeToFrontend = () => ( {
  postcssPlugin: 'wedocs-scope-to-frontend',
  OnceExit( root ) {
    root.walkRules( ( rule ) => {
      if (
        rule.parent.type === 'rule' ||
        ( rule.parent.type === 'atrule' &&
          /keyframes$/.test( rule.parent.name ) )
      ) {
        return;
      }

      rule.selectors = rule.selectors.map( ( selector ) => {
        // The tokens keep their light weight, so the site can set its own.
        if ( selector === ROOT ) {
          return selector;
        }

        return selector.includes( ROOT )
          ? selector.replace( ROOT, HEAVY_ROOT )
          : `${ HEAVY_ROOT } ${ selector }`;
      } );
    } );
  },
} );
scopeToFrontend.postcss = true;

module.exports = {
  plugins: [ require( '@tailwindcss/postcss' ), scopeToFrontend ],
};
