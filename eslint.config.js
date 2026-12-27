import js from '@eslint/js';
import globals from 'globals';

export default [
  { ignores: ['**/vendor/**', '**/dist/**', 'test-results/**'] },
  js.configs.recommended,
  {
    languageOptions: { globals: { ...globals.browser, prestashop: 'readonly' } },
    rules: {
      'max-lines': ['error', 300],
      'max-lines-per-function': ['error', 60],
      'no-console': 'error',
      'no-eval': 'error',
      eqeqeq: 'error',
    },
  },
  { files: ['*.config.js', 'bin/**', 'tests/**'], languageOptions: { globals: globals.node } },
];
