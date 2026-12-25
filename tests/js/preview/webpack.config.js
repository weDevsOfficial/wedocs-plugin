/**
 * Builds board.tsx, the sample docs of the preview, into a cache folder that
 * git ignores. The app itself is not rebuilt: the preview runs the real files
 * in assets/dist, and this bundle takes the design system and the router from
 * `window.wedocs`, as an add-on does.
 */

const path = require( 'path' );
const config = require( '../../../webpack.admin.config' );

module.exports = {
  ...config,
  entry: { board: path.resolve( __dirname, 'board.tsx' ) },
  output: {
    ...config.output,
    path: path.resolve(
      __dirname,
      '../../../node_modules/.cache/wedocs-preview'
    ),
  },
  externals: {
    '@wedevs/plugin-ui': [ 'wedocs', 'ui' ],
    'react-router-dom': [ 'wedocs', 'router' ],
  },
  optimization: { ...config.optimization, splitChunks: false },
};
