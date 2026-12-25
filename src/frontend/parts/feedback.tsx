import { useState } from 'react';

import { text } from '../config';
import { openHelp } from '../dialogs/open';
import { Button, Card } from '../kit';
import type { PartProps } from '../mount';
import { request } from '../request';

/** What `Frontend\FeedbackPart::data()` answers. */
interface Data {
  doc: number;
  help: boolean;
  votes: { vote: string; label: string; count: string; title: string }[];
  text: { question: string; stuck: string; help: string };
}

// The vote on a doc and the way to the help form. The PHP drawing is `Frontend\FeedbackPart`.
export default function Feedback( { data }: PartProps< Data > ) {
  const [ sending, setSending ] = useState( false );
  // The thanks, or what went wrong.
  const [ answer, setAnswer ] = useState( '' );
  const [ voted, setVoted ] = useState( false );

  const send = async ( vote: string ) => {
    setSending( true );

    try {
      const { message } = await request< { message: string } >(
        `/feedback/${ data.doc }/vote`,
        { data: { vote } }
      );

      setAnswer( message );
      setVoted( true );
    } catch ( reason ) {
      setAnswer( ( reason as Error ).message );
    }

    setSending( false );
  };

  return (
    <Card className="wedocs-fe-feedback" data-testid="wedocs-feedback">
      { data.votes.length > 0 && (
        <div className="wedocs-fe-feedback__row">
          <p
            className="wedocs-fe-feedback__text"
            role={ answer ? 'status' : undefined }
            data-testid="wedocs-feedback-message"
          >
            { answer || data.text.question }
          </p>
          { ! voted && (
            <div className="wedocs-fe-feedback__votes">
              { data.votes.map( ( { vote, label, count, title } ) => (
                <Button
                  key={ vote }
                  variant="secondary"
                  title={ title }
                  data-testid={ `wedocs-feedback-vote-${ vote }` }
                  disabled={ sending }
                  onClick={ () => send( vote ) }
                >
                  <span className="wedocs-fe-btn__label">{ label }</span>
                  { count && (
                    <span className="wedocs-fe-badge">{ count }</span>
                  ) }
                </Button>
              ) ) }
            </div>
          ) }
        </div>
      ) }
      { data.help && (
        <div className="wedocs-fe-feedback__row">
          <p className="wedocs-fe-feedback__text">{ data.text.stuck }</p>
          <Button
            variant="ghost"
            data-testid="wedocs-feedback-help"
            onClick={ () =>
              openHelp( { doc: data.doc } ).catch( () =>
                setAnswer( text( 'error' ) )
              )
            }
          >
            { data.text.help }
          </Button>
        </div>
      ) }
    </Card>
  );
}
