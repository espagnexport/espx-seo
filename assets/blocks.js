/* data-nosnippet en el editor de bloques: interruptor en Grupo y formato de texto. */
( ( wp ) => {
	'use strict';
	const conf = window.espxSeoBlocks;
	if ( ! conf ) {
		return;
	}
	const el = wp.element.createElement;
	const { InspectorAdvancedControls, RichTextToolbarButton } = wp.blockEditor;
	const { registerFormatType, toggleFormat } = wp.richText;

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'espx-seo/nosnippet',
		( settings, name ) =>
			name === 'core/group'
				? {
						...settings,
						attributes: {
							...settings.attributes,
							espxNoSnippet: { type: 'boolean' },
						},
					}
				: settings
	);

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'espx-seo/nosnippet',
		wp.compose.createHigherOrderComponent(
			( BlockEdit ) => ( props ) => {
				const { attributes, isSelected, name, setAttributes } = props;
				// Google solo lee la marca en div y section.
				const readable = [ undefined, 'div', 'section' ].includes(
					attributes.tagName
				);
				return el(
					wp.element.Fragment,
					null,
					el( BlockEdit, props ),
					name === 'core/group' &&
						isSelected &&
						readable &&
						el(
							InspectorAdvancedControls,
							null,
							el( wp.components.ToggleControl, {
								label: conf.label,
								help: conf.help,
								checked: !! attributes.espxNoSnippet,
								onChange: ( on ) =>
									setAttributes( {
										espxNoSnippet: on || undefined,
									} ),
								__nextHasNoMarginBottom: true,
							} )
						)
				);
			},
			'withEspxNoSnippet'
		)
	);

	registerFormatType( 'espx-seo/nosnippet', {
		title: conf.label,
		tagName: 'span',
		className: 'espx-nosnippet',
		attributes: { nosnippet: 'data-nosnippet' },
		edit: ( { isActive, onChange, value } ) =>
			el( RichTextToolbarButton, {
				icon: 'hidden',
				title: conf.label,
				isActive,
				onClick: () =>
					onChange(
						toggleFormat( value, {
							type: 'espx-seo/nosnippet',
							attributes: { nosnippet: '' },
						} )
					),
			} ),
	} );
} )( window.wp );
