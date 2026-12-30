/**
 * Edit form: adds a button to the fields for names, professions, places, sources, titles, name additions and denominations. It opens a
 * window in which a new entry is described with all its fields.
 *
 * The description is stored in hidden fields of the edit form, for example "location_new1_city", and belongs to the text with the same
 * label in the other fields, for example "54411 Hermeskeil (DEU, RP)". Everything is saved together with the person.
 *
 * Without JavaScript there are no buttons, and a new entry only consists of its text.
 */
const MAX_SIMILAR = 8;
const normalizeSpaces = (text) => text.trim().replace(/\s+/g, ' ');
const cleanName = (text) => normalizeSpaces(text).replace(/^[#\s]+/, '');
// Without accents, upper case, and the zip code and country of places
const simplify = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/^\d{4,5} (?=\D)/, '').replace(/ \([a-z]{3}(, [^)]*)?\)$/, '');

// Several given names share one field, separated by commas.
const isNameList = (field) => field.dataset.gyNames === '1';
const readEntries = (field) => (isNameList(field) ? field.value.split(',') : [field.value]).map(cleanName).filter((entry) => entry !== '');

/** Replaces an entry of a field. In a field with several names, a new one is added if there is nothing to replace. */
function writeEntry(field, oldEntry, entry) {
	if (isNameList(field)) {
		const entries = readEntries(field);
		const index = entries.indexOf(oldEntry);
		entries.splice(index < 0 ? entries.length : index, 1, entry);
		field.value = [...new Set(entries)].join(', ');
	} else {
		field.value = entry;
	}
	// Others add a field for the next entry and update the targets of source details.
	field.dispatchEvent(new Event('input', { bubbles: true }));
	field.dispatchEvent(new Event('change', { bubbles: true }));
}

const editForm = document.querySelector('form.gy-form:has([data-gy-records])');
const types = new Map();

/** One type of entries, for example places */
class RecordType {
	constructor(dialog) {
		this.dialog = dialog;
		this.table = dialog.dataset.gyTable;
		this.form = dialog.querySelector('form');
		this.list = document.getElementById(`gy-list-${this.table}`);
		this.existingLabels = new Set(Array.from(this.list.options, (option) => option.value));
		this.nameField = this.form.querySelector('[data-gy-label]');
		// Name of the field for the source of a place or name
		this.sourceField = this.form.querySelector('input[list="gy-list-source"]')?.name;
		this.similar = this.form.querySelector('[data-gy-similar]');
		this.title = this.form.querySelector('h3').textContent;
		// Hidden fields of the edit form by row and name
		this.rows = new Map();
		for (const field of editForm.querySelectorAll(`[data-gy-records] [data-gy-row^="${this.table}_new"]`)) {
			const { gyRow, gyField } = field.dataset;
			this.rows.set(gyRow, { ...this.rows.get(gyRow), [gyField]: field });
		}

		this.nameField.addEventListener('input', () => this.showSimilar());
		this.form.elements.country?.addEventListener('change', () => this.fillRegions());
		this.form.querySelector('[data-gy-cancel]').addEventListener('click', () => this.dialog.close());
		// Also called if the editor presses the enter key. The browser checks the form afterwards.
		this.form.querySelector('[type="submit"]').addEventListener('click', () => this.checkFields());
		this.form.addEventListener('input', () => {
			for (const field of this.form.elements) {
				field.setCustomValidity('');
			}
		});
		this.form.addEventListener('submit', (event) => {
			event.preventDefault();
			this.apply();
		});
		// A click on the background does nothing, so nothing gets lost by accident.
		this.dialog.addEventListener('close', () => {
			this.target = null;
			// The field for the source of a place or name would look like a reference.
			this.form.reset();
		});
	}

	/** Must return the same text as RelatedRecords::buildDescriptionLabel(). */
	buildLabel(values) {
		const name = cleanName(values[this.nameField.name]);
		if (this.table !== 'location' || name === '') {
			return name;
		}
		const { country, region } = this.form.elements;
		const codes = [
			Array.from(country.options).find((option) => option.value === values.country)?.dataset.gyCode,
			this.findRegions(values.country).find(([uid]) => String(uid) === values.region)?.[2],
		].filter(Boolean);

		return normalizeSpaces((Number(values.zip) > 0 ? `${Number(values.zip)} ` : '') + name + (codes.length > 0 ? ` (${codes.join(', ')})` : ''));
	}

	findRegions(country) {
		this.regions ??= JSON.parse(this.form.elements.region.dataset.gyRegions);
		const option = Array.from(this.form.elements.country.options).find((candidate) => candidate.value === country);

		return this.regions[option?.dataset.gyNumber] ?? [];
	}

