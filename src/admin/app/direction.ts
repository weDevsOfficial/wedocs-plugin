/**
 * Tells the design system which way the page is read: in its menus, tabs and
 * groups of buttons the arrow keys go by that. plugin-ui has the part and does
 * not export it. The build makes the app from the source of plugin-ui
 * (webpack.admin.config.js), so it is there; for TypeScript that is no module.
 */

import type { ComponentType, ReactNode } from 'react';

declare const require: ( path: string ) => {
  readonly DirectionProvider: ComponentType< {
    readonly direction: 'ltr' | 'rtl';
    readonly children: ReactNode;
  } >;
};

export const {
  DirectionProvider,
} = require( '../../../node_modules/@wedevs/plugin-ui/src/components/ui/direction' );
