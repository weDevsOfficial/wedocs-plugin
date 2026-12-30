import { useId } from 'react';
import type { InputHTMLAttributes, TextareaHTMLAttributes } from 'react';

interface Label {
  label: string;
}

// A text field with its label.
export function Input( {
  label,
  ...props
}: Label & InputHTMLAttributes< HTMLInputElement > ) {
  const id = useId();

  return (
    <div className="wedocs-fe-field">
      <label className="wedocs-fe-field__label" htmlFor={ id }>
        { label }
      </label>
      <input id={ id } className="wedocs-fe-input" type="text" { ...props } />
    </div>
  );
}

// A field for several lines with its label.
export function Textarea( {
  label,
  ...props
}: Label & TextareaHTMLAttributes< HTMLTextAreaElement > ) {
  const id = useId();

  return (
    <div className="wedocs-fe-field">
      <label className="wedocs-fe-field__label" htmlFor={ id }>
        { label }
      </label>
      <textarea
        id={ id }
        className="wedocs-fe-input wedocs-fe-input--area"
        rows={ 5 }
        { ...props }
      />
    </div>
  );
}
