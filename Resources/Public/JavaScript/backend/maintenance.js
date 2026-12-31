/**
 * Backend module: opens the chosen family tree or part of a report and selects all records of a table.
 */
document.addEventListener('change', (event) => {
	if (event.target.matches('[data-genealogy-navigate]')) {
		window.location.href = event.target.value;
		return;
	}
	const table = event.target.closest('table');
	if (!table) {
		return;
	}
	const selectAll = table.querySelector('[data-genealogy-select-all]');
	const items = [...table.querySelectorAll('tbody input[type="checkbox"]')];
	if (!selectAll || items.length === 0) {
		return;
	}
	if (event.target === selectAll) {
		items.forEach((item) => { item.checked = selectAll.checked; });
	}
	const checked = items.filter((item) => item.checked).length;
	selectAll.checked = checked === items.length;
	selectAll.indeterminate = checked > 0 && checked < items.length;
});
