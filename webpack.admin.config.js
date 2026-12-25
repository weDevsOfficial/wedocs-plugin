/**
 * Build of the new admin app: src/admin to assets/dist.
 *
 * The old app, the blocks and the front end keep webpack.config.js and build
 * into the same folder, so neither config cleans it: `pnpm run build` empties
 * it once, before both.
 */

const fs = require( 'fs' );
const path = require( 'path' );
const CopyWebpackPlugin = require( 'copy-webpack-plugin' );

// wp-scripts copies every block.json and PHP file under its source folder into
// the output. Pointed at the app, nothing from src/blocks lands in assets/dist.
process.env.WP_SOURCE_PATH = 'src/admin';

const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

// plugin-ui is published as one finished file of 3.7 MB, with everything it
// can do inside. Built from the source it also ships, only the parts that are
// used end up in the app.
const pluginUi = fs.realpathSync(
  path.resolve( __dirname, 'node_modules/@wedevs/plugin-ui/src' )
);

// The loader wp-scripts itself uses, for files its own rule leaves out.
const fromScripts = ( name ) =>
  require.resolve( name, {
    paths: [
      path.dirname( require.resolve( '@wordpress/scripts/package.json' ) ),
    ],
  } );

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
  module: {
    ...defaultConfig.module,
    rules: [
      ...defaultConfig.module.rules,
      {
        test: /\.tsx?$/,
        include: pluginUi,
        // `@/` is its own source folder there.
        resolve: { alias: { '@': pluginUi } },
        use: {
          loader: fromScripts( 'babel-loader' ),
          options: {
            babelrc: false,
            configFile: false,
            presets: [ fromScripts( '@wordpress/babel-preset-default' ) ],
          },
        },
      },
    ],
  },
  resolve: {
    ...defaultConfig.resolve,
    alias: {
      ...defaultConfig.resolve.alias,
      '@wedevs/plugin-ui$': path.join( pluginUi, 'index.ts' ),
      // `src/admin/styles/app.css` has the styles.
      [ path.join( pluginUi, 'styles.css' ) ]: false,
      '@': path.resolve( __dirname, 'src/admin' ),
    },
  },
  optimization: {
    ...defaultConfig.optimization,
    splitChunks: {
      ...defaultConfig.optimization.splitChunks,
      chunks: 'all',
      cacheGroups: {
        ...defaultConfig.optimization.splitChunks.cacheGroups,
        // What the shell and Pro need of the packages. App.php loads it before
        // app.js. What only a screen needs loads with that screen.
        vendor: {
          test: /[\\/]node_modules[\\/]/,
          name: 'vendor',
          chunks: 'initial',
          enforce: true,
          priority: 30,
        },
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
