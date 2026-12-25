/** Dates as people read them, in the language of the site. Every date comes in as ISO 8601 with a time zone. */

import { readBoot } from '@/shared/hooks/useBoot';

// `de_DE_formal` is a WordPress locale, not a language tag: `Intl` wants `de-DE`.
export function language(): string {
  return readBoot().locale.split( '_' ).slice( 0, 2 ).join( '-' );
}

const UNITS = [
  [ 'year', 31536000 ],
  [ 'month', 2592000 ],
  [ 'day', 86400 ],
  [ 'hour', 3600 ],
  [ 'minute', 60 ],
  [ 'second', 1 ],
] as const;

/**
 * The time since `date` in its largest unit, for example "17 hr" or "3 days".
 * @param date
 */
export function timeSince( date: string ): string {
  const seconds = Math.max(
    1,
    Math.floor( ( Date.now() - new Date( date ).getTime() ) / 1000 )
  );
  const [ unit, size ] =
    UNITS.find( ( [ , length ] ) => seconds >= length ) ?? UNITS[ 5 ];

  return new Intl.NumberFormat( language(), {
    style: 'unit',
    unit,
    unitDisplay: 'short',
  } ).format( Math.floor( seconds / size ) );
}

/**
 * Date and time, for example "Dec 2, 2026, 6:40 PM".
 * @param date
 */
export function dateTime( date: string ): string {
  return new Intl.DateTimeFormat( language(), {
    dateStyle: 'medium',
    timeStyle: 'short',
  } ).format( new Date( date ) );
}

/**
 * The date alone, for example "Dec 2, 2026".
 * @param date
 */
export function day( date: string ): string {
  return new Intl.DateTimeFormat( language(), { dateStyle: 'medium' } ).format(
    new Date( date )
  );
}
