/* Panel SEO del editor del sitio. Sin compilación: usa los paquetes que ya trae WordPress. */
( ( wp ) => {
	'use strict';
	const conf = window.espxSeoEditor;
	if ( ! conf || ! wp.editor?.PluginDocumentSettingPanel ) {
		return;
	}
	const Panel = wp.editor.PluginDocumentSettingPanel;
	const el = wp.element.createElement;
	const {
		Button,
		ExternalLink,
		Flex,
		SelectControl,
		TextControl,
		TextareaControl,
	} = wp.components;
	const controls = {
		select: SelectControl,
		countedarea: TextareaControl,
	};

	/* Pide las propuestas con el texto que hay en el editor, aunque no se haya guardado. */
	const ask = ( id, kw ) => {
		const editor = wp.data.select( 'core/editor' );
		return window
			.fetch( conf.ai.ajax, {
				method: 'POST',
				credentials: 'same-origin',
				body: new URLSearchParams( {
					action: 'espx_suggest',
					_ajax_nonce: conf.ai.nonce,
					kind: 'post',
					id,
					keys: 'title,desc,kw',
					draft_title: editor.getEditedPostAttribute( 'title' ) || '',
					draft_text: editor.getEditedPostContent(),
					draft_kw: kw,
				} ),
			} )
			.then( ( r ) => r.json() )
			.then( ( r ) =>
				r.success
					? r.data
					: Promise.reject(
							new Error( r.data?.message || conf.ai.invalid )
						)
			);
	};

	/* Botón Sugerir y sus propuestas. */
	const Suggest = ( { id, kw, onUse } ) => {
		const [ state, setState ] = wp.element.useState( {} );
		const { busy, error, items = {} } = state;
		const drop = ( key ) => {
			const { [ key ]: gone, ...rest } = items;
			setState( { items: rest } );
			return gone;
		};
		const run = () => {
			setState( { busy: true } );
			ask( id, kw )
				.then( ( data ) => setState( { items: data } ) )
				.catch( ( e ) => setState( { error: e.message } ) );
		};
		return el(
			Flex,
			{ direction: 'column', gap: 4 },
			el(
				Button,
				{
					variant: 'secondary',
					disabled: busy,
					onClick: run,
					style: { alignSelf: 'flex-start' },
				},
				conf.ai.run
			),
			el(
				'p',
				{ 'aria-live': 'polite', style: { margin: 0 } },
				( busy && conf.ai.busy ) || error || conf.ai.notice
			),
			conf.fields
				.filter( ( field ) => items[ field.key.slice( 6 ) ] )
				.map( ( field ) => {
					const key = field.key.slice( 6 );
					return el(
						'div',
						{ key },
						el( 'strong', null, field.label ),
						el( 'p', null, items[ key ].value ),
						items[ key ].note && el( 'p', null, items[ key ].note ),
						el(
							Flex,
							{ justify: 'flex-start' },
							el(
								Button,
								{
									variant: 'primary',
									size: 'small',
									onClick: () =>
										onUse( field.key, drop( key ).value ),
								},
								conf.ai.use
							),
							el(
								Button,
								{
									variant: 'tertiary',
									size: 'small',
									onClick: () => drop( key ),
								},
								conf.ai.discard
							)
						)
					);
				} )
		);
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
				conf.ai &&
					el( Suggest, {
						id,
						kw: meta._espx_kw || '',
						onUse: ( key, value ) => setMeta( { [ key ]: value } ),
					} ),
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
