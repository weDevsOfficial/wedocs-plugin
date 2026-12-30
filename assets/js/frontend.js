+( function ( $ ) {
  let pending_ajax = false;
  const anchestorItem = document.querySelector( 'ul.doc-nav-list > li.page_item.current_page_ancestor' ) || null;

  let countTimer;

  // Tell the server what was searched for once the reader has stopped typing.
  // `getResults` gives the number of docs found, null when the search failed,
  // and undefined while it is still going.
  const countSearch = ( query, getResults, triesLeft = 10 ) => {
    clearTimeout( countTimer );

    if ( ! weDocs_Vars.countSearchUrl || ! query.trim() || ! triesLeft ) {
      return;
    }

    countTimer = setTimeout( () => {
      const results = getResults();

      if ( results === undefined ) {
        countSearch( query, getResults, triesLeft - 1 );
      } else if ( results !== null ) {
        fetch( weDocs_Vars.countSearchUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify( { query: query.trim(), results } ),
          keepalive: true,
        } ).catch( () => {} );
      }
    }, 1500 );
  };

  const weDocs = {
    initialize() {
      $( '.wedocs-feedback-wrap' ).on( 'click', 'a', this.feedback );
      $( '#top-search-form .dropdown-menu' ).on( 'click', 'a', this.searchForm );
      $( 'a.wedocs-print-article' ).on( 'click', this.printArticle );

      // Sidebar toggle.
      $( 'ul.doc-nav-list .page_item_has_children' ).on( 'click', '.wedocs-caret', this.toggleSidebar );

      // Load single doc page search modal.
      this.loadSingleDocSearchModal();

      // Initialize Quick Search blocks
      this.initializeQuickSearch();

      // Handle modal actions.
      $( 'a#wedocs-stuck-modal' ).on( 'click', this.showModal );
      $( 'a#wedocs-modal-close' ).on( 'click', this.closeModal );
      $( '#wedocs-modal-backdrop' ).on( 'click', this.closeModal );
      $( 'form#wedocs-contact-modal-form' ).on( 'submit', this.contactHelp );
      $( 'ul.wedocs-doc-sections > li svg' ).on( 'click', this.showSectionArticles );

      // Single documentation page search modal actions.
      $( '#wedocs-single-doc-search-modal' )
        .on( 'click', this.handleDocSearchModalBackDrop )
        .on( 'keydown', this.walkSearchResults )
        // Enter in the field: the results are there already.
        .on( 'submit', ( e ) => e.preventDefault() );
      $( '.doc-search-container #doc-search-input' ).on( 'input', this.detectDocSearchInput.bind( this ) );
      $( '.doc-search-container .doc-search-field .search-clean' ).on( 'click', this.cleanDocSearchInput );
      $( '#wedocs-single-doc-search-modal .doc-search-cancel' ).on( 'click', this.closeSinglePageSearchModal );
      $( '.wedocs-single-search-input' ).on( 'click', '.search-field, .search-submit, .short-key', this.showSinglePageSearchModal );
    },

    feedback ( e ) {
      e.preventDefault();

      // return if any request is in process already
      if ( pending_ajax ) {
        return;
      }

      pending_ajax = true;

      const self = $( this ),
        wrap = self.closest( '.feedback-content' ),
        data = {
          post_id: self.data( 'id' ),
          type: self.data( 'type' ),
          action: 'wedocs_ajax_feedback',
          _wpnonce: weDocs_Vars.nonce,
        };

      $.post( weDocs_Vars.ajaxurl, data, function ( resp ) {
        wrap.html( resp.data );
      } ).always( () => {
        pending_ajax = false;
      } );
    },

    searchForm ( e ) {
      e.preventDefault();

      const param = $( this ).attr( 'href' ).replace( '#', '' );
      const concept = $( this ).text();

      $( '#top-search-form span#search_concept' ).text( concept );
      $( '.input-group #search_param' ).val( param );
    },

    printArticle ( e ) {
      e.preventDefault();

      // Try multiple selectors to find the article content
      let article = $( this ).closest( 'article' );

      // If no article found (e.g., in block themes), try common content selectors
      if ( ! article.length ) {
        article = $( '.wedocs-single-content article' );
      }
      if ( ! article.length ) {
        article = $( '.entry-content' ).closest( 'article' );
      }
      if ( ! article.length ) {
        article = $( '.entry-content' );
      }

      // If still no content found, bail out gracefully
      if ( ! article.length ) {
        window.print();
        return;
      }

      const mywindow = window.open( '', 'my div', 'height=600,width=800' );

      // The browser blocked the window: print the page itself.
      if ( ! mywindow ) {
        window.print();
        return;
      }

      const { lang, dir } = document.documentElement;
      const pageTitle = $( '.wp-block-post-title, .entry-title' ).first().text().trim();

      // The title is the name of the file when somebody saves it as a PDF.
      mywindow.document.write( $( '<html></html>' ).attr( { lang, dir } ).prop( 'outerHTML' ).replace( '</html>', '' ) );
      mywindow.document.write( '<head>' + $( '<title></title>' ).text( pageTitle || document.title ).prop( 'outerHTML' ) );
      mywindow.document.write(
        '<link rel="stylesheet" href="' +
          weDocs_Vars.style +
          '" type="text/css" media="all" />'
      );
      mywindow.document.write( '</head><body >' );

      // Print a copy: drop hidden glossary tooltips, whose text otherwise runs
      // into the sentence, and anything marked as not for print.
      const printable = article.first().clone();
      printable.find( '.wedocs-glossary__tooltip, [role="tooltip"], .wedocs-hide-print, script, style' ).remove();
      // On paper nobody can open a box or scroll to a picture.
      printable.find( 'details' ).attr( 'open', '' );
      printable.find( 'img' ).removeAttr( 'loading' );

      // On a block theme the title is a separate Post Title block outside the
      // content, so the printout did not say which article it was.
      if ( ! printable.find( 'h1' ).length && pageTitle ) {
        mywindow.document.write( $( '<h1 class="entry-title"></h1>' ).text( pageTitle ).prop( 'outerHTML' ) );
      }

      mywindow.document.write( printable.html() );
      mywindow.document.write(
        '<div class="powered-by">' + weDocs_Vars.powered + '</div>'
      );
      mywindow.document.write( '</body></html>' );

      mywindow.document.close(); // necessary for IE >= 10
      mywindow.focus(); // necessary for IE >= 10

      // Event-driven print handling
      let printCompleted = false;
      let fallbackTimeout = null;
      
      // Function to handle print completion and cleanup
      const handlePrintComplete = function() {
        if (printCompleted) return; // Prevent multiple calls
        printCompleted = true;
        
        // Clear fallback timeout if it exists
        if (fallbackTimeout) {
          clearTimeout(fallbackTimeout);
          fallbackTimeout = null;
        }
        
        // Remove event listeners to prevent memory leaks
        if (mywindow.removeEventListener) {
          mywindow.removeEventListener('afterprint', handlePrintComplete);
        } else if (mywindow.detachEvent) {
          mywindow.detachEvent('onafterprint', handlePrintComplete);
        }
        
        // Close the window
        mywindow.close();
      };
      
      // Function to initiate printing
      const initiatePrint = function() {
        // Attach afterprint event listener before printing
        if (mywindow.addEventListener) {
          mywindow.addEventListener('afterprint', handlePrintComplete, false);
        } else if (mywindow.attachEvent) {
          // IE8 and older support
          mywindow.attachEvent('onafterprint', handlePrintComplete);
        }
        
        // Set up fallback timeout as last resort (for browsers that don't support afterprint)
        fallbackTimeout = setTimeout(function() {
          if (!printCompleted) {
            console.warn('Print afterprint event not fired, using fallback cleanup');
            handlePrintComplete();
          }
        }, 30000); // 30 second fallback timeout
        
        // Initiate print
        mywindow.print();
      };
      
      // Print once the window has loaded. Without a picture to wait for it can be ready already.
      if ( mywindow.document.readyState === 'complete' ) {
        initiatePrint();
      } else {
        mywindow.addEventListener( 'load', initiatePrint, false );
      }

      return true;
    },

    showModal ( e ) {
      e.preventDefault();

      $( '#wedocs-modal-backdrop' ).show();
      $( '#wedocs-contact-modal' ).show();
      $( 'body' ).addClass( 'wedocs-overflow-hidden' );
    },

    closeModal ( e ) {
      e.preventDefault();

      $( '#wedocs-modal-backdrop' ).hide();
      $( '#wedocs-contact-modal' ).hide();
      $( 'body' ).removeClass( 'wedocs-overflow-hidden' );
    },

    contactHelp ( e ) {
      e.preventDefault();

      const self = $( this ),
        submit = self.find( 'input[type=submit]' ),
        body = self.closest( '.wedocs-modal-body' ),
        data = self.serialize() + '&_wpnonce=' + weDocs_Vars.nonce,
        showError = ( message ) => {
          submit.prop( 'disabled', false );
          $( '#wedocs-modal-errors', body )
            .empty()
            .append(
              '<div class="wedocs-alert wedocs-alert-danger">' +
                message +
                '</div>'
            );
        };

      submit.prop( 'disabled', true );

      $.post( weDocs_Vars.ajaxurl, data, function ( resp ) {
        if ( resp.success === false ) {
          showError( resp.data );
        } else {
          body
            .empty()
            .append(
              '<div class="wedocs-alert wedocs-alert-success">' +
                resp.data +
                '</div>'
            );
        }
      } ).fail( () => showError( weDocs_Vars.sendErrorMsg ) );
    },

    toggleSidebar ( e ) {
      e.preventDefault();
      // The handler is delegated from every parent item, so without this a
      // nested caret would toggle its item once per ancestor and cancel out.
      e.stopPropagation();
      const self = $( this ),
        parent = self.closest( '.page_item' );

      if ( parent.hasClass( 'wd-state-closed' ) ) {
        parent.removeClass( 'wd-state-closed' ).addClass( 'wd-state-open' );
      } else {
        parent.removeClass( 'wd-state-open' ).addClass( 'wd-state-closed' );
      }
    },

    loadSingleDocSearchModal( e ) {
      if ( !weDocs_Vars.isSingleDoc && !weDocs_Vars.isVendorDashboard ) {
        return;
      }

      // Mount doc single page search modal.
      if ( weDocs_Vars.searchModal ) {
        // The browser's own dialog closes on Escape, keeps the focus inside and gives it back.
        const mountDiv = document.createElement( 'dialog' );
        mountDiv.setAttribute( 'id', 'wedocs-single-doc-search-modal' );
        // For the colours, and for the look the single doc page gives it.
        mountDiv.setAttribute( 'class', 'wedocs-frontend' );
        mountDiv.innerHTML = weDocs_Vars.searchModal;
        mountDiv.setAttribute( 'aria-label', mountDiv.querySelector( '#doc-search-input' )?.getAttribute( 'aria-label' ) ?? '' );
        document.body.appendChild( mountDiv );
      }

      document.addEventListener( 'keydown', ( event ) => {
        // Bind single page search modal with (ctrl/command + k).
        if ( ( event.ctrlKey || event.metaKey ) && event.key === 'k' ) {
          event.preventDefault();

          // Open the same search the page shows: the Quick Search block's
          // modal when the block is on the page, the single doc modal otherwise.
          const quickSearchTrigger = document.querySelector( '.wedocs-quick-search-block .wedocs-quick-search-trigger' );
          if ( quickSearchTrigger ) {
            quickSearchTrigger.click();
          } else {
            this.showSinglePageSearchModal();
          }
        }
      } );
    },

    showSectionArticles ( e ) {
      $( this ).toggleClass( 'active' ).closest( 'li' ).next( '.children' ).toggleClass( 'active' );
    },

    // As if the reader had deleted the words: that also stops a search on its way, and counts none.
    cleanDocSearchInput () {
      $( this ).prev( 'input[type="text"]' ).val( '' ).trigger( 'input' ).trigger( 'focus' );
    },

    detectDocSearchInput ( e ) {
      // It is done again when the list is there.
      if ( ! this.docs && e.target.value ) {
        return;
      }

      const searchValue = e.target.value,
        searchDocs = this.getSearchDocs( searchValue ),
        searchEmpty = `<div class='doc-empty-search'>${ weDocs_Vars.searchEmptyMsg }</div>`,
        searchKeyEmpty = `<div class='doc-empty-search'>${ weDocs_Vars.searchBlankMsg }</div>`;

      // Searched docs list.
      const $ulNode = this.getListTemplate( searchDocs );

      // Counted once the text of the docs was searched, too: what is on screen then was found.
      countSearch( searchValue, () => {
        if ( ! this.docs || this.searchingText ) {
          return undefined;
        }

        const found = $( '#wedocs-single-doc-search-modal .doc-search-hit' ).length;

        // Without an answer about the texts nobody knows that there is nothing.
        return found || ! this.textFailed ? found : null;
      } );

      // Render search cleaner icon.
      $( e.target ).next( '.search-clean' )[0].style.display = `${ searchValue ? 'block' : 'none' }`;

      // Render search list or necessary message.
      $( '.doc-search-dropdown-container .doc-search-hits' ).html(
        ( searchValue ? ( searchDocs.length ? $ulNode : searchEmpty ) : searchKeyEmpty )
      );

      this.markHits( searchValue );
      this.searchText( searchValue );
    },

    // Mark the words of the search in the titles and texts that are shown.
    markHits ( words ) {
      document
        .querySelectorAll( '#wedocs-single-doc-search-modal :is(.doc-search-hit-title, .doc-search-hit-excerpt)' )
        .forEach( ( element ) => window.wedocsMark?.( element, words ) );
    },

    // The titles are searched in the browser. The server also finds the words in the text of
    // a doc: that brings the piece around them, and docs that have them only there.
    searchText ( words ) {
      clearTimeout( this.textTimer );
      this.textRequest?.abort();
      this.textFailed = false;
      this.searchingText = Boolean( weDocs_Vars.searchUrl ) && new TextEncoder().encode( words.trim() ).length > 1;

      if ( ! this.searchingText ) {
        return;
      }

      const request = this.textRequest = new AbortController();

      this.textTimer = setTimeout( () => {
        const url = new URL( weDocs_Vars.searchUrl );
        url.searchParams.set( 'excerpt', '1' );
        url.searchParams.set( 'per_page', '20' );
        url.searchParams.set( 'query', words.trim() );

        fetch( url, { signal: request.signal } )
          .then( ( response ) => response.ok ? response.json() : Promise.reject() )
          .then( ( rows ) => ! request.signal.aborted && this.addTextHits( rows, words ) )
          // Without an answer the titles stay.
          .catch( () => {
            if ( this.textRequest === request ) {
              this.textFailed = true;
            }
          } )
          .finally( () => {
            if ( this.textRequest === request ) {
              this.searchingText = false;
            }
          } );
      }, 250 );
    },

    addTextHits ( rows, words ) {
      const hits = document.querySelector( '#wedocs-single-doc-search-modal .doc-search-hits' );

      if ( ! hits ) {
        return;
      }

      rows.forEach( ( { id, excerpt } ) => {
        let hit = hits.querySelector( `.doc-search-hit[data-doc="${ id }"]` );

        if ( ! hit ) {
          const doc = this.docs?.all_docs?.find( ( { ID } ) => ID === id );

          if ( ! doc ) {
            return;
          }

          const list = hits.querySelector( '#doc-search-list' );
          const $more = this.getListTemplate( [ this.placeOf( doc ) ], list ? list.children.length : 0 );

          hit = $more[0].firstElementChild;

          if ( list ) {
            list.append( hit );
          } else {
            $( hits ).html( $more );
          }
        }

        if ( excerpt && ! hit.querySelector( '.doc-search-hit-excerpt' ) ) {
          const text = document.createElement( 'div' );
          text.className = 'doc-search-hit-excerpt';
          text.dataset.testid = `wedocs-doc-search-excerpt-${ id }`;
          text.textContent = excerpt;
          hit.querySelector( '.doc-search-hit-title' ).after( text );
        }
      } );

      this.markHits( words );
    },

    getListTemplate ( searchDocs, first = 0 ) {
      const ulNode = document.createElement( 'ul' );
      ulNode.setAttribute( 'id', 'doc-search-list' );

      // Build a URL for a doc, using dashboard-scoped links when on the vendor dashboard.
      const buildDocUrl = ( doc ) => {
        if ( ! doc ) {
          return '#';
        }
        if ( weDocs_Vars.isVendorDashboard && weDocs_Vars.vendorDocsBaseUrl ) {
          return weDocs_Vars.vendorDocsBaseUrl + '?doc_id=' + doc.ID;
        }
        return doc?.permalink || doc?.guid;
      };

      searchDocs.forEach( ( data, index ) => {
        const docItem = data?.article || data?.section || data?.parent;
        let url = buildDocUrl( docItem ),
          title = docItem?.post_title,
          parentNavigation = data?.section ?
            `<div class='parent-doc-nav'>
              ${ weDocs_Vars.docNavLabel }
              <span data-url="${ buildDocUrl( data?.parent ) }" class="doc-search-hit-path">
                ${ this.extractedTitle( data?.parent?.post_title, 35 ) }
              </span>
            </div>` : '',
          sectionNavigation = data?.article ?
            `<div class='section-doc-nav'>
              ${ weDocs_Vars.sectionNavLabel }
              <span data-url="${ buildDocUrl( data?.section ) }" class="doc-search-hit-path">
                ${ this.extractedTitle( data?.section?.post_title, 35 ) }
              </span>
            </div>` : '';

        title = this.extractedTitle( title );
        const bootstrapTemplate = $( '.wedocs-single-wrap .doc-nav-list a' ).hasClass( 'bootstrap' ) ? 'bootstrap ' : '',
          tailwindTemplate = $( '.wedocs-single-wrap .doc-nav-list a' ).hasClass( 'tailwind' ) ? 'tailwind ' : '';

        // Make search results as list node.
        const liNode = document.createElement( 'li' );
        liNode.setAttribute( 'class', 'doc-search-hit' );
        liNode.setAttribute( 'id', `doc-search-item-${ first + index }` );
        liNode.dataset.doc = docItem?.ID;
        liNode.dataset.testid = `wedocs-doc-search-result-${ docItem?.ID }`;
        liNode.setAttribute( 'role', 'option' );
        liNode.setAttribute( 'aria-selected', 'false' );
        const linkTarget = weDocs_Vars.isVendorDashboard ? '_self' : '_blank';
        liNode.innerHTML = `
          <a
            href="${ url }"
            target="${ linkTarget }"
            class="${ bootstrapTemplate + tailwindTemplate }doc-search-hit-result"
          >
            <div class="doc-search-hit-container">
              <div class="doc-search-hit-icon">
                <svg width="12" height="18" viewBox="0 0 14 18" fill="none">
                  <path
                    stroke="#3B82F6"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M4.49984 9H9.49984M4.49984 12.3333H9.49984M11.1665 16.5H2.83317C1.9127 16.5 1.1665 15.7538 1.1665 14.8333V3.16667C1.1665 2.24619 1.9127 1.5 2.83317 1.5H7.48799C7.70901 1.5 7.92097 1.5878 8.07725 1.74408L12.5891 6.25592C12.7454 6.4122 12.8332 6.62416 12.8332 6.84518V14.8333C12.8332 15.7538 12.087 16.5 11.1665 16.5Z"
                  />
                </svg>
              </div>
              <div class="doc-search-hit-content-wrapper">
                <div class="doc-search-hit-title">${ title }</div>
                ${ ( parentNavigation || sectionNavigation ) ? '<hr />' : '' }
                <div class='wd-docs-navigation'>
                  ${ parentNavigation + sectionNavigation }
                </div>
              </div>
            </div>
          </a>`;

        // Handle navigation redirection manually.
        liNode.querySelectorAll( '.doc-search-hit-path' ).forEach(
          searchPath => searchPath?.addEventListener( 'click', function ( event ) {
            event.preventDefault();
            window.open( $( this ).data( 'url' ), '_blank' );
          })
        );

        try {
          liNode.querySelectorAll( '.doc-search-hit-result' ).forEach(
            list => {
              // Update list icon background & color.
              const hitIcon = list?.querySelector( '.doc-search-hit-icon' );
              const hitIconPath = hitIcon?.querySelector( 'path' );
              
              if ( hitIcon ) {
                hitIcon.style.background = weDocs_Vars?.searchModalColors?.active_shade_color;
              }
              
              if ( hitIconPath ) {
                hitIconPath.style.stroke = weDocs_Vars?.searchModalColors?.active_primary_color;
              }

              const parentDocNav = list?.querySelector( '.parent-doc-nav' ),
                sectionDocNav = list?.querySelector( '.section-doc-nav' ),
                parentNavSearchHitPath = parentDocNav?.querySelector( '.doc-search-hit-path' ),
                sectionNavSearchHitPath = sectionDocNav?.querySelector( '.doc-search-hit-path' );

            if ( parentNavSearchHitPath ) {
              // Update parent nav shade color.
              parentNavSearchHitPath.style.background = weDocs_Vars?.searchModalColors?.active_shade_color;
            }

            if ( sectionNavSearchHitPath ) {
              // Update section nav shade color.
              sectionNavSearchHitPath.style.background = weDocs_Vars?.searchModalColors?.active_shade_color;
            }

            if ( parentDocNav ) {
              // Update parent text color on mouse over.
              parentDocNav.addEventListener( 'mouseover', function() {
                parentNavSearchHitPath.style.color = weDocs_Vars?.searchModalColors?.active_primary_color;
              } );

              // Update parent text color on mouse out.
              parentDocNav.addEventListener( 'mouseout', function() {
                parentNavSearchHitPath.style.color = '#6B7280';
              } );
            }

            if ( sectionDocNav ) {
              // Update section text color on mouse over.
              sectionDocNav.addEventListener( 'mouseover', function() {
                sectionNavSearchHitPath.style.color = weDocs_Vars?.searchModalColors?.active_primary_color;
              } );

              // Update section text color on mouse over.
              sectionDocNav.addEventListener( 'mouseout', function() {
                sectionNavSearchHitPath.style.color = '#6B7280';
              } );
            }

            // Update doc lists background color on mouse over.
            list.addEventListener( 'mouseover', function() {
              this.style.background = weDocs_Vars?.searchModalColors?.active_primary_color;
            } );

            // Update doc lists background color on mouse out.
            list.addEventListener( 'mouseout', function() {
              this.style.background = '#fff';
            } );
          }
          );
        } catch ( error ) {
          console.warn( 'Error processing search results:', error );
        }

        ulNode.appendChild(liNode);
      });

      return $( ulNode );
    },

    getSearchDocs( searchValue ) {
      const searchResult = this?.docs?.all_docs?.filter( doc => {
        if ( doc?.post_status !== 'publish' ) return;
        return doc?.post_title?.toLowerCase().includes( searchValue?.toLowerCase() );
      } );

      return ( searchResult ?? [] ).map( doc => this.placeOf( doc ) );
    },

    // A doc with the section and the doc it is in.
    placeOf ( doc ) {
        const docObj = {};
        if ( doc?.post_parent === 0 ) {
          docObj.parent = doc;
        }

        if ( this?.docs?.sections?.find( sectionDoc => sectionDoc.ID === doc?.ID ) ) {
          docObj.section = doc;
          docObj.parent = this?.docs?.parents?.find( parentDoc => parentDoc?.ID === doc?.post_parent );
        }

        if ( this?.docs?.articles?.find( articleDoc => articleDoc.ID === doc?.ID ) ) {
          docObj.article = doc;

          // Nested articles sit under another article, so walk up to the section.
          let ancestor = doc;
          for ( let depth = 0; ancestor && depth < 10; depth++ ) {
            docObj.section = this?.docs?.sections?.find( sectionDoc => sectionDoc?.ID === ancestor?.post_parent );
            if ( docObj.section ) {
              break;
            }
            ancestor = this?.docs?.all_docs?.find( allDoc => allDoc?.ID === ancestor?.post_parent );
          }

          docObj.parent = this?.docs?.parents?.find( parentDoc => parentDoc?.ID === docObj.section?.post_parent );
        }

        return docObj;
    },

    // The list of all docs, which can be long: only for a reader who searches.
    loadSearchDocs () {
      if ( this.docsRequest ) {
        return;
      }

      this.docsRequest = $.post( weDocs_Vars.ajaxurl, {
        action   : weDocs_Vars.isVendorDashboard ? 'wedocs_get_vendor_docs' : 'wedocs_get_docs',
        _wpnonce : weDocs_Vars.nonce,
      } )
        .done( ( response ) => {
          this.docs = response?.data;
          // What was typed while it was on its way.
          $( '#wedocs-single-doc-search-modal #doc-search-input' ).filter( ( index, input ) => input.value ).trigger( 'input' );
        } )
        .fail( () => {
          this.docsRequest = null;
        } );
    },

    showSinglePageSearchModal ( e ) {
      const modal = $( '#wedocs-single-doc-search-modal' );
      if ( modal.length ) {
        weDocs.loadSearchDocs();
        if ( ! modal[0].open ) {
          // First, so that the focus goes back to the button that opens the list on a phone.
          document.querySelector( '.wedocs-sidebar[popover]' )?.hidePopover?.();
          modal[0].showModal();
        }
        modal.find( '#doc-search-input' ).focus();
      }
    },

    closeSinglePageSearchModal ( e ) {
      document.getElementById( 'wedocs-single-doc-search-modal' )?.close();
    },

    // The arrow keys go from the field through the results.
    walkSearchResults ( e ) {
      const step = { ArrowDown: 1, ArrowUp: -1 }[ e.key ];

      if ( ! step ) {
        return;
      }

      const stops = [ ...this.querySelectorAll( '#doc-search-input, .doc-search-hit-result' ) ];

      e.preventDefault();
      stops[ stops.indexOf( e.target ) + step ]?.focus();
    },

    extractedTitle ( title, length = 190 ) {
      const extractedString = title?.substr( 0, length );
      const result = extractedString?.length >= length ? `${ extractedString }...` : extractedString;

      // Titles are rendered via innerHTML; keep stored entities but never allow markup.
      return result?.replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
    },

    handleDocSearchModalBackDrop ( e ) {
      if ( !e.target.closest( '.doc-search-modal' ) ) {
        weDocs.closeSinglePageSearchModal();
      }
    },

    initializeQuickSearch() {
      // Initialize Quick Search blocks functionality
      // The Quick Search blocks have their own JavaScript built into their render.php
      // This method is called to ensure compatibility but the actual functionality
      // is handled by the individual Quick Search block instances
      
      // Check if there are any Quick Search blocks on the page
      const quickSearchBlocks = document.querySelectorAll('.wedocs-quick-search-block');
      
      if (quickSearchBlocks.length > 0) {
        // The Quick Search blocks are self-contained with their own JavaScript
        // No additional initialization is needed here as each block handles its own functionality
        // Both search systems can coexist without conflicts
      }

      // The block searches by itself. What it shows says how many docs it found.
      $( document ).on( 'input', '.wedocs-quick-search-modal input[type="text"]', ( { target } ) => {
        const results = target.closest( '.wedocs-quick-search-modal' ).querySelector( '#search-results' );

        countSearch( target.value, () => {
          if ( ! results || results.querySelector( '.animate-spin' ) ) {
            return undefined;
          }

          // Only an answer has a list; the hint and the error do not.
          const list = results.querySelector( '.space-y-2' );
          return list ? list.children.length - ( list.querySelector( ':scope > p' ) ? 1 : 0 ) : null;
        } );
      } );
    },
  };

  $( function () {
    // Handle hash router.
      // This is commented out because it causes the page to reload when the hash is present.
    // if ( window.location.hash ) {
    //   window.location = window.location.pathname;
    // }

    // Handle navigation caret.
    if ( anchestorItem && ! anchestorItem.classList.contains( 'wd-state-open' ) ) {
      anchestorItem.classList.add( 'wd-state-open' );
      anchestorItem.classList.remove( 'wd-state-closed' );
    }

    weDocs.initialize();
  } );

  // initialize anchor.js
  anchors.options = {
    icon: '#',
  };
  anchors.add(
    '.wedocs-single-content .entry-content > h2, .wedocs-single-content .entry-content > h3'
  );
} )( jQuery );
