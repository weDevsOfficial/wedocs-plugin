import { useState } from 'react';
import type { FormEvent } from 'react';

import { config, text } from '../config';
import { Button, Dialog, Input, Textarea } from '../kit';
import { request } from '../request';

export interface HelpProps {
  /** ID of the doc the mail is about. */
  doc: number;
}

// The form that mails the owner of the docs.
export default function Help( {
  doc,
  onClose,
}: HelpProps & { onClose: () => void } ) {
  const [ state, setState ] = useState< 'open' | 'sending' | 'sent' >( 'open' );
  const [ error, setError ] = useState( '' );

  const send = async ( event: FormEvent< HTMLFormElement > ) => {
    event.preventDefault();

    const data = Object.fromEntries( new FormData( event.currentTarget ) );

    setState( 'sending' );
    setError( '' );

    try {
      await request( `/feedback/${ doc }/mail`, { data } );
      setState( 'sent' );
    } catch ( reason ) {
      setState( 'open' );
      setError( ( reason as Error ).message );
    }
  };

  return (
    <Dialog title={ text( 'helpTitle' ) } onClose={ onClose }>
      { state === 'sent' ? (
        <p className="wedocs-fe-note" role="status">
          { text( 'sent' ) }
        </p>
      ) : (
        <form className="wedocs-fe-form" onSubmit={ send }>
          { error && (
            <p className="wedocs-fe-note wedocs-fe-note--error" role="alert">
              { error }
            </p>
          ) }
          <Input
            label={ text( 'name' ) }
            name="name"
            autoComplete="name"
            defaultValue={ config.user?.name }
            maxLength={ 200 }
            required
            data-autofocus
          />
          { /* The server takes the address of a user from the account. */ }
          <Input
            label={ text( 'email' ) }
            name="email"
            type="email"
            autoComplete="email"
            defaultValue={ config.user?.email }
            disabled={ !! config.user }
            required
          />
          <Input
            label={ text( 'subject' ) }
            name="subject"
            maxLength={ 200 }
            required
          />
          <Textarea label={ text( 'message' ) } name="message" required />
          <Button type="submit" disabled={ state === 'sending' }>
            { text( 'send' ) }
          </Button>
        </form>
      ) }
    </Dialog>
  );
}
