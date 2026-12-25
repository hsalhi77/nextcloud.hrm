import { translate, translatePlural } from '@nextcloud/l10n'

/**
 * Translate a string for the hrm app.
 * @param {string} text
 * @param {object} [vars]
 * @param {number} [count]
 * @param {object} [options]
 * @returns {string}
 */
export function t(text, vars, count, options) {
	return translate('hrm', text, vars, count, options)
}

/**
 * Translate a plural string for the hrm app.
 * @param {string} singular
 * @param {string} plural
 * @param {number} count
 * @param {object} [vars]
 * @returns {string}
 */
export function n(singular, plural, count, vars) {
	return translatePlural('hrm', singular, plural, count, vars)
}

/**
 * Return the localized title for an entity.
 * @param {object|null|undefined} item
 * @returns {string}
 */
export function localizedTitle(item) {
	if (!item) return ''
	return t(item.title || '')
}

/**
 * Build dropdown options with a localized label property.
 * @param {Array} items
 * @returns {Array}
 */
export function titledOptions(items) {
	return (items || []).map(item => ({
		...item,
		label: localizedTitle(item),
	}))
}
