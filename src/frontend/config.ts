/**
 * What PHP prints before the runtime: `Frontend\Renderer::config()`.
 */
export interface Config {
  assets: string;
  rest: string;
  nonce: string;
  user: { name: string; email: string } | null;
  text: Record< string, string >;
}

declare global {
  interface Window {
    wedocsFrontend: Config;
  }
}

export const config = window.wedocsFrontend;

export const text = ( name: string ): string => config.text[ name ] ?? '';
