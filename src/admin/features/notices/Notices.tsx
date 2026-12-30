/** Above every screen, for administrators: an update of the database or of weDocs Pro that waits, its license, and a promotion. */

import { Button, toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { CircleArrowUp, DatabaseZap, Gift, KeyRound, X } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX, ReactNode } from 'react';
import { useLocation } from 'react-router-dom';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import { LinkButton } from '@/shared/components/LinkButton';
import { LICENSE_PATH } from '@/shared/components/Upgrade';
import { useBoot } from '@/shared/hooks/useBoot';
import type { ApiError } from '@/shared/utils/request';
import { noticesStore } from '@/stores/notices';

const CHECK_EVERY = 5000;

function Bar( {
  icon: Icon,
  title,
  text,
  action,
  onClose,
}: {
  readonly icon: LucideIcon;
  readonly title: string;
  readonly text: string;
  readonly action?: ReactNode;
  /** Left out, it stays until its reason is gone. */
  readonly onClose?: () => void;
} ): JSX.Element {
  return (
    <section
      data-testid="wedocs-notice"
      aria-label={ title }
      className="flex shrink-0 items-start gap-3 border-b border-border bg-accent px-5 py-3 md:px-6.5"
    >
      <Icon aria-hidden="true" className="mt-1 size-5 shrink-0 text-primary" />
      <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-2">
        <p className="min-w-0 flex-1 basis-60 text-sm leading-6">
          <span className="font-semibold">{ title }</span> { text }
        </p>
        { action }
      </div>
      { onClose ? (
        <Button
          data-testid="wedocs-notice-close"
          variant="ghost"
          size="icon-sm"
          aria-label={ __( 'Dismiss', 'wedocs' ) }
          onClick={ onClose }
        >
          <X aria-hidden="true" />
        </Button>
      ) : null }
    </section>
  );
}

function UpgradeNotice(): JSX.Element | null {
  const upgrade = useSelect(
    ( select ) => select( noticesStore ).getUpgrade(),
    []
  );
  const { checkUpgrade, startUpgrade, closeUpgrade } =
    useDispatch( noticesStore );
  const [ asking, setAsking ] = useState( false );
  const [ busy, setBusy ] = useState( false );
  const [ closed, setClosed ] = useState( false );
  const status = upgrade?.status;

  useEffect( () => {
    if ( status === 'running' ) {
      const timer = setInterval(
        // The next round asks again.
        () => checkUpgrade().catch( () => undefined ),
        CHECK_EVERY
      );
      return () => clearInterval( timer );
    }

    if ( status === 'done' ) {
      toast.success( __( 'The database is up to date.', 'wedocs' ) );
      closeUpgrade().catch( () => undefined );
    }

    return undefined;
  }, [ status, checkUpgrade, closeUpgrade ] );

  if ( ! upgrade?.need_upgrade || closed ) {
    return null;
  }

  const start = () => {
    setBusy( true );
    startUpgrade()
      .catch( ( { message }: ApiError ) => toast.error( message ) )
      .finally( () => {
        setBusy( false );
        setAsking( false );
      } );
  };

  return (
    <>
      <Bar
        icon={ DatabaseZap }
        title={ __( 'weDocs has to update your database.', 'wedocs' ) }
        text={
          status === 'running'
            ? __(
                'It is being updated in the background. You can go on working.',
                'wedocs'
              )
            : __(
                'Until then, some things may not work as you expect.',
                'wedocs'
              )
        }
        action={
          <Button
            data-testid="wedocs-notice-upgrade"
            size="sm"
            disabled={ status === 'running' }
            onClick={ () => setAsking( true ) }
          >
            { status === 'running'
              ? __( 'Updating…', 'wedocs' )
              : __( 'Update now', 'wedocs' ) }
          </Button>
        }
        onClose={ () => setClosed( true ) }
      />
      <ConfirmDialog
        open={ asking }
        title={ __( 'Update the database?', 'wedocs' ) }
        description={ __(
          'Make a backup of your site first: this cannot be undone.',
          'wedocs'
        ) }
        confirm={ __( 'Update now', 'wedocs' ) }
        busy={ busy }
        onConfirm={ start }
        onClose={ () => setAsking( false ) }
      />
    </>
  );
}

// An older weDocs Pro is paused until it is updated. The other admin pages have a notice for it.
function ProUpdateNotice(): JSX.Element | null {
  const { proUpdate } = useBoot();

  return proUpdate ? (
    <Bar
      icon={ CircleArrowUp }
      title={ proUpdate.title }
      text={ proUpdate.text }
      action={
        <LinkButton
          data-testid="wedocs-notice-pro-update"
          size="sm"
          href={ proUpdate.url }
        >
          { __( 'Update now', 'wedocs' ) }
        </LinkButton>
      }
    />
  ) : null;
}

// weDocs Pro keeps its features back until it has a license.
function LicenseNotice(): JSX.Element | null {
  const { proLock } = useBoot();
  const { pathname } = useLocation();

  if ( ! proLock || proLock === 'hidden' || pathname === LICENSE_PATH ) {
    return null;
  }

  return (
    <Bar
      icon={ KeyRound }
      { ...( proLock === 'inactive'
        ? {
            title: __(
              'Your weDocs Pro license is not active any more.',
              'wedocs'
            ),
            text: __(
              'Its features are off, also on your site. Nothing you made is lost.',
              'wedocs'
            ),
          }
        : {
            title: __( 'weDocs Pro waits for its license.', 'wedocs' ),
            text: __(
              'Enter your key to turn on its features, updates and support.',
              'wedocs'
            ),
          } ) }
      action={
        <LinkButton
          data-testid="wedocs-notice-license"
          size="sm"
          to={ LICENSE_PATH }
        >
          { proLock === 'inactive'
            ? __( 'Check license', 'wedocs' )
            : __( 'Activate license', 'wedocs' ) }
        </LinkButton>
      }
    />
  );
}

function PromotionNotice(): JSX.Element | null {
  const promotion = useSelect(
    ( select ) => select( noticesStore ).getPromotion(),
    []
  );
  const { loadPromotion, hidePromotion } = useDispatch( noticesStore );

  useEffect( () => {
    // Nobody misses it.
    loadPromotion().catch( () => undefined );
  }, [ loadPromotion ] );

  return promotion ? (
    <Bar
      icon={ Gift }
      title={ promotion.title }
      text={ promotion.content }
      action={
        promotion.action_url ? (
          <LinkButton size="sm" href={ promotion.action_url } external>
            { promotion.action_title || __( 'Learn more', 'wedocs' ) }
          </LinkButton>
        ) : null
      }
      onClose={ () => void hidePromotion() }
    />
  ) : null;
}

export function Notices(): JSX.Element {
  return (
    <>
      <ProUpdateNotice />
      { /* The server gives the state of the update to administrators only. */ }
      { useBoot().upgrade ? (
        <>
          <UpgradeNotice />
          <LicenseNotice />
          <PromotionNotice />
        </>
      ) : null }
    </>
  );
}
