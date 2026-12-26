/**
 * Unit tests of the new admin app (`pnpm run test:admin`), on the Jest setup
 * that wp-scripts ships.
 */

const path = require( 'path' );
const base = require( '@wordpress/scripts/config/jest-unit.config' );

module.exports = {
  ...base,
  rootDir: path.resolve( __dirname, '..', '..' ),
  testMatch: [ '<rootDir>/tests/js/**/*.test.[jt]s?(x)' ],
  setupFiles: [ '<rootDir>/tests/js/setup.js' ],
  moduleNameMapper: {
    '^@/(.*)$': '<rootDir>/src/admin/$1',
    'plugin-ui/src/components/ui/direction$': '<rootDir>/tests/js/direction.js',
  },
};
