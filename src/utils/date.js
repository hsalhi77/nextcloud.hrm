import { getLocale } from '@nextcloud/l10n'

const locale = getLocale().replace(/_/g, '-')

/**
 * Parse a value into a local Date object.
 * Accepts Date instances, ISO strings, or Doctrine {date: '...'} envelopes.
 *
 * @param {string|Date|object|null|undefined} value
 * @returns {Date|null}
 */
export function parseDate(value) {
	if (!value) return null
	if (value instanceof Date) return value

	if (value && typeof value === 'object' && value.date) {
		value = value.date
	}

	const normalized = String(value).trim().slice(0, 10)
	if (!/^\d{4}-\d{2}-\d{2}$/.test(normalized)) return null

	const [year, month, day] = normalized.split('-').map(Number)
	const date = new Date(year, month - 1, day)
	if (isNaN(date.getTime())) return null
	return date
}

/**
 * Format a date as ISO YYYY-MM-DD.
 *
 * @param {string|Date|object|null|undefined} value
 * @returns {string}
 */
export function formatDate(value) {
	const date = parseDate(value)
	if (!date || isNaN(date.getTime())) return ''

	const year = date.getFullYear()
	const month = String(date.getMonth() + 1).padStart(2, '0')
	const day = String(date.getDate()).padStart(2, '0')
	return `${year}-${month}-${day}`
}

/**
 * Format a date for display using the user's Nextcloud locale.
 *
 * @param {string|Date|object|null|undefined} value
 * @returns {string}
 */
export function formatDateLocale(value) {
	const date = parseDate(value)
	if (!date || isNaN(date.getTime())) return ''
	return date.toLocaleDateString(locale)
}

/**
 * Check whether a value is a valid date.
 *
 * @param {string|Date|object|null|undefined} value
 * @returns {boolean}
 */
export function isValidDate(value) {
	const date = parseDate(value)
	return date !== null && !isNaN(date.getTime())
}
