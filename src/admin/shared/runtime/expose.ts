/**
 * Publishes the app's shared layer as `window.wedocs`.
 *
 * weDocs Pro renders inside this app: its screens are routes this router
 * mounts. That only works when both plugins run the same instance of the
 * design system, the router, the `wedocs/me` store and the request layer. A
 * second bundled copy fails quietly: toasts go to a toaster nothing mounted,
 * `useCan` reads an empty store, `request()` loses its middlewares and router
 * hooks throw outside a router. So free publishes one instance of each and
 * Pro builds against it with webpack externals.
 *
 * This is a published contract, pinned by `tests/js/runtime.test.ts`. Adding
 * to it is free; renaming or removing a key breaks installed add-ons.
 */

import * as ui from '@wedevs/plugin-ui';
import {
  Link,
  useNavigate,
  useParams,
  useSearchParams,
} from 'react-router-dom';

import { CapabilityGate } from '@/shared/components/CapabilityGate';
import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { ProBadge } from '@/shared/components/ProBadge';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { useBoot } from '@/shared/hooks/useBoot';
import { useCan } from '@/shared/hooks/useCan';
import { request, restPath } from '@/shared/utils/request';

const runtime = {
  /** The design system, one instance, already themed by this app. */
  ui,
  components: {
    CapabilityGate,
    EmptyState,
    LinkButton,
    PageBody,
    PageHeader,
    ProBadge,
    TableSkeleton,
  },
  hooks: { useBoot, useCan },
  utils: { request, restPath },
  router: { Link, useNavigate, useParams, useSearchParams },
};

export type WedocsRuntime = typeof runtime;

export function exposeRuntime(): void {
  window.wedocs = runtime;
}
