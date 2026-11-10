import vueTsEslintConfig from '@vue/eslint-config-typescript';
import prettier from 'eslint-config-prettier';
import pluginVue from 'eslint-plugin-vue';

export default [
  {
    ignores: [
      'vendor/**',
      'node_modules/**',
      'public/**',
      'bootstrap/ssr/**',
      'resources/js/actions/**',
      'resources/js/components/ui/**',
      'resources/js/routes/**',
      'resources/js/wayfinder/**'
    ]
  },
  ...pluginVue.configs['flat/recommended'],
  ...vueTsEslintConfig(),
  prettier
];
