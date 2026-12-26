document.addEventListener( 'click', ( event ) => {
	const link = event.target.closest( '.espx-video[data-id]' );
	if ( ! link || event.ctrlKey || event.metaKey ) {
		return;
	}
	event.preventDefault();
	const frame = document.createElement( 'iframe' );
	frame.src =
		'https://www.youtube-nocookie.com/embed/' +
		encodeURIComponent( link.dataset.id ) +
		'?autoplay=1';
	frame.title = link.querySelector( 'img' ).alt;
	frame.allow =
		'accelerometer; autoplay; encrypted-media; picture-in-picture';
	frame.allowFullscreen = true;
	frame.className = 'espx-video-frame';
	link.replaceWith( frame );
	frame.focus();
} );
