/**
 * Person form of the backend: offers the selected given names as call name, without saving the form.
 */
import DocumentService from '@typo3/core/document-service.js';

await DocumentService.ready();

for (const select of document.querySelectorAll('select[data-genealogy-given-names]')) {
	const list = document.querySelector(`select[data-formengine-input-name="${select.dataset.genealogyGivenNames}"]`);
	if (!list || select.disabled) {
		continue;
	}
	// A name that is removed by mistake and added again is still the call name.
	let chosenName = select.value;
	select.addEventListener('change', () => {
		chosenName = select.value;
	});

	new MutationObserver(() => {
		// The text of an option may be shortened, the title is not.
		const names = Array.from(list.options, (option) => (option.title || option.textContent).trim()).filter(Boolean);
		select.replaceChildren(...['', ...new Set(names)].map((name) => new Option(name, name)));
		select.value = names.includes(chosenName) ? chosenName : '';
	}).observe(list, { childList: true });
}
