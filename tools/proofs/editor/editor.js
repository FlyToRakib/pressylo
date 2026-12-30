/* The smallest editor that has what a newsroom needs. */
( () => {
	const { createElement: el, useState, useEffect, createRoot } = wp.element;
	const {
		BlockEditorProvider,
		BlockCanvas,
		BlockToolbar,
		BlockEditorKeyboardShortcuts,
		Inserter,
	} = wp.blockEditor;
	const { parse, serialize } = wp.blocks;
	const { useStateWithHistory } = wp.compose;
	const { id, title, content, settings } = window.editorProof;

	wp.blockLibrary.registerCoreBlocks();
	window.violations = [];
	document.addEventListener( 'securitypolicyviolation', ( event ) =>
		window.violations.push(
			`${ event.effectiveDirective } ${ event.blockedURI } ${ event.sample }`
		)
	);

	const mediaUpload = ( { onError, ...rest } ) =>
		wp.mediaUtils.uploadMedia( {
			wpAllowedMimeTypes: settings.allowedMimeTypes,
			onError: ( error ) => onError?.( error ),
			...rest,
		} );

	function Editor() {
		const { value, setValue, undo, redo } = useStateWithHistory( {
			blocks: parse( content ),
		} );
		const [ headline, setHeadline ] = useState( title );
		const [ state, setState ] = useState( '' );

		useEffect( () => {
			window.proof = {
				blocks: () => value.blocks,
				text: () => serialize( value.blocks ),
			};
		}, [ value ] );

		const onKeyDown = ( event ) => {
			if (
				( event.ctrlKey || event.metaKey ) &&
				event.key.toLowerCase() === 'z'
			) {
				event.preventDefault();
				if ( event.shiftKey ) {
					redo();
				} else {
					undo();
				}
			}
		};

		const save = async () => {
			setState( 'saving' );
			await wp.apiFetch( {
				path: `/wp/v2/posts/${ id }`,
				method: 'POST',
				data: { title: headline, content: serialize( value.blocks ) },
			} );
			setState( 'saved' );
		};

		return el(
			'div',
			{ className: 'screen', onKeyDown },
			el(
				BlockEditorProvider,
				{
					value: value.blocks,
					selection: value.selection,
					settings: {
						...settings,
						mediaUpload,
						hasFixedToolbar: true,
					},
					onInput: ( blocks, { selection } ) =>
						setValue( { blocks, selection }, true ),
					onChange: ( blocks, { selection } ) =>
						setValue( { blocks, selection }, false ),
				},
				el(
					'div',
					{ className: 'bar' },
					el( 'input', {
						'aria-label': 'Headline',
						value: headline,
						onChange: ( event ) =>
							setHeadline( event.target.value ),
					} ),
					el( Inserter, { rootClientId: null } ),
					el( 'button', { onClick: save }, 'Save' ),
					el( 'span', { role: 'status', id: 'state' }, state )
				),
				el(
					'div',
					{ className: 'tools' },
					el( BlockToolbar, { hideDragHandle: true } )
				),
				el( BlockEditorKeyboardShortcuts.Register ),
				el(
					'div',
					{ className: 'canvas' },
					el( BlockCanvas, {
						height: '100%',
						styles: settings.styles,
					} )
				)
			)
		);
	}

	createRoot( document.getElementById( 'app' ) ).render( el( Editor ) );
} )();
