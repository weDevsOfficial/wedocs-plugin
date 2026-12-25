import { useState } from 'react';

import { Accordion, AccordionItem } from '../kit';
import type { PartProps } from '../mount';

/** What `Frontend\FaqPart::data()` answers. */
interface Data {
  groups: {
    name: string;
    icon: string;
    items: { question: string; open: boolean }[];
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
      { data.groups.map( ( { name, icon, items }, group ) => (
        <section key={ group } className="wedocs-fe-faqs wedocs-faq-group">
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
            { items.map( ( { question, open }, item ) => (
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
              />
            ) ) }
          </Accordion>
        </section>
      ) ) }
    </>
  );
}
