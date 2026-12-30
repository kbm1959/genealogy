/**
 * Edit form: adds buttons that take over the address of a partner or parent. Without JavaScript there are no buttons.
 */
for (const container of document.querySelectorAll('[data-gy-addresses]')) {
	const form = container.closest('form');
	for (const { label, values } of JSON.parse(container.dataset.gyAddresses)) {
		const button = document.createElement('button');
		button.type = 'button';
		button.textContent = label;
		button.addEventListener('click', () => {
			for (const [name, value] of Object.entries(values)) {
				const field = form.querySelector(`[name$="[data][${name}]"]`);
				field.value = value;
				field.dispatchEvent(new Event('change', { bubbles: true }));
			}
			form.querySelector('input[type="checkbox"][name$="[data][address_in_use]"]').checked = true;
		});
		container.append(button);
	}
}
