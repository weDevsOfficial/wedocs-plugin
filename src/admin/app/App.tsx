/** The root of the admin app: the providers around the hash router. */

import type { JSX } from 'react';
import { RouterProvider } from 'react-router-dom';

import { Providers } from './Providers';
import { getRouter } from './router';

export default function App(): JSX.Element {
  return (
    <Providers>
      <RouterProvider router={ getRouter() } />
    </Providers>
  );
}
