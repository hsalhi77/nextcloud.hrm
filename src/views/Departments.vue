<template>
	<div class="hrm-view">
		<h1>{{ t('Departments') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add department') }}
			</NcButton>
		</div>

		<EntityTable
			:items="departmentStore.items"
			:columns="columns"
			:loading="departmentStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'department-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="departmentStore.loading"
				@submit="saveDepartment"
				@cancel="closePanel" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntityTable from '../components/EntityTable.vue'
import EntityForm from '../components/EntityForm.vue'
import SlidePanel from '../components/SlidePanel.vue'
import { createEntityStore } from '../stores/entities.js'
import { useCompanyStore } from '../stores/company.js'
import { useUserStore } from '../stores/user.js'
import { useUiStore } from '../stores/ui.js'
import { t } from '../utils/l10n.js'

const companyStore = useCompanyStore()
const userStore = useUserStore()
const uiStore = useUiStore()
const departmentStore = createEntityStore('departments', '/department')()

const formModel = ref({})

const columns = [
	{ key: 'title', label: t('Name') },
	{ key: 'oc_hr_companies_id', label: t('Company'), format: item => companyTitle(item.oc_hr_companies_id) },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const companyOptions = computed(() =>
	companyStore.companies.map(company => ({ value: company.id, label: company.title || company.gid }))
)

function companyTitle(companyId) {
	const company = companyStore.companies.find(c => c.id === companyId)
	return company ? (company.title || company.gid) : (companyId || '')
}

const formFields = computed(() => [
	{ key: 'company_id', label: t('Company'), type: 'select', options: companyOptions.value },
	{ key: 'title', label: t('Name'), type: 'text' },
])

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit department') : t('New department')
)

watch(() => companyStore.activeCompanyId, (companyId) => {
	if (companyId) {
		departmentStore.fetchAll(companyId)
	}
}, { immediate: true })

onMounted(() => {
	companyStore.fetchCompanies()
})

function openCreate() {
	formModel.value = { company_id: companyStore.activeCompanyId }
	uiStore.openPanel('department-form')
}

function openEdit(item) {
	formModel.value = { ...item, company_id: item.oc_hr_companies_id }
	uiStore.openPanel('department-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveDepartment() {
	const payload = { ...formModel.value }
	try {
		if (payload.id) {
			await departmentStore.update(payload.id, payload)
		} else {
			await departmentStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	const savedCompanyId = Number(payload.company_id) || null
	closePanel()
	if (savedCompanyId && savedCompanyId !== companyStore.activeCompanyId) {
		// The department was saved to a different company than the one
		// currently shown — switch context so the new row is visible.
		companyStore.setActiveCompany(savedCompanyId)
	} else if (companyStore.activeCompanyId) {
		departmentStore.fetchAll(companyStore.activeCompanyId)
	}
}

async function removeDepartment(item) {
	if (!confirm(t('Are you sure?'))) return
	await departmentStore.remove(item.id)
	if (companyStore.activeCompanyId) {
		departmentStore.fetchAll(companyStore.activeCompanyId)
	}
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeDepartment(item)
	}
}
</script>

<style scoped>
.hrm-view {
	padding: 24px;
}

.hrm-view__toolbar {
	margin-bottom: 16px;
}
</style>