	fillRegions() {
		const { country, region } = this.form.elements;
		region.replaceChildren(new Option('', ''), ...this.findRegions(country.value).map(([uid, label]) => new Option(label, uid)));
		region.disabled = region.options.length === 1;
	}

	getRowValues(row) {
		return Object.fromEntries(Object.entries(this.rows.get(row)).map(([name, field]) => [name, field.value]));
	}

	getRowLabel(row) {
		return this.buildLabel(this.getRowValues(row));
	}

	findRow(label) {
		return label === '' ? undefined : Array.from(this.rows.keys()).find((row) => this.getRowLabel(row) === label);
	}

	/** Returns all fields that can contain the label of an entry of this type. */
	findReferences() {
		const hiddenFields = this.table !== 'source' ? [] : Array.from(types.values())
			.filter((type) => type.sourceField)
			.flatMap((type) => Array.from(type.rows.values(), (row) => row[type.sourceField]));

		return [...document.querySelectorAll(`input[list="gy-list-${this.table}"]`), ...hiddenFields];
	}

	/** Returns the existing entries and the described ones. */
	getLabels() {
		return [...new Set([...this.existingLabels, ...Array.from(this.rows.keys(), (row) => this.getRowLabel(row)).filter((label) => label !== '')])];
	}

	updateList() {
		const labels = this.getLabels();
		if (document.querySelector(`input[list="${this.list.id}"][data-gy-names="1"]`)) {
			// name-suggestions.js changes the options of this list.
			this.list.dispatchEvent(new CustomEvent('gy-names', { detail: labels }));
		} else if (labels.length !== this.list.options.length || labels.some((label, index) => label !== this.list.options[index].value)) {
			this.list.replaceChildren(...labels.map((label) => new Option('', label)));
		}
	}

	/** Returns a row without values, or one that no field refers to any more. */
	findFreeRow() {
		const labels = new Set(this.findReferences().flatMap(readEntries));

		return Array.from(this.rows.keys()).find((row) => !labels.has(this.getRowLabel(row)));
	}

	/**
	 * @param {HTMLInputElement|null} target Field that gets the label
	 * @param {string|undefined} row Existing description, otherwise a new one is added
	 * @param {string} name Unknown text of the field, it is replaced by the label
	 */
	open(target, row, name = '') {
		this.row = row ?? this.findFreeRow();
		if (this.row === undefined) {
			alert(this.dialog.dataset.gyLimit);
			return;
		}
		this.target = target;
		this.unknownText = name;
		this.oldLabel = row === undefined ? '' : this.getRowLabel(row);
		this.form.reset();
		for (const field of this.form.elements) {
			field.setCustomValidity('');
		}
		const values = row === undefined ? {} : this.getRowValues(row);
		if (row === undefined) {
			const place = this.table === 'location' ? name.match(/^(\d{4,5}) (.+)$/) : null;
			values[this.nameField.name] = place ? place[2] : name;
			if (place) {
				values.zip = place[1];
			}
			// Country and region of a new place
			for (const field of this.form.querySelectorAll('[data-gy-default]')) {
				values[field.name] = field.dataset.gyDefault;
			}
		}
		for (const field of this.form.elements) {
			if (field.name === '') {
				continue;
			}
			if (field.name === 'region') {
				this.fillRegions();
			}
			if (field.type === 'checkbox') {
				field.checked = values[field.name] === '1';
			} else {
				field.value = values[field.name] ?? '';
			}
		}
		this.form.querySelector('h3').textContent = row === undefined ? this.title : this.dialog.dataset.gyEdit.replace('%s', this.oldLabel);
		this.showSimilar();
		this.dialog.showModal();
		updateButtons();
	}

	getFormValues() {
		return Object.fromEntries(Array.from(this.form.elements).filter((field) => field.name !== '').map((field) => [
			field.name,
			field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value.trim(),
		]));
	}

	showSimilar() {
		const name = simplify(cleanName(this.nameField.value));
		const labels = this.getLabels().filter((label) => {
			const existingName = simplify(label);
			return label !== this.oldLabel && (existingName === name || (name.length > 2 && existingName.includes(name)) || (existingName.length > 3 && name.includes(existingName)));
		});
		// The best matches first
		labels.sort((first, second) => Math.abs(simplify(first).length - name.length) - Math.abs(simplify(second).length - name.length));
		this.similar.hidden = name === '' || labels.length === 0;
		this.similar.querySelector('.gy-form__buttons').replaceChildren(...labels.slice(0, MAX_SIMILAR).map((label) => createButton(label, () => {
			this.setReferences(label);
			this.dialog.close();
			updateButtons();
		})));
	}

