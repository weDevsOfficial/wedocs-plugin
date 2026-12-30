/** The answer of a question: rich text with what the old FAQ screen had, no more. */

import {
  Button,
  Input,
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
  Toggle,
} from '@wedevs/plugin-ui';
import Highlight from '@tiptap/extension-highlight';
import Placeholder from '@tiptap/extension-placeholder';
import TextAlign from '@tiptap/extension-text-align';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import type { Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { __ } from '@wordpress/i18n';
import {
  AlignCenter,
  AlignJustify,
  AlignLeft,
  AlignRight,
  Bold,
  Code,
  Highlighter,
  Italic,
  Link,
  List,
  ListOrdered,
  Strikethrough,
  Underline,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { JSX } from 'react';

interface Tool {
  readonly label: string;
  readonly icon: LucideIcon;
  /** What `editor.isActive()` is asked. */
  readonly active: string | { readonly textAlign: string };
  readonly run: ( editor: Editor ) => void;
}

const align = (
  textAlign: string,
  label: string,
  icon: LucideIcon
): Tool => ( {
  label,
  icon,
  active: { textAlign },
  run: ( editor ) => editor.chain().focus().setTextAlign( textAlign ).run(),
} );

const TOOLS: readonly ( readonly Tool[] )[] = [
  [
    {
      label: __( 'Bold', 'wedocs' ),
      icon: Bold,
      active: 'bold',
      run: ( editor ) => editor.chain().focus().toggleBold().run(),
    },
    {
      label: __( 'Italic', 'wedocs' ),
      icon: Italic,
      active: 'italic',
      run: ( editor ) => editor.chain().focus().toggleItalic().run(),
    },
    {
      label: __( 'Underline', 'wedocs' ),
      icon: Underline,
      active: 'underline',
      run: ( editor ) => editor.chain().focus().toggleUnderline().run(),
    },
    {
      label: __( 'Strikethrough', 'wedocs' ),
      icon: Strikethrough,
      active: 'strike',
      run: ( editor ) => editor.chain().focus().toggleStrike().run(),
    },
    {
      label: __( 'Code', 'wedocs' ),
      icon: Code,
      active: 'code',
      run: ( editor ) => editor.chain().focus().toggleCode().run(),
    },
    {
      label: __( 'Highlight', 'wedocs' ),
      icon: Highlighter,
      active: 'highlight',
      run: ( editor ) => editor.chain().focus().toggleHighlight().run(),
    },
  ],
  [
    {
      label: __( 'Bullet list', 'wedocs' ),
      icon: List,
      active: 'bulletList',
      run: ( editor ) => editor.chain().focus().toggleBulletList().run(),
    },
    {
      label: __( 'Numbered list', 'wedocs' ),
      icon: ListOrdered,
      active: 'orderedList',
      run: ( editor ) => editor.chain().focus().toggleOrderedList().run(),
    },
  ],
  [
    align( 'left', __( 'Align left', 'wedocs' ), AlignLeft ),
    align( 'center', __( 'Align center', 'wedocs' ), AlignCenter ),
    align( 'right', __( 'Align right', 'wedocs' ), AlignRight ),
    align( 'justify', __( 'Justify', 'wedocs' ), AlignJustify ),
  ],
];

const HEADINGS = [ 2, 3, 4 ] as const;

// The style of a paragraph: 0 for normal text, else the level of a heading.
const STYLES = [
  { value: 0, label: __( 'Normal', 'wedocs' ) },
  { value: 2, label: __( 'Heading 2', 'wedocs' ) },
  { value: 3, label: __( 'Heading 3', 'wedocs' ) },
  { value: 4, label: __( 'Heading 4', 'wedocs' ) },
];

const EXTENSIONS = [
  StarterKit.configure( {
    heading: { levels: [ ...HEADINGS ] },
    link: {
      openOnClick: false,
      HTMLAttributes: { rel: 'noopener noreferrer nofollow' },
    },
  } ),
  Placeholder.configure( {
    placeholder: __( 'Write the answer', 'wedocs' ),
  } ),
  TextAlign.configure( { types: [ 'heading', 'paragraph' ] } ),
  Highlight,
];

function Toolbar( { editor }: { readonly editor: Editor } ): JSX.Element {
  // The address being typed. Undefined while its row is closed.
  const [ address, setAddress ] = useState< string >();
  const state = useEditorState( {
    editor,
    selector: () => ( {
      style: HEADINGS.find( ( level ) =>
        editor.isActive( 'heading', { level } )
      ),
      pressed: TOOLS.map( ( tools ) =>
        tools.map( ( { active } ) => editor.isActive( active ) )
      ),
      link: editor.isActive( 'link' ),
    } ),
  } );

  const setLink = ( href: string ) => {
    const chain = editor.chain().focus().extendMarkRange( 'link' );

    if ( href.trim() ) {
      chain.setLink( { href: href.trim() } ).run();
    } else {
      chain.unsetLink().run();
    }

    setAddress( undefined );
  };

  return (
    <div className="border-b bg-background">
      <div
        role="toolbar"
        aria-label={ __( 'Format the answer', 'wedocs' ) }
        // A press on a tool must not take the focus out of the text.
        onMouseDown={ ( event ) =>
          ( event.target as HTMLElement ).closest( '[data-slot="toggle"]' ) &&
          event.preventDefault()
        }
        className="flex flex-wrap items-center gap-0.5 p-1.5"
      >
        <Select
          items={ STYLES }
          value={ state.style ?? 0 }
          onValueChange={ ( level ) => {
            const heading = HEADINGS.find( ( value ) => value === level );
            const chain = editor.chain().focus();

            ( heading
              ? chain.setHeading( { level: heading } )
              : chain.setParagraph()
            ).run();
          } }
        >
          <SelectTrigger
            aria-label={ __( 'Text style', 'wedocs' ) }
            className="w-32 border-transparent bg-transparent shadow-none"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            { STYLES.map( ( { value, label } ) => (
              <SelectItem key={ value } value={ value }>
                { label }
              </SelectItem>
            ) ) }
          </SelectContent>
        </Select>
        { TOOLS.map( ( tools, group ) =>
          tools.map( ( { label, icon: Icon, run }, index ) => (
            <Toggle
              key={ label }
              aria-label={ label }
              title={ label }
              pressed={ state.pressed[ group ]?.[ index ] ?? false }
              onPressedChange={ () => run( editor ) }
              className="aria-pressed:bg-accent aria-pressed:text-accent-foreground"
            >
              <Icon aria-hidden="true" />
            </Toggle>
          ) )
        ) }
        <Toggle
          aria-label={ __( 'Link', 'wedocs' ) }
          title={ __( 'Link', 'wedocs' ) }
          aria-expanded={ address !== undefined }
          pressed={ state.link }
          onPressedChange={ () =>
            setAddress( ( current ) =>
              current === undefined
                ? String( editor.getAttributes( 'link' ).href ?? '' )
                : undefined
            )
          }
          className="aria-pressed:bg-accent aria-pressed:text-accent-foreground"
        >
          <Link aria-hidden="true" />
        </Toggle>
      </div>
      { address === undefined ? null : (
        <div className="flex items-center gap-2 border-t p-2">
          <Input
            type="text"
            inputMode="url"
            // eslint-disable-next-line jsx-a11y/no-autofocus -- it opens on request, to type into.
            autoFocus
            aria-label={ __( 'Address of the link', 'wedocs' ) }
            placeholder="https://"
            value={ address }
            onChange={ ( event ) => setAddress( event.target.value ) }
            onKeyDown={ ( event ) => {
              // Enter would save the whole question.
              if ( event.key === 'Enter' ) {
                event.preventDefault();
                setLink( address );
              }
            } }
            className="bg-card"
          />
          <Button type="button" size="sm" onClick={ () => setLink( address ) }>
            { __( 'Apply', 'wedocs' ) }
          </Button>
          { state.link ? (
            <Button
              type="button"
              size="sm"
              variant="ghost"
              onClick={ () => setLink( '' ) }
            >
              { __( 'Remove link', 'wedocs' ) }
            </Button>
          ) : null }
        </div>
      ) }
    </div>
  );
}

interface AnswerEditorProps {
  /** HTML. Read once: the editor keeps its own copy from there. */
  readonly initial: string;
  /** Only for what the user changes, never for how the editor reads `initial`. */
  readonly onChange: ( answer: string ) => void;
  readonly labelledBy: string;
  readonly describedBy: string;
  readonly invalid: boolean;
}

export function AnswerEditor( {
  initial,
  onChange,
  labelledBy,
  describedBy,
  invalid,
}: AnswerEditorProps ): JSX.Element {
  const editor = useEditor( {
    extensions: EXTENSIONS,
    content: initial,
    onUpdate: ( update ) =>
      onChange( update.editor.isEmpty ? '' : update.editor.getHTML() ),
    editorProps: {
      attributes: {
        role: 'textbox',
        'aria-multiline': 'true',
        'aria-labelledby': labelledBy,
        'aria-describedby': describedBy,
        ...( invalid ? { 'aria-invalid': 'true' } : {} ),
      },
    },
  } );

  return (
    <div
      className={ `overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-ring ${
        invalid ? 'border-destructive' : 'border-input'
      }` }
    >
      <Toolbar editor={ editor } />
      <EditorContent editor={ editor } className="wedocs-answer" />
    </div>
  );
}
