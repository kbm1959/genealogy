/**
 * Person form of the backend: takes over the address of a partner or parent. Nothing is saved yet.
 */
import FormEngine from '@typo3/backend/form-engine.js';

function setText(name, value) {
	const field = document.querySelector(`[data-formengine-input-name="${name}"]`);
	if (!field) {
		return;
	}
	field.value = value;
	const hiddenField = document.querySelector(`input[type="hidden"][name="${name}"]`);
	if (hiddenField) {
		hiddenField.value = value;
	}
	field.dispatchEvent(new Event('change', { bubbles: true }));
}

function setPlace(name, value, label) {
	const list = document.querySelector(`select[data-formengine-input-name="${name}"]`);
	if (!list) {
		return;
	}
	if (value !== '') {
		FormEngine.setSelectOptionFromExternalSource(name, value, label, label);
		return;
	}
	list.replaceChildren();
	document.querySelector(`input[type="hidden"][name="${name}"]`).value = '';
}

document.addEventListener('click', (event) => {
	const button = event.target.closest('button[data-genealogy-address]');
	if (!button) {
		return;
	}
	const { city, cityLabel, ...texts } = JSON.parse(button.dataset.genealogyAddress);
	const getName = (field) => `${button.dataset.genealogyPrefix}[${field}]`;
	for (const [field, value] of Object.entries(texts)) {
		setText(getName(field), value);
	}
	setPlace(getName('city'), city, cityLabel);
	const isInUse = document.querySelector(`input[type="checkbox"][data-formengine-input-name="${getName('address_in_use')}"]`);
	if (isInUse && !isInUse.checked) {
		isInUse.click();
	}
});
