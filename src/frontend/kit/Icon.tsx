// Drawings of the icons. `Frontend\Kit::ICONS` has the ones of the first screen.
const ICONS = {
  search: 'M21 21l-4.35-4.35M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
  chevron: 'M6 9l6 6 6-6',
  prev: 'M15 18l-6-6 6-6',
  next: 'M9 18l6-6-6-6',
  info: 'M12 16v-4M12 8h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
  doc: 'M14 3v5h5M9 13h6M9 17h4M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z',
  close: 'M18 6L6 18M6 6l12 12',
};

export type IconName = keyof typeof ICONS;

// An icon. It is decoration: what it stands next to has the name.
export function Icon( { name }: { name: IconName } ) {
  return (
    <svg
      className={ `wedocs-fe-icon wedocs-fe-icon--${ name }` }
      viewBox="0 0 24 24"
      aria-hidden="true"
    >
      <path d={ ICONS[ name ] } />
    </svg>
  );
}
