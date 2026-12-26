/* Panel SEO del editor del sitio. Sin compilación: usa los paquetes que ya trae WordPress. */
( ( wp ) => {
	'use strict';
	const conf = window.espxSeoEditor;
	if ( ! conf || ! wp.editor?.PluginDocumentSettingPanel ) {
		return;
	}
	const Panel = wp.editor.PluginDocumentSettingPanel;
	const el = wp.element.createElement;
	const { ExternalLink, Flex, SelectControl, TextControl, TextareaControl } =
		wp.components;
	const controls = {
		select: SelectControl,
		countedarea: TextareaControl,
	};

	const Fields = ( { type, id } ) => {
		const prop = wp.coreData.useEntityProp( 'postType', type, 'meta', id );
		if ( ! prop[ 0 ] ) {
			return null;
		}
		const [ meta, setMeta ] = prop;
		return el(
			Panel,
			{ name: 'espx-seo', title: 'Espx SEO' },
			el(
				Flex,
				{ direction: 'column', gap: 4 },
				conf.fields.map( ( field ) => {
					const value = meta[ field.key ] || '';
					const size = [ ...value ].length;
					return el( controls[ field.type ] || TextControl, {
						key: field.key,
						label: field.label,
						help:
							field.max && size
								? `${ size } / ${ field.max }`
								: field.help,
						value,
						options:
							field.type === 'select' ? field.options : undefined,
						// null borra el campo en lugar de guardarlo vacío.
						onChange: ( next ) =>
							setMeta( { [ field.key ]: next || null } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} );
				} ),
				el( ExternalLink, { href: conf.edit + id }, conf.more )
			)
		);
	};

	wp.plugins.registerPlugin( 'espx-seo', {
		render: () => {
			const { type, id } = wp.data.useSelect( ( select ) => {
				const editor = select( 'core/editor' );
				return {
					type: editor.getCurrentPostType(),
					id: editor.getCurrentPostId(),
				};
			}, [] );
			return conf.types.includes( type )
				? el( Fields, { type, id } )
				: null;
		},
	} );
} )( window.wp );
