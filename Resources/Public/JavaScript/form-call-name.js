/**
 * Edit form: the call name becomes a select box with the given names. Without JavaScript it is a text field.
 */
const input = document.getElementById('gy-call_name');
const givenNames = document.getElementById('gy-first_name');
if (input && givenNames) {
	const select = document.createElement('select');
	select.id = input.id;
	select.name = input.name;
	// While a given name is typed, it is not complete for a moment, so the choice is kept.
	let chosenName = input.value;

	const update = () => {
		const names = [...new Set(givenNames.value.split(',').map((name) => name.trim().replace(/\s+/g, ' ')).filter(Boolean))];
		select.replaceChildren(...['', ...names].map((name) => new Option(name, name)));
		select.value = names.includes(chosenName) ? chosenName : '';
	};
	select.addEventListener('change', () => {
		chosenName = select.value;
	});
	givenNames.addEventListener('input', update);
	givenNames.addEventListener('change', update);
	update();
	input.replaceWith(select);
}
