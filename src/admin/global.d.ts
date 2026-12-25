// Side-effect stylesheet imports; webpack extracts them into app.css.
declare module '*.css';

interface Window {
  /** Boot data PHP prints on the admin page; read it through `useBoot`. */
  wedocsBoot?: import('./shared/hooks/useBoot').Boot;
  /** The shared layer published for the Pro add-on. */
  wedocs?: import('./shared/runtime/expose').WedocsRuntime;
}
