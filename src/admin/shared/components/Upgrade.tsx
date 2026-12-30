/** The window that every click on something of weDocs Pro opens while it is not there. */

import {
  CrownIcon,
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { Check } from 'lucide-react';
import { createContext, useContext, useState } from 'react';
import type { JSX, ReactNode } from 'react';
import { useNavigate } from 'react-router-dom';

import { useBoot } from '@/shared/hooks/useBoot';

import { LinkButton } from './LinkButton';
import { UpgradeSlides } from './UpgradeSlides';

/** The screen of weDocs Pro for its key. */
export const LICENSE_PATH = '/license';

const UPGRADE_URL =
  'https://wedocs.co/pricing/?utm_source=wp-admin&utm_medium=admin-app&utm_campaign=upgrade';

const Upgrade = createContext< ( label?: string ) => void >( () => {} );

/** Opens the window. Give it the name of what was clicked. */
export const useUpgrade = () => useContext( Upgrade );

const partOfPro = ( label: string ): string =>
  /* translators: %s: name of a screen, a setting or a template, for example "Changelogs". */
  sprintf( __( '%s is part of weDocs Pro', 'wedocs' ), label );

/**
 * Lies over a picture of something in weDocs Pro, so that a click anywhere on it opens the window.
 * The box around it has to be `relative`.
 * @param root0
 * @param root0.label
 * @param root0.testId
 * @param root0.quiet
 */
export function ProCover( {
  label,
  testId,
  quiet = false,
}: {
  readonly label: string;
  readonly testId: string;
  /** Another button beside it does the same: the keyboard needs only that one. */
  readonly quiet?: boolean;
} ): JSX.Element {
  const upgrade = useUpgrade();

  return (
    <button
      type="button"
      data-testid={ testId }
      aria-label={ partOfPro( label ) }
      aria-hidden={ quiet || undefined }
      tabIndex={ quiet ? -1 : undefined }
      onClick={ () => upgrade( label ) }
      className="absolute inset-0 size-full cursor-pointer rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-ring"
    />
  );
}

export function UpgradeProvider( {
  children,
}: {
  readonly children: ReactNode;
} ): JSX.Element {
  // The site can change its words with the PHP filter `wedocs_upgrade_popup_content`.
  const { offer, proLock } = useBoot();
  const navigate = useNavigate();
  const [ isOpen, setOpen ] = useState( false );
  // It stays while the window closes.
  const [ label, setLabel ] = useState< string >();
  const close = () => setOpen( false );

  return (
    <Upgrade.Provider
      value={ ( name ) => {
        // Pro is here: what it needs is its license. Who cannot enter one is told nothing.
        if ( proLock ) {
          if ( proLock !== 'hidden' ) {
            navigate( LICENSE_PATH );
          }

          return;
        }

        setLabel( name );
        setOpen( true );
      } }
    >
      { children }
      <Dialog open={ isOpen } onOpenChange={ setOpen }>
        <DialogContent
          data-testid="wedocs-upgrade"
          className="max-h-[calc(100dvh-2rem)] gap-0 overflow-y-auto bg-card p-0 sm:max-w-2xl md:max-w-4xl"
        >
          <div className="flex items-center gap-4 md:pe-8">
            <div className="min-w-0 flex-1">
              <DialogHeader className="gap-0 px-6 pt-7 text-start sm:px-8">
                <span className="mb-4 flex size-11 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                  <CrownIcon className="size-6" />
                </span>
                { label ? (
                  <p className="text-sm leading-6 font-medium text-primary">
                    { partOfPro( label ) }
                  </p>
                ) : null }
                <DialogTitle className="text-2xl leading-8 font-semibold text-foreground">
                  { offer?.title || __( 'Upgrade to', 'wedocs' ) } weDocs Pro
                </DialogTitle>
                <DialogDescription className="mt-1 text-[15px] leading-6 text-muted-foreground">
                  { offer?.subtitle }
                </DialogDescription>
              </DialogHeader>
              <div className="px-6 py-6 sm:px-8">
                <ul className="grid gap-y-3 text-sm leading-6">
                  { offer?.features?.map( ( { title, description }, index ) => (
                    <li key={ index } className="flex items-start gap-2.5">
                      <Check
                        aria-hidden="true"
                        className="mt-1 size-4 shrink-0 text-success"
                      />
                      <span className="min-w-0">
                        <span className="font-medium">{ title }</span>
                        { title && description ? ' ' : null }
                        { description }
                      </span>
                    </li>
                  ) ) }
                </ul>
                <div className="mt-6 flex flex-wrap gap-3">
                  <LinkButton
                    data-testid="wedocs-upgrade-buy"
                    href={ offer?.button_url || UPGRADE_URL }
                    external
                  >
                    { offer?.button_text || __( 'Upgrade to Pro', 'wedocs' ) }
                  </LinkButton>
                  <LinkButton
                    data-testid="wedocs-upgrade-more"
                    to="/premium"
                    variant="outline"
                    onClick={ close }
                  >
                    { __( 'See what is in it', 'wedocs' ) }
                  </LinkButton>
                </div>
              </div>
            </div>
            <UpgradeSlides />
          </div>
          { offer?.footer_features?.length ? (
            <ul className="mx-6 mb-6 flex flex-wrap gap-x-6 gap-y-1.5 border-t border-border pt-4 sm:mx-8 text-[13px] leading-6 text-muted-foreground">
              { offer.footer_features.map( ( line, index ) => (
                <li key={ index }>{ line }</li>
              ) ) }
            </ul>
          ) : null }
        </DialogContent>
      </Dialog>
    </Upgrade.Provider>
  );
}
