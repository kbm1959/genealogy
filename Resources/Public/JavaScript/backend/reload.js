/**
 * Forms of the backend: reloads the form after a change of a select box only if other fields or options are needed.
 * See the PHP class ReloadIfNeeded.
 */
import FormEngine from '@typo3/backend/form-engine.js';

FormEngine.registerOnFieldChangeHandler('genealogy-reload-if-needed', ({ elementName, variant, variants, reload }) => {
	const { value } = document.querySelector(`select[name="${CSS.escape(elementName)}"]`);
	// Reloading saves the form. Without a value the field is incomplete, so the form waits for the next choice.
	if (value !== '' && (variants[value] ?? '') !== variant) {
		FormEngine.processOnFieldChange([reload]);
	}
});
