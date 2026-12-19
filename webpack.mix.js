const mix = require('laravel-mix');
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
  .js('resources/js/app.js', 'public/js').vue({ version: 3 })
  .sass('resources/sass/app.scss', 'public/css')
  .webpackConfig({
    output: { chunkFilename: 'js/[chunkhash].js' },
    resolve: {
      alias: {
        '@': path.resolve('resources/js'),
        // The application mounts on an in-DOM template (#app in the blade
        // layouts), so the full Vue build with the runtime compiler is
        // required instead of the runtime-only one.
        'vue$': 'vue/dist/vue.esm-bundler.js'
      }
    }
  })
  .sourceMaps();

if (mix.inProduction()) {
  mix.version();
}
