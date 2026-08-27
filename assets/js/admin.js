/* global b2bcgData, jQuery, tinymce */
( function ( $ ) {
	'use strict';

	// -------------------------------------------------------------------------
	// Settings page: show only the relevant API key field
	// -------------------------------------------------------------------------
	function syncProviderFields() {
		var provider = $( '#b2bcg_provider' ).val();
		$( '.b2bcg-key-row' ).removeClass( 'active' );
		$( '.b2bcg-key-row[data-provider="' + provider + '"]' ).addClass( 'active' );

		if ( provider === 'openrouter' ) {
			$( '#b2bcg_openrouter_model_row' ).addClass( 'active' );
		} else {
			$( '#b2bcg_openrouter_model_row' ).removeClass( 'active' );
		}
	}

	$( '#b2bcg_provider' ).on( 'change', syncProviderFields );
	syncProviderFields(); // run on load

	// -------------------------------------------------------------------------
	// Product metabox: Generate
	// -------------------------------------------------------------------------
	$( document ).on( 'click', '.b2bcg-generate', function () {
		var $btn       = $( this );
		var $box       = $btn.closest( '.b2bcg-metabox' );
		var $result    = $box.find( '.b2bcg-result' ).hide();
		var $inner     = $box.find( '.b2bcg-result-inner' ).empty();
		var $error     = $box.find( '.b2bcg-error' ).hide().empty();
		var productId  = $btn.data( 'product-id' );

		$btn.text( b2bcgData.i18n.generating ).addClass( 'loading' ).prop( 'disabled', true );

		$.ajax( {
			url:    b2bcgData.ajaxUrl,
			method: 'POST',
			data:   {
				action:          'b2bcg_generate',
				nonce:           b2bcgData.nonce,
				product_id:      productId,
				generate_desc:   $box.find( '[name="b2bcg_desc"]' ).is( ':checked' ) ? 1 : 0,
				generate_excerpt:$box.find( '[name="b2bcg_excerpt"]' ).is( ':checked' ) ? 1 : 0,
				generate_seo:    $box.find( '[name="b2bcg_seo"]' ).is( ':checked' ) ? 1 : 0,
			},
		} )
		.done( function ( response ) {
			if ( ! response.success ) {
				showError( $error, response.data.message );
				return;
			}

			var data  = response.data;
			var html  = '';
			var labels = {
				description:     b2bcgData.i18n.fieldDescription,
				excerpt:         b2bcgData.i18n.fieldExcerpt,
				seo_title:       b2bcgData.i18n.fieldSeoTitle,
				seo_description: b2bcgData.i18n.fieldSeoDescription,
			};

			$.each( data, function ( key, value ) {
				if ( value ) {
					html += '<div class="b2bcg-field" data-field="' + escAttr( key ) + '">'
						+ '<strong>' + ( labels[ key ] || key ) + '</strong>'
						+ '<p>' + stripTags( value ) + '</p>'
						+ '</div>';
				}
			} );

			if ( html ) {
				$inner.html( html );
				$inner.data( 'generated', data );
				$result.show();
			}
		} )
		.fail( function () {
			showError( $error, b2bcgData.i18n.error + b2bcgData.i18n.requestFailed );
		} )
		.always( function () {
			$btn.text( b2bcgData.i18n.generate ).removeClass( 'loading' ).prop( 'disabled', false );
		} );
	} );

	// -------------------------------------------------------------------------
	// Apply generated content to product fields
	// -------------------------------------------------------------------------
	$( document ).on( 'click', '.b2bcg-apply', function () {
		var $inner = $( this ).closest( '.b2bcg-result' ).find( '.b2bcg-result-inner' );
		var data   = $inner.data( 'generated' );
		if ( ! data ) return;

		// Full description — TinyMCE or plain textarea
		if ( data.description ) {
			var editor = ( typeof tinymce !== 'undefined' ) ? tinymce.get( 'content' ) : null;
			if ( editor && ! editor.isHidden() ) {
				editor.setContent( data.description );
			} else {
				$( '#content' ).val( data.description );
			}
		}

		// Short excerpt
		if ( data.excerpt ) {
          var excerptEditor = ( typeof tinymce !== 'undefined' ) ? tinymce.get( 'excerpt' ) : null;
          if ( excerptEditor ) {
              // Switch to Visual tab first if on Code tab — otherwise setContent fails silently.
              if ( excerptEditor.isHidden() ) {
                  window.switchEditors && window.switchEditors.go( 'excerpt', 'tmce' );
                  // Small delay to let TinyMCE switch tabs.
                  setTimeout( function() {
                      tinymce.get( 'excerpt' ).setContent( data.excerpt );
                  }, 300 );
              } else {
                  excerptEditor.setContent( data.excerpt );
              }
          } else {
              // Fallback to textarea if TinyMCE not initialised.
              $( '#excerpt' ).val( data.excerpt );
          }
      }

		// SEO — supports Yoast and RankMath field IDs
		if ( data.seo_title ) {
          	$( '#yoast_wpseo_title' ).val( data.seo_title );
			$( '#rank_math_title' ).val( data.seo_title ).trigger( 'input' );
		}
		if ( data.seo_description ) {
          	$( '#yoast_wpseo_metadesc' ).val( data.seo_description );
			$( '#rank_math_description' ).val( data.seo_description ).trigger( 'input' );
		}

		// Visual feedback
		$( this ).text( b2bcgData.i18n.applied ).prop( 'disabled', true );
		setTimeout( function () {
			$( '.b2bcg-apply' ).text( b2bcgData.i18n.applyToProduct ).prop( 'disabled', false );
		}, 2000 );
	} );

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------
	function showError( $el, message ) {
		$el.text( message ).show();
	}

	function escAttr( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}

	function stripTags( html ) {
		var tmp = document.createElement( 'div' );
		tmp.innerHTML = html;
		return tmp.textContent || tmp.innerText || '';
	}

} )( jQuery );