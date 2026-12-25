/**
 * Build of the new admin app: src/admin to assets/dist.
 *
 * The old app, the blocks and the front end keep webpack.config.js and build
 * into the same folder, so neither config cleans it: `pnpm run build` empties
 * it once, before both.
 */

const path = require( 'path' );
const CopyWebpackPlugin = require( 'copy-webpack-plugin' );

// wp-scripts copies every block.json and PHP file under its source folder into
// the output. Pointed at the app, nothing from src/blocks lands in assets/dist.
process.env.WP_SOURCE_PATH = 'src/admin';

const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
  ...defaultConfig,
  entry: {
    app: path.resolve( __dirname, 'src/admin/index.tsx' ),
  },
  output: {
    ...defaultConfig.output,
    path: path.resolve( __dirname, 'assets/dist' ),
    clean: false,
    // Prefixed: the old app has an entry named faq, and so has this app a screen.
    chunkFilename: 'app-[name].js?ver=[chunkhash]',
    // Lazy screen chunks load from wherever app.js was served.
    publicPath: 'auto',
  },
  plugins: [
    ...defaultConfig.plugins,
    // The font's licence has to travel with the font files.
    new CopyWebpackPlugin( {
      patterns: [
        {
          from: require.resolve(
            '@fontsource-variable/plus-jakarta-sans/LICENSE'
          ),
          to: 'fonts/OFL.txt',
          toType: 'file',
        },
      ],
    } ),
  ],
  resolve: {
    ...defaultConfig.resolve,
    alias: {
      ...defaultConfig.resolve.alias,
      '@': path.resolve( __dirname, 'src/admin' ),
    },
  },
  optimization: {
    ...defaultConfig.optimization,
    // One shared chunk for the design system and the router, so app.js
    // stays small and a screen chunk holds only that screen.
    splitChunks: {
      ...defaultConfig.optimization.splitChunks,
      chunks: 'all',
      name: 'vendor',
      cacheGroups: {
        ...defaultConfig.optimization.splitChunks.cacheGroups,
        // Only the FAQ screen has a text editor; the others do not load it.
        editor: {
          test: /[\\/]node_modules[\\/](@tiptap|prosemirror-|linkifyjs|orderedmap|rope-sequence|w3c-keyname)/,
          name: 'editor',
          chunks: 'async',
          priority: 20,
        },
      },
    },
  },
};
