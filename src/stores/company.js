import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { post } from '../services/api.js'
import { setActiveCompanyId } from '../services/context.js'

const STORAGE_KEY = 'hrm.activeCompany'

export const useCompanyStore = defineStore('company', () => {
	const companies = ref([])
	const loading = ref(false)
	const error = ref(null)
	const activeCompanyId = ref(null)

	const activeCompany = computed(() => {
		return companies.value.find(company => company.id === activeCompanyId.value) || null
	})

	watch(activeCompanyId, (id) => {
		setActiveCompanyId(id)
	}, { immediate: true })

	/**
	 * Load the list of companies the current user can access.
	 */
	async function fetchCompanies() {
		loading.value = true
		error.value = null
		try {
			const data = await post('/company/getall', {})
			companies.value = Array.isArray(data) ? data : []

			const storedId = parseInt(localStorage.getItem(STORAGE_KEY), 10)
			if (storedId && companies.value.some(c => c.id === storedId)) {
				setActiveCompany(storedId)
			} else if (companies.value.length && !activeCompany.value) {
				setActiveCompany(companies.value[0].id)
			}
		} catch (err) {
			error.value = err.message
			throw err
		} finally {
			loading.value = false
		}
	}

	/**
	 * Set the active company and persist it to localStorage.
	 * @param {number} id
	 */
	function setActiveCompany(id) {
		activeCompanyId.value = id
		localStorage.setItem(STORAGE_KEY, String(id))
	}

	return {
		companies,
		loading,
		error,
		activeCompanyId,
		activeCompany,
		fetchCompanies,
		setActiveCompany,
	}
})
