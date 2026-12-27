/**
 * Build of the site frontend: src/frontend to assets/dist.
 *
 * `site` is the runtime with its stylesheet and `single-doc` the look of the
 * single doc page. The classic build has an entry named `frontend`, so no file
 * here may be called that. As with the admin app, nothing is cleaned.
 */

const path = require( 'path' );

// Keeps wp-scripts from copying the blocks, see webpack.admin.config.js.
process.env.WP_SOURCE_PATH = 'src/frontend';

const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
  ...defaultConfig,
  entry: {
    site: path.resolve( __dirname, 'src/frontend/index.ts' ),
    'single-doc': path.resolve( __dirname, 'src/frontend/single-doc.ts' ),
    mark: path.resolve( __dirname, 'src/frontend/mark-global.ts' ),
    // Stylesheets of the templates, each only on a page that uses it.
    'home-help-desk': path.resolve(
      __dirname,
      'src/frontend/styles/home-help-desk.css'
    ),
    'home-directory': path.resolve(
      __dirname,
      'src/frontend/styles/home-directory.css'
    ),
    'home-tiles': path.resolve(
      __dirname,
      'src/frontend/styles/home-tiles.css'
    ),
    'article-compact': path.resolve(
      __dirname,
      'src/frontend/styles/article-compact.css'
    ),
    'article-reader': path.resolve(
      __dirname,
      'src/frontend/styles/article-reader.css'
    ),
  },
  output: {
    ...defaultConfig.output,
    path: path.resolve( __dirname, 'assets/dist' ),
    clean: false,
    chunkFilename: 'site-[name].js?ver=[chunkhash]',
    // Add-ons can bring a webpack runtime of their own onto the page.
    uniqueName: 'wedocs-frontend',
  },
};
