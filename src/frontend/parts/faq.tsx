import { useState } from 'react';

import { Accordion, AccordionItem } from '../kit';
import type { PartProps } from '../mount';

/** What `Frontend\FaqPart::data()` answers. */
interface Data {
  groups: {
    id: number;
    name: string;
    icon: string;
    items: { id: number; question: string; open: boolean }[];
  }[];
  text: { title: string };
}

// The FAQs, `[wedocs_faq]`. The PHP drawing is `Frontend\FaqPart`.
export default function Faq( { data, root }: PartProps< Data > ) {
  // The answers are in the page already. Read once, before React has the element.
  const [ answers ] = useState( () =>
    [ ...root.querySelectorAll( '.wedocs-fe-faqs' ) ].map( ( group ) =>
      [ ...group.querySelectorAll( '.wedocs-fe-accordion__body' ) ].map(
        ( answer ) => answer.innerHTML
      )
    )
  );

  return (
    <>
      <h2 className="wedocs-fe-title wedocs-faq-section__title">
        { data.text.title }
      </h2>
      { data.groups.map( ( { id: groupId, name, icon, items }, group ) => (
        <section
          key={ group }
          className="wedocs-fe-faqs wedocs-faq-group"
          data-testid={ `wedocs-faq-group-${ groupId }` }
        >
          <h3 className="wedocs-fe-subtitle wedocs-faq-group__title">
            { icon && (
              <img
                className="wedocs-fe-faqs__icon wedocs-faq-group__icon"
                src={ icon }
                alt=""
              />
            ) }
            { name }
          </h3>
          <Accordion className="wedocs-faq-group__items">
            { items.map( ( { id, question, open }, item ) => (
              <AccordionItem
                key={ item }
                label={ question }
                open={ open }
                html={ answers[ group ]?.[ item ] ?? '' }
                hooks={ [
                  'wedocs-faq-item',
                  'wedocs-faq-item__question',
                  'wedocs-faq-item__answer',
                  'wedocs-faq-item__answer-inner',
                ] }
                // A question can be in several groups.
                testIds={ [
                  `wedocs-faq-item-${ groupId }-${ id }`,
                  `wedocs-faq-question-${ groupId }-${ id }`,
                  `wedocs-faq-answer-${ groupId }-${ id }`,
                ] }
              />
            ) ) }
          </Accordion>
        </section>
      ) ) }
    </>
  );
}
