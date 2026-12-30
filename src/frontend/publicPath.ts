/**
 * Where the files of the parts load from. Webpack would derive it from the
 * address of this script, which is another one when a cache plugin joins the
 * scripts of a page.
 */
import { config } from './config';

/* eslint-disable camelcase, prefer-const, @typescript-eslint/no-unused-vars -- the name and the assignment are webpack's. */
declare let __webpack_public_path__: string;

__webpack_public_path__ = config.assets;

export {};
