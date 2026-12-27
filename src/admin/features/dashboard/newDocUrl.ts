/**
 * Address of a new doc that has its title already.
 * @param admin
 * @param title
 */
export const newDocUrl = ( admin: string, title: string ): string =>
  `${ admin }post-new.php?post_type=docs&post_title=${ encodeURIComponent(
    title
  ) }`;
