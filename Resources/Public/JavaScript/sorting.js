/**
 * Opens the page with the selected sorting of the progeny or ancestors. The value of each entry is its address.
 */
for (const select of document.querySelectorAll('[data-gy-sorting="1"]')) {
	select.addEventListener('change', () => window.location.assign(select.value));

	// After going back, browsers may show the page as it was left, with the sorting of the other page.
	window.addEventListener('pageshow', () => {
		const current = Array.from(select.options).findIndex((option) => option.defaultSelected);
		select.selectedIndex = Math.max(0, current);
	});
}
