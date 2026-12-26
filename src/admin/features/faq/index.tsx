/** The FAQ route: the screen with the groups of the site, and what each action does. */

import { toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { useEffect } from 'react';
import type { JSX } from 'react';

import type { ApiError } from '@/shared/utils/request';
import { faqStore } from '@/stores/faq';

import { FaqScreen } from './FaqScreen';

/**
 * Reports a change that shows at once and could not be saved.
 * @param saved
 */
const report = ( saved: Promise< void > ): void => {
  saved.catch( ( { message }: ApiError ) => toast.error( message ) );
};

export default function FaqPage(): JSX.Element {
  const { groups, error } = useSelect( ( select ) => {
    const store = select( faqStore );
    return { groups: store.getGroups(), error: store.getError() };
  }, [] );
  const {
    load,
    moveQuestion,
    orderGroups,
    setActive,
    saveGroup,
    duplicateGroup,
    deleteGroup,
    saveQuestion,
    deleteQuestion,
    loadQuestion,
  } = useDispatch( faqStore );

  // On every visit: somebody else may have changed them. The ones the store
  // still has stay on screen meanwhile.
  useEffect( () => void load(), [ load ] );

  return (
    <FaqScreen
      groups={ groups }
      error={ error }
      onRetry={ () => void load() }
      onMoveQuestion={ ( ...move ) => report( moveQuestion( ...move ) ) }
      onOrderGroups={ ( order ) => report( orderGroups( order ) ) }
      onSetActive={ ( id, active ) => report( setActive( id, active ) ) }
      onSaveGroup={ saveGroup }
      onDuplicateGroup={ ( id ) =>
        report(
          duplicateGroup( id ).then(
            () => void toast.success( __( 'Group duplicated.', 'wedocs' ) )
          )
        )
      }
      onDeleteGroup={ deleteGroup }
      onSaveQuestion={ saveQuestion }
      onDeleteQuestion={ deleteQuestion }
      onLoadQuestion={ loadQuestion }
    />
  );
}
