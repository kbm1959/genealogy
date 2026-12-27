/**
 * Shows the sections of the edit form as tabs. All sections stay in the form, so everything is submitted together.
 *
 * Without JavaScript the sections are displayed one below the other.
 */
for (const form of document.querySelectorAll('.gy-form:has(.gy-form__tab)')) {
	const panels = Array.from(form.querySelectorAll('.gy-form__tab'));
	const tabList = document.createElement('div');
	tabList.className = 'gy-form__tabs';
	tabList.setAttribute('role', 'tablist');

	const tabs = panels.map((panel) => {
		const tab = document.createElement('button');
		tab.type = 'button';
		tab.id = `${panel.id}-button`;
		tab.textContent = panel.querySelector('h3').textContent;
		tab.classList.toggle('gy-form__tab-error', panel.querySelector('.gy-form__field--error') !== null);
		tab.setAttribute('role', 'tab');
		tab.setAttribute('aria-controls', panel.id);
		tab.addEventListener('click', () => show(panel));
		panel.setAttribute('role', 'tabpanel');
		panel.setAttribute('aria-labelledby', tab.id);

		return tab;
	});

	function show(shownPanel) {
		panels.forEach((panel, index) => {
			const isShown = panel === shownPanel;
			panel.hidden = !isShown;
			tabs[index].setAttribute('aria-selected', String(isShown));
			// The tab key leaves the tabs, the arrow keys switch between them.
			tabs[index].tabIndex = isShown ? 0 : -1;
		});
	}

	tabList.addEventListener('keydown', (event) => {
		const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
		if (step === undefined) {
			return;
		}
		event.preventDefault();
		const index = (tabs.indexOf(event.target) + step + tabs.length) % tabs.length;
		show(panels[index]);
		tabs[index].focus();
	});

	// The browser refuses to submit the form if a field is invalid (for example the email address). It has to be visible.
	let hasInvalidField = false;
	form.addEventListener('invalid', (event) => {
		const panel = event.target.closest('.gy-form__tab');
		if (panel && !hasInvalidField) {
			hasInvalidField = true;
			setTimeout(() => { hasInvalidField = false; });
			show(panel);
		}
	}, true);

	tabList.append(...tabs);
	panels[0].before(tabList);
	show(panels.find((panel) => panel.querySelector('.gy-form__field--error')) ?? panels[0]);
}
