export default () => {
	const init = () => {
		document.addEventListener( 'owcms:content-loaded', ( event ) => {
			const { title } = event.detail;

			if ( ! title ) {
				return;
			}

			setDocumentTitle( title );
			setBreadcrumbTitle( title );
		} );
	};

	const setDocumentTitle = ( title ) => {
		document.title = title;
	};

	const setBreadcrumbTitle = ( title ) => {
		const crumb = document.querySelector(
			'.breadcrumbs-wrapper [aria-current="page"] [itemprop="name"]'
		);

		if ( crumb ) {
			crumb.textContent = title;
		}
	};

	init();
};
