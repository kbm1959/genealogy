/**
 * Shows the photos of a person in a gallery (PhotoSwipe, https://photoswipe.com).
 *
 * The links inside of an element with the class "gy-photos" are the photos of the gallery. Only the link with the
 * first photo is visible. Without JavaScript it opens the large photo.
 */
import PhotoSwipeLightbox from '../Vendor/PhotoSwipe/photoswipe-lightbox.esm.min.js';

const gallery = new PhotoSwipeLightbox({
	gallery: '.gy-photos',
	children: 'a',
	pswpModule: () => import('../Vendor/PhotoSwipe/photoswipe.esm.min.js'),
	bgOpacity: 0.95,
	// Space for the buttons and the description
	padding: { top: 60, right: 0, bottom: 60, left: 0 },
	// A click shows the photo in its full size, small photos are doubled.
	secondaryZoomLevel: (zoom) => Math.max(1, zoom.fit * 2),
});

// Text for screen readers: the alternative text, the description, the title, or the name of the person
gallery.addFilter('domItemData', (photo, link) => {
	photo.alt = link.dataset.alt || link.dataset.description || link.dataset.title || link.parentElement.querySelector('img').alt;

	return photo;
});

/**
 * First line: title, second line: description (date). Missing parts are left out.
 */
function buildCaption({ title, description, date }) {
	const lines = [];
	if (title && title !== description) {
		const line = document.createElement('strong');
		line.textContent = title;
		lines.push(line);
	}
	const text = description && date ? `${description} (${date})` : description || date;
	if (text) {
		const line = document.createElement('div');
		line.textContent = text;
		lines.push(line);
	}

	return lines;
}

gallery.on('uiRegister', () => {
	gallery.pswp.ui.registerElement({
		name: 'description',
		className: 'gy-photo-description',
		appendTo: 'root',
		onInit: (element, pswp) => {
			pswp.on('change', () => {
				element.replaceChildren(...buildCaption(pswp.currSlide.data.element.dataset));
			});
		},
	});
});

gallery.init();
