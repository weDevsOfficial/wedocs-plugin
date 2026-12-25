/** Numbers as people read them, in the language of the site. */

import { language } from './dates';

/**
 * A count, for example "1,234".
 * @param value
 */
export const count = ( value: number ): string =>
  new Intl.NumberFormat( language() ).format( value );

/**
 * A count for a small space, for example "1.2K".
 * @param value
 */
export const compact = ( value: number ): string =>
  new Intl.NumberFormat( language(), { notation: 'compact' } ).format( value );

/**
 * A share of a hundred, for example "87%".
 * @param value From 0 to 100.
 */
export const percent = ( value: number ): string =>
  new Intl.NumberFormat( language(), { style: 'percent' } ).format(
    value / 100
  );
