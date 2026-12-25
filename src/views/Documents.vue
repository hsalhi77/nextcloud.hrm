<template>
	<div class="hrm-view">
		<h1>{{ t('Documents') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add document') }}
			</NcButton>
		</div>

		<EntityTable
			:items="documentStore.items"
			:columns="columns"
			:loading="documentStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'document-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="documentStore.loading"
				@submit="saveDocument"
				@cancel="closePanel" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntityTable from '../components/EntityTable.vue'
import EntityForm from '../components/EntityForm.vue'
import SlidePanel from '../components/SlidePanel.vue'
import { createEntityStore } from '../stores/entities.js'
import { post } from '../services/api.js'
import { useCompanyStore } from '../stores/company.js'
import { useUserStore } from '../stores/user.js'
import { useUiStore } from '../stores/ui.js'
import { t } from '../utils/l10n.js'

const userStore = useUserStore()
const uiStore = useUiStore()
const companyStore = useCompanyStore()
const documentStore = createEntityStore('documents', '/document', {
	dateFields: ['issue_date', 'expiry_date'],
})()

const formModel = ref({})

function companyTitle(companyId) {
	const company = companyStore.companies.find(c => c.id === companyId)
	return company ? (company.title || company.gid) : (companyId || '')
}

function documentKind(item) {
	return item.oc_hr_employee_id ? t('Employee') : t('Company')
}

const columns = [
	{ key: 'kind', label: t('Kind'), format: documentKind },
	{ key: 'oc_hr_company_id', label: t('Company'), format: item => companyTitle(item.oc_hr_company_id) },
	{ key: 'type', label: t('Type'), format: item => documentTypeOptions.find(o => o.value === item.type)?.label || item.type },
	{ key: 'details', label: t('Details') },
	{ key: 'issue_date', label: t('Issue date') },
	{ key: 'expiry_date', label: t('Expiry date') },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const documentTypeOptions = [
	{ value: 'contract', label: t('Contract') },
	{ value: 'passport', label: t('Passport') },
	{ value: 'visa', label: t('Visa') },
	{ value: 'id', label: t('ID') },
	{ value: 'labor_card', label: t('Labor card') },
	{ value: 'emirates_id', label: t('Emirates ID') },
	{ value: 'other', label: t('Other') },
]

const formFields = [
	{ key: 'oc_hr_employee_id', label: t('Employee'), type: 'number' },
	{ key: 'type', label: t('Type'), type: 'select', options: documentTypeOptions },
	{ key: 'details', label: t('Details'), type: 'textarea' },
	{ key: 'issue_date', label: t('Issue date'), type: 'date' },
	{ key: 'expiry_date', label: t('Expiry date'), type: 'date' },
	{ key: 'remarks', label: t('Remarks'), type: 'textarea' },
]

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit document') : t('New document')
)

onMounted(() => {
	companyStore.fetchCompanies()
	fetchAllDocuments()
})

async function fetchAllDocuments() {
	documentStore.loading = true
	try {
		const data = await post('/document/getall', { all: 1 })
		documentStore.setItems(Array.isArray(data) ? data : [])
	} finally {
		documentStore.loading = false
	}
}

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('document-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('document-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveDocument() {
	const payload = { ...formModel.value }
	try {
		if (payload.id) {
			await documentStore.update(payload.id, payload)
		} else {
			await documentStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	closePanel()
	fetchAllDocuments()
}

async function removeDocument(item) {
	if (!confirm(t('Are you sure?'))) return
	try {
		await documentStore.remove(item.id)
	} catch (err) {
		alert(err.message || t('Delete failed'))
		return
	}
	fetchAllDocuments()
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeDocument(item)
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
