/**
 * Opens the page with the selected sorting of the progeny or ancestors. The value of each entry is its address.
 *
 * The new page starts at the same scroll position, because only the order of the list below the dropdown changes.
 */
const STORAGE_KEY = 'gy-sorting-position';

for (const select of document.querySelectorAll('[data-gy-sorting="1"]')) {
	select.addEventListener('change', () => {
		sessionStorage.setItem(STORAGE_KEY, String(window.scrollY));
		window.location.assign(select.value);
	});

	// After going back, browsers may show the page as it was left, with the sorting of the other page.
	window.addEventListener('pageshow', () => {
		const current = Array.from(select.options).findIndex((option) => option.defaultSelected);
		select.selectedIndex = Math.max(0, current);
	});
}

const position = sessionStorage.getItem(STORAGE_KEY);
if (position !== null) {
	sessionStorage.removeItem(STORAGE_KEY);
	window.scrollTo({ top: Number(position), behavior: 'instant' });
}
