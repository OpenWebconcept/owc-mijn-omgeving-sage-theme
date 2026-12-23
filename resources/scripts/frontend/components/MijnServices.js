export default () => {
	const init = () => {
		setDocumentTitle();
	};

	const setDocumentTitle = () => {
		document.addEventListener( 'owcms:content-loaded', ( event ) => {
			if ( event.detail.title ) {
				document.title = event.detail.title;
			}
		} );
	};

	init();
};
