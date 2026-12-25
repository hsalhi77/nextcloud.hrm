import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import { getActiveCompanyId } from './context.js'

const api = axios.create({
	headers: {
		Accept: 'application/json',
		'Content-Type': 'application/json',
	},
})

/**
 * Build an app-relative URL
 * @param {string} path
 * @returns {string}
 */
export function appUrl(path) {
	return generateUrl(`/apps/hrm${path}`)
}

/**
 * Attach the current company_id to a payload when it is not already present.
 * @param {object} payload
 * @returns {object}
 */
function withCompany(payload = {}) {
	const companyId = getActiveCompanyId()
	if (companyId && !payload.company_id) {
		return { ...payload, company_id: companyId }
	}
	return payload
}

/**
 * Unwrap the backend response envelope.
 * Supports both {message: 'succes', data: ...} and {success: true, data: ...}.
 * @param {Promise} request
 * @returns {Promise<any>}
 */
async function unwrap(request) {
	const { data } = await request
	if (data && typeof data === 'object') {
		if ('success' in data) {
			if (data.success !== true) {
				throw new Error(data.message || 'Request failed')
			}
			return data.data
		}
		if ('message' in data) {
			if (data.message !== 'succes') {
				throw new Error(data.message || 'Request failed')
			}
			return data.data
		}
	}
	return data
}

/**
 * GET request
 * @param {string} path
 * @returns {Promise<any>}
 */
export function get(path) {
	return unwrap(api.get(appUrl(path)))
}

/**
 * POST request. Automatically attaches the active company_id to the payload.
 * @param {string} path
 * @param {object} payload
 * @returns {Promise<any>}
 */
export function post(path, payload = {}) {
	return unwrap(api.post(appUrl(path), withCompany(payload)))
}

/**
 * PUT request
 * @param {string} path
 * @param {object} payload
 * @returns {Promise<any>}
 */
export function put(path, payload = {}) {
	return unwrap(api.put(appUrl(path), withCompany(payload)))
}

/**
 * DELETE request
 * @param {string} path
 * @returns {Promise<any>}
 */
export function del(path) {
	return unwrap(api.delete(appUrl(path)))
}

/**
 * POST multipart/form-data request (for file uploads). Automatically attaches the active company_id.
 * @param {string} path
 * @param {FormData} formData
 * @returns {Promise<any>}
 */
export function postForm(path, formData) {
	const companyId = getActiveCompanyId()
	if (companyId && !formData.has('company_id')) {
		formData.append('company_id', companyId)
	}
	return unwrap(api.post(appUrl(path), formData, {
		headers: { 'Content-Type': 'multipart/form-data' },
	}))
}

export default api
