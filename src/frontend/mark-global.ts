/** `window.wedocsMark( element, words )`, for the searches of the site that are not made with React. */

import { markIn } from './mark';

( window as unknown as { wedocsMark: typeof markIn } ).wedocsMark = markIn;
