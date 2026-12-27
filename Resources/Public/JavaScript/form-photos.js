/**
 * Edit form: changes the order of the photos. Each photo gets two arrows and a list with all positions.
 *
 * The server gets the order in one hidden field. Without JavaScript the order can not be changed.
 */
for (const list of document.querySelectorAll('[data-gy-photo-order]')) {
	const orderField = document.getElementById(list.dataset.gyPhotoOrder);
	const { gyPosition, gyUp, gyDown } = list.dataset;
	const controls = new Map();
	// Forms for new photos that are not used yet are hidden.
	const visiblePhotos = () => Array.from(list.querySelectorAll('[data-gy-photo]')).filter((photo) => !photo.hidden);

	function createButton(text, label, onClick) {
		const button = document.createElement('button');
		button.type = 'button';
		button.textContent = text;
		button.title = label;
		button.setAttribute('aria-label', label);
		button.addEventListener('click', onClick);

		return button;
	}

	function move(photo, position, control) {
		const others = visiblePhotos().filter((other) => other !== photo);
		if (position < others.length) {
			others[position].before(photo);
		} else {
			others.at(-1).after(photo);
		}
		orderField.value = visiblePhotos().map((visible) => visible.dataset.gyPhoto).join(',');
		update();
		// The browser forgets the focus of moved elements. A button is disabled at the first and last position.
		(control.disabled ? controls.get(photo).select : control).focus();
		photo.scrollIntoView({ block: 'nearest' });
	}

	function update() {
		const photos = visiblePhotos();
		photos.forEach((photo, index) => {
			const { box, up, down, select } = controls.get(photo);
			box.hidden = photos.length < 2;
			up.disabled = index === 0;
			down.disabled = index === photos.length - 1;
			select.replaceChildren(...photos.map((other, position) => new Option(`${position + 1} / ${photos.length}`, position)));
			select.selectedIndex = index;
		});
	}

	for (const photo of list.querySelectorAll('[data-gy-photo]')) {
		const box = document.createElement('div');
		const select = document.createElement('select');
		const up = createButton('↑', gyUp, () => move(photo, visiblePhotos().indexOf(photo) - 1, up));
		const down = createButton('↓', gyDown, () => move(photo, visiblePhotos().indexOf(photo) + 1, down));
		box.className = 'gy-form__position';
		box.setAttribute('role', 'group');
		box.setAttribute('aria-label', gyPosition);
		select.setAttribute('aria-label', gyPosition);
		select.addEventListener('change', () => move(photo, select.selectedIndex, select));
		box.append(up, select, down);
		photo.querySelector('.gy-form__photo-file').append(box);
		controls.set(photo, { box, up, down, select });
	}

	// The button of form-records.js shows another form.
	list.addEventListener('click', update);
	update();
}
