/**
 * Hide & Catch Email: front-end enhancement.
 *
 * Plain JavaScript, no dependencies. Without JavaScript the form still posts
 * normally and the server handles it. With JavaScript the form is submitted
 * to the REST API, errors appear inline, and the unlocked content is swapped
 * in without a full page reload.
 */
( () => {
	'use strict';

	const config = window.hideAndCatchEmail || {};
	const i18n = config.i18n || {};

	/**
	 * @param {HTMLFormElement} form
	 * @param {string}          text
	 * @param {boolean}         isError
	 */
	const setMessage = ( form, text, isError = false ) => {
		const el = form.querySelector( '.hace-message' );
		if ( ! el ) {
			return;
		}
		el.textContent = text || '';
		el.hidden = ! text;
		el.classList.toggle( 'is-error', isError );
	};

	/** @param {HTMLFormElement} form */
	const clearErrors = ( form ) => {
		form.querySelectorAll( '[aria-invalid="true"]' ).forEach( ( field ) => field.removeAttribute( 'aria-invalid' ) );
		form.querySelectorAll( '[data-hace-error]' ).forEach( ( el ) => {
			el.textContent = '';
			el.hidden = true;
		} );
		setMessage( form, '' );
	};

	/**
	 * @param {HTMLFormElement}        form
	 * @param {Record<string, string>} errors
	 */
	const showErrors = ( form, errors = {} ) => {
		let first = null;

		Object.entries( errors ).forEach( ( [ name, text ] ) => {
			const field = form.elements.namedItem( `hace_${ name }` );
			const error = form.querySelector( `[data-hace-error="${ CSS.escape( name ) }"]` );

			if ( field instanceof HTMLElement ) {
				field.setAttribute( 'aria-invalid', 'true' );
				first ??= field;
			}
			if ( error ) {
				error.textContent = text;
				error.hidden = false;
			}
		} );

		first?.focus();
	};

	/**
	 * @param {HTMLFormElement} form
	 * @param {boolean}         busy
	 */
	const setBusy = ( form, busy ) => {
		form.classList.toggle( 'is-busy', busy );
		form.setAttribute( 'aria-busy', String( busy ) );

		const button = form.querySelector( '[type="submit"]' );
		if ( ! button ) {
			return;
		}
		if ( busy ) {
			button.dataset.label = button.textContent;
			button.textContent = i18n.submitting || '…';
			button.disabled = true;
		} else {
			button.textContent = button.dataset.label || button.textContent;
			button.disabled = false;
		}
	};

	/**
	 * @param {object} payload
	 * @return {Promise<{status: string, message?: string, errors?: object, html?: string}>}
	 */
	const send = async ( payload ) => {
		const headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
		if ( config.nonce ) {
			headers[ 'X-WP-Nonce' ] = config.nonce;
		}

		const response = await fetch( config.restUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers,
			body: JSON.stringify( payload ),
		} );
		const data = await response.json().catch( () => null );

		if ( data?.status ) {
			return data;
		}
		// WP_Error shape from the REST API (e.g. invalid parameter).
		if ( data?.message ) {
			return { status: 'error', message: data.message, errors: {} };
		}
		throw new Error( `Unexpected response (${ response.status })` );
	};

	/**
	 * Nodes between <!--hace-gate:ID--> and <!--/hace-gate:ID--> in a parsed document.
	 *
	 * @param {Document} doc
	 * @param {string}   id
	 * @return {Node[]|null}
	 */
	const unlockedNodes = ( doc, id ) => {
		const walker = doc.createTreeWalker( doc.body, NodeFilter.SHOW_COMMENT );
		let start = null;

		while ( walker.nextNode() ) {
			if ( walker.currentNode.data === `hace-gate:${ id }` ) {
				start = walker.currentNode;
				break;
			}
		}
		if ( ! start ) {
			return null;
		}

		const nodes = [];
		for ( let node = start.nextSibling; node; node = node.nextSibling ) {
			if ( node.nodeType === Node.COMMENT_NODE && node.data === `/hace-gate:${ id }` ) {
				return nodes;
			}
			nodes.push( node );
		}
		return null;
	};

	/**
	 * Fetch the page again (the unlock cookie is now set) and swap every locked
	 * gate for this post with its unlocked content. Falls back to a reload.
	 *
	 * @param {string} postId
	 */
	const reveal = async ( postId ) => {
		const url = new URL( window.location.href );
		url.hash = '';
		url.searchParams.set( 'hace_refresh', Date.now().toString() );

		const response = await fetch( url, { credentials: 'same-origin', cache: 'no-store' } );
		const doc = new DOMParser().parseFromString( await response.text(), 'text/html' );
		const gates = document.querySelectorAll( `.hace-gate.is-locked[data-hace-post="${ CSS.escape( postId ) }"]` );
		let complete = true;

		gates.forEach( ( gate ) => {
			const nodes = unlockedNodes( doc, gate.dataset.haceGate );
			if ( ! nodes ) {
				complete = false;
				return;
			}
			gate.replaceWith( ...nodes.map( ( node ) => document.importNode( node, true ) ) );
		} );

		if ( ! complete ) {
			window.location.reload();
			return;
		}

		document.dispatchEvent( new CustomEvent( 'hace:unlocked', { detail: { postId } } ) );
	};

	/** @param {SubmitEvent} event */
	const onSubmit = async ( event ) => {
		const form = /** @type {HTMLFormElement} */ ( event.currentTarget );

		if ( ! config.restUrl || ! window.fetch ) {
			return; // Let the browser post the form normally.
		}
		event.preventDefault();

		const gate = form.closest( '.hace-gate' );
		const fields = Object.fromEntries( new FormData( form ) );

		clearErrors( form );
		setBusy( form, true );

		try {
			const data = await send( {
				post_id: Number( fields.hace_post_id ),
				step: fields.hace_step || 'details',
				gate: fields.hace_gate || '',
				fields,
			} );

			if ( data.status === 'error' ) {
				setMessage( form, data.message, true );
				showErrors( form, data.errors );
			} else if ( data.status === 'step' && data.html && gate ) {
				gate.innerHTML = data.html;
				init( gate );
				gate.querySelector( 'input:not([type="hidden"]):not([tabindex="-1"]), textarea' )?.focus();
			} else if ( data.status === 'unlocked' ) {
				setMessage( form, data.message );
				await reveal( String( fields.hace_post_id ) );
			}
		} catch ( error ) {
			setMessage( form, i18n.error || 'Error', true );
			window.console?.error( error );
		} finally {
			if ( form.isConnected ) {
				setBusy( form, false );
			}
		}
	};

	/** @param {ParentNode} root */
	function init( root = document ) {
		root.querySelectorAll( 'form.hace-form:not([data-hace-ready])' ).forEach( ( form ) => {
			form.dataset.haceReady = '1';
			form.addEventListener( 'submit', onSubmit );
		} );
	}

	config.init = init;

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', () => init() );
	} else {
		init();
	}
} )();
