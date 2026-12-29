/**
 * Edit form: adds fields for further entries, shows the forms for new partnerships, relations, events, names and photos one after
 * another, and checks the size of photos before they are sent.
 *
 * Without JavaScript each field has one empty entry, and all forms for new records are visible.
 */
const MAX_ENTRIES = 10;

for (const container of document.querySelectorAll('.gy-form__multiple')) {
	container.addEventListener('input', () => {
		const last = container.lastElementChild;
		if (last.value.trim() === '' || container.children.length >= MAX_ENTRIES) {
			return;
		}
		const next = last.cloneNode();
		next.removeAttribute('id');
		next.value = '';
		container.append(next);
	});
}

/**
 * Shows or hides the form for a new record. Hidden forms are empty, so their fields are not sent: PHP limits the number of
 * fields in a request.
 */
function toggleForm(form, isShown) {
	form.hidden = !isShown;
	if (form.querySelector('input[type="file"]')) {
		return;
	}
	for (const field of form.querySelectorAll('input, select, textarea')) {
		field.disabled = field.closest('details[hidden]') !== null;
	}
}

for (const container of document.querySelectorAll('.gy-form__new')) {
	// The form for a new partnership contains forms for new events.
	const forms = Array.from(container.querySelectorAll(':scope > details'));
	const button = document.createElement('button');
	button.type = 'button';
	button.textContent = container.dataset.gyAdd;
	forms.forEach((form) => toggleForm(form, form.open));
	button.hidden = forms.every((form) => !form.hidden);

	button.addEventListener('click', () => {
		const form = forms.find((candidate) => candidate.hidden);
		toggleForm(form, true);
		form.open = true;
		form.querySelector('input:not([type="hidden"]), select').focus();
		button.hidden = forms.every((candidate) => !candidate.hidden);
	});
	container.append(button);
}

for (const form of document.querySelectorAll('form[data-gy-max-file]')) {
	const inputs = Array.from(form.querySelectorAll('input[type="file"]'));
	const maxFile = Number(form.dataset.gyMaxFile);
	// The other fields need some space, too. 0 means that there is no limit.
	const maxRequest = Number(form.dataset.gyMaxRequest) > 0 ? Number(form.dataset.gyMaxRequest) - 1024 * 1024 : Infinity;

	form.addEventListener('change', (event) => {
		if (!inputs.includes(event.target)) {
			return;
		}
		let total = 0;
		for (const input of inputs) {
			const size = input.files[0]?.size ?? 0;
			total += size;
			input.setCustomValidity(size > maxFile || total > maxRequest ? input.dataset.gyTooLarge : '');
		}
		event.target.reportValidity();
	});

	// A second click must not create a second proposal.
	const button = form.querySelector('button[type="submit"]');
	form.addEventListener('submit', () => { button.disabled = true; });
	window.addEventListener('pageshow', () => { button.disabled = false; });
}
