( function ( blocks, element, ServerSideRender, blockEditor, i18n ) {
	blocks.registerBlockType( 'kettle-ledger-data-complaints-desk/form', {
		apiVersion: 3,
		title: i18n.__( 'Data complaints form', 'kettle-ledger-data-complaints-desk' ),
		category: 'widgets',
		icon: 'privacy',
		supports: { multiple: false },
		edit: function () {
			return element.createElement(
				'div',
				blockEditor.useBlockProps( { inert: '' } ),
				element.createElement( ServerSideRender, { block: 'kettle-ledger-data-complaints-desk/form' } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.i18n );
