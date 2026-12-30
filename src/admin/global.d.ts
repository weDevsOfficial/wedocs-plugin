// Side-effect stylesheet imports; webpack extracts them into app.css.
declare module '*.css';

/** The address of the file. */
declare module '*.png' {
  const url: string;
  export default url;
}
declare module '*.svg' {
  const url: string;
  export default url;
}

interface Window {
  /** Boot data PHP prints on the admin page; read it through `useBoot`. */
  wedocsBoot?: import('./shared/hooks/useBoot').Boot;
  /** The shared layer published for the Pro add-on. */
  wedocs?: import('./shared/runtime/expose').WedocsRuntime;
  /** The media library of WordPress, on a page that has loaded it. */
  wp?: {
    media?: ( options: {
      title: string;
      button?: { text: string };
      library: { type: string };
      multiple: boolean;
    } ) => {
      on: ( event: 'select' | 'close', callback: () => void ) => void;
      open: () => void;
      state: () => {
        get: ( name: 'selection' ) => {
          first: () => { toJSON: () => { id: number; url: string } };
        };
      };
    };
  };
}
