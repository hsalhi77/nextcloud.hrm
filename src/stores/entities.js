import { defineStore } from 'pinia'
import { ref } from 'vue'
import { post, postForm } from '../services/api.js'

/**
 * Normalise a Doctrine date envelope to an ISO date string.
 * @param {object} item
 * @param {string} field
 */
function normaliseDate(item, field) {
	if (item && item[field] && typeof item[field] === 'object' && item[field].date) {
		item[field] = item[field].date.slice(0, 10)
	}
}

/**
 * Generic entity store factory.
 *
 * @param {string} name
 * @param {string} endpoint
 * @param {object} options
 * @param {string[]} [options.dateFields=[]]
 * @param {object} [options.customActions={}]
 */
export function createEntityStore(name, endpoint, options = {}) {
	const { dateFields = [], customActions = {} } = options

	return defineStore(name, () => {
		const items = ref([])
		const selectedItem = ref(null)
		const loading = ref(false)
		const error = ref(null)
		let _pendingFetch = null

		/**
		 * Normalise date fields on one or more items.
		 * @param {Array|object} data
		 * @returns {Array}
		 */
		function _normalise(data) {
			const list = Array.isArray(data) ? data : [data]
			list.forEach(item => {
				dateFields.forEach(field => normaliseDate(item, field))
			})
			return list
		}

		/**
		 * Merge optional explicit company id with payload.
		 * @param {object} payload
		 * @param {number|null} companyId
		 */
		function _withCompany(payload, companyId = null) {
			if (companyId) {
				return { ...payload, company_id: companyId }
			}
			return payload
		}

		/**
		 * Fetch all items for the active (or explicit) company.
		 * @param {number|null} companyId
		 */
		async function fetchAll(companyId = null) {
			if (_pendingFetch) {
				// Wait for the in-flight fetch, then fall through and fetch
				// fresh data for the requested company. Returning the pending
				// promise as-is would show the previous company's rows.
				try {
					await _pendingFetch
				} catch (e) {
					// The previous fetch failed; proceed with the fresh fetch.
				}
			}
			loading.value = true
			error.value = null
			_pendingFetch = (async () => {
				try {
					const data = await post(`${endpoint}/getall`, _withCompany({}, companyId))
					items.value = _normalise(data)
				} catch (err) {
					error.value = err.message
					throw err
				} finally {
					loading.value = false
					_pendingFetch = null
				}
			})()
			return _pendingFetch
		}

		/**
		 * Fetch a single item by id.
		 * @param {number} id
		 */
		async function fetchOne(id) {
			const data = await post(`${endpoint}/show`, { id })
			const item = _normalise(data)[0]
			if (item) {
				selectedItem.value = item
				const idx = items.value.findIndex(i => i.id === id)
				if (idx !== -1) {
					items.value.splice(idx, 1, item)
				} else {
					items.value.push(item)
				}
			}
			return item
		}

		/**
		 * Create a new item.
		 * @param {object} payload
		 */
		async function create(payload) {
			const data = await post(`${endpoint}/create`, payload)
			const normalised = _normalise(data)[0]
			if (normalised) {
				items.value.push(normalised)
			}
			return normalised
		}

		/**
		 * Update an existing item.
		 * @param {number} id
		 * @param {object} payload
		 */
		async function update(id, payload) {
			await post(`${endpoint}/update`, { ...payload, id })
			return fetchOne(id)
		}

		/**
		 * Remove an item by id.
		 * @param {number} id
		 */
		async function remove(id) {
			await post(`${endpoint}/delete`, { id })
			const idx = items.value.findIndex(item => item.id === id)
			if (idx !== -1) {
				items.value.splice(idx, 1)
			}
		}

		/**
		 * Replace the local item list.
		 * @param {Array} newItems
		 */
		function setItems(newItems) {
			items.value = _normalise(newItems)
		}

		return {
			items,
			selectedItem,
			loading,
			error,
			fetchAll,
			fetchOne,
			create,
			update,
			remove,
			setItems,
			...customActions,
		}
	})
}