	checkFields() {
		const values = this.getFormValues();
		const label = this.buildLabel(values);
		const isUsed = this.existingLabels.has(label) || Array.from(this.rows.keys()).some((row) => row !== this.row && this.getRowLabel(row) === label);
		const isPersonName = this.nameField.dataset.gyLabel === 'person';
		const isNameValid = !/[<>|{}\\]/.test(label) && /[\p{L}\p{N}]/u.test(values[this.nameField.name])
			&& (!isPersonName || (!/"/.test(label) && /\p{L}/u.test(label)))
			&& (this.table !== 'givennames' || !label.includes(','));
		const { exists, name, pair } = { exists: this.dialog.dataset.gyExists, name: this.dialog.dataset.gyName, pair: this.dialog.dataset.gyPair };
		this.nameField.setCustomValidity(values[this.nameField.name] !== '' && !isNameValid ? name : (label !== '' && isUsed ? exists : ''));
		const { latitude, longitude } = this.form.elements;
		if (latitude) {
			latitude.setCustomValidity(values.latitude === '' && values.longitude !== '' ? pair : '');
			longitude.setCustomValidity(values.longitude === '' && values.latitude !== '' ? pair : '');
		}
	}

	apply() {
		const values = this.getFormValues();
		for (const [name, field] of Object.entries(this.rows.get(this.row))) {
			field.value = values[name] ?? '';
			field.disabled = false;
		}
		this.updateList();
		this.setReferences(this.buildLabel(values));
		this.dialog.close();
		updateButtons();
	}

	/** Enters the label in the field the window was opened for, and in all fields that contain the old label. */
	setReferences(label) {
		if (this.target) {
			writeEntry(this.target, this.unknownText, label);
		}
		if (this.oldLabel !== '') {
			this.findReferences()
				.filter((field) => readEntries(field).includes(this.oldLabel))
				.forEach((field) => writeEntry(field, this.oldLabel, label));
		}
	}
}

function createButton(text, onClick) {
	const button = document.createElement('button');
	button.type = 'button';
	button.textContent = text;
	button.addEventListener('click', onClick);

	return button;
}

/** One field, or several for the same purpose, with its buttons */
const fields = [];

function addButtons(container, type) {
	const element = container.querySelector('.gy-form__multiple, input');
	const wrapper = document.createElement('div');
	wrapper.className = 'gy-form__reference';
	element.replaceWith(wrapper);
	const getInputs = () => (element.matches('input') ? [element] : Array.from(element.children));
	const button = createButton('+', () => {
		const inputs = getInputs();
		// An unknown text becomes the name of the new entry.
		const findUnknown = (input) => readEntries(input).find((entry) => !type.existingLabels.has(entry) && type.findRow(entry) === undefined);
		const unknown = inputs.find((input) => findUnknown(input) !== undefined);
		const target = unknown ?? inputs.find((input) => input.value.trim() === '') ?? inputs.at(-1);
		type.open(target, undefined, unknown ? findUnknown(unknown) : '');
	});
	button.title = type.title;
	button.setAttribute('aria-label', type.title);
	const editButtons = document.createElement('div');
	editButtons.className = 'gy-form__buttons';
	wrapper.append(element, button, editButtons);
	fields.push({ type, getInputs, editButtons });
}

/** Shows a button for each new entry with a description. */
function updateButtons() {
	for (const { type, getInputs, editButtons } of fields) {
		const labels = [...new Set(getInputs().flatMap(readEntries))].filter((label) => !type.existingLabels.has(label) && type.findRow(label) !== undefined);
		if (JSON.stringify(labels) !== editButtons.dataset.labels) {
			editButtons.dataset.labels = JSON.stringify(labels);
			editButtons.replaceChildren(...labels.map((label) => createButton(
				type.dialog.dataset.gyEdit.replace('%s', label),
				() => type.open(null, type.findRow(label)),
			)));
		}
	}
}

if (editForm) {
	for (const dialog of document.querySelectorAll('dialog[data-gy-table]')) {
		types.set(dialog.dataset.gyTable, new RecordType(dialog));
	}
	for (const container of document.querySelectorAll('[data-gy-list]')) {
		const type = types.get(container.dataset.gyList);
		if (type) {
			addButtons(container, type);
		}
	}
	const update = () => {
		for (const type of types.values()) {
			for (const row of type.rows.keys()) {
				const label = type.getRowLabel(row);
				// PHP limits the number of fields in a request.
				Object.values(type.rows.get(row)).forEach((field) => { field.disabled = label === ''; });
			}
			type.updateList();
		}
		updateButtons();
	};
	document.addEventListener('input', updateButtons);
	document.addEventListener('change', updateButtons);
	// Browsers restore the fields after "back" and "reload".
	window.addEventListener('pageshow', update);
	update();
}
