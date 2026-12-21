const mix = require('laravel-mix');
const webpack = require('webpack');
const path = require('path');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

mix
  .js('resources/js/app.js', 'public/js').vue({
    version: 3,
    options: {
      compilerOptions: {
        isCustomElement: (tag) => tag.startsWith('trix-'),
      },
    },
  })
  .sass('resources/sass/app.scss', 'public/css')
  .webpackConfig({
    output: { chunkFilename: 'js/[chunkhash].js' },
    plugins: [
      new webpack.DefinePlugin({
        __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: 'false',
      }),
    ],
    resolve: {
      alias: {
        '@': path.resolve('resources/js'),
        'vue$': 'vue/dist/vue.esm-bundler.js'
      }
    }
  })
  .sourceMaps();

if (mix.inProduction()) {
  mix.version();
}
