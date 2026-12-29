/**
 * Edit form: adds fields for further entries, shows the forms for new partnerships, relations, events, names and photos one after
 * another, offers the sources of the form for new source details, and checks the size of photos before they are sent.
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

for (const container of document.querySelectorAll('[data-gy-targets]')) {
	const form = container.closest('form');
	const targets = JSON.parse(container.dataset.gyTargets);
	const selects = container.querySelectorAll('select[data-gy-target]');
	const findFields = (name) => Array.from(form.querySelectorAll(`[name*="[${name}]"]:not([type="hidden"])`));

	// The options are the same as in EditFormBuilder::buildDetailRows().
	const isDeleted = (record) => record !== undefined && findFields(`${record}_delete`).some((field) => field.checked);
	const buildOptions = (target) => {
		const marriage = target.value.match(/^marriage_\d+/)?.[0];
		const child = target.value.match(/^.*(?:event|name)_\d+$/)?.[0];
		if (isDeleted(marriage) || isDeleted(child)) {
			return [];
		}
		const sources = findFields(target.source).map((field) => field.value.trim().replace(/\s+/g, ' ')).filter((source) => source !== '');
		return [...new Set(sources)].map((source) => [`${target.label} – ${source}`, `${target.value}|${source}`]);
	};
	const update = () => {
		const options = targets.flatMap(buildOptions);
		for (const select of selects) {
			const value = select.value;
			select.replaceChildren(new Option('', ''), ...options.map(([text, optionValue]) => new Option(text, optionValue)));
			select.value = options.some(([, optionValue]) => optionValue === value) ? value : '';
		}
	};
	form.addEventListener('change', (event) => {
		if (!container.contains(event.target)) {
			update();
		}
	});
	// Browsers restore the fields after "back" and "reload".
	window.addEventListener('pageshow', update);
	update();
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
