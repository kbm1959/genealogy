/**
 * Suggests a name for each of several given names separated by commas.
 *
 * Browsers compare the suggestions with the whole text of the field. After "Anna, " the suggestions therefore become
 * "Anna, Maria", "Anna, Marta" and so on. Without JavaScript only the first name gets suggestions.
 */
for (const input of document.querySelectorAll('[data-gy-names="1"]')) {
	const list = input.list;
	const names = Array.from(list.options, (option) => option.value);
	let currentPrefix = '';

	input.addEventListener('input', () => {
		const typedNames = input.value.split(',').slice(0, -1).map((name) => name.trim()).filter(Boolean);
		const prefix = typedNames.map((name) => `${name}, `).join('');
		if (prefix === currentPrefix) {
			return;
		}

		currentPrefix = prefix;
		list.replaceChildren(...names
			.filter((name) => !typedNames.includes(name))
			.map((name) => new Option('', prefix + name)));
	});
}
