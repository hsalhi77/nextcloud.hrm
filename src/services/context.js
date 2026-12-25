/**
 * Lightweight shared context for API requests.
 * Avoids a circular dependency between api.js and the company store.
 */

let activeCompanyId = null

/**
 * @param {number|null} id
 */
export function setActiveCompanyId(id) {
	activeCompanyId = id
}

/**
 * @returns {number|null}
 */
export function getActiveCompanyId() {
	return activeCompanyId
}
