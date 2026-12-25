<template>
	<div class="hrm-view">
		<h1>{{ t('Employees') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add employee') }}
			</NcButton>
		</div>

		<EntityTable
			:items="employeeStore.items"
			:columns="columns"
			:loading="employeeStore.loading"
			:actions="tableActions"
			@row-click="openDetail"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'employee-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="employeeStore.loading"
				@submit="saveEmployee"
				@cancel="closePanel" />
		</SlidePanel>

		<SlidePanel
			:title="selectedEmployee?.title || ''"
			:open="uiStore.currentPanel === 'employee-detail'"
			@close="closePanel">
			<EntityDetail
				:title="selectedEmployee?.title || ''"
				:tabs="detailTabs"
				:active-tab="activeDetailTab"
				@update:active-tab="activeDetailTab = $event"
				@close="closePanel">
				<template #actions>
					<NcButton v-if="userStore.canEdit" type="secondary" @click="openEdit">
						{{ t('Edit') }}
					</NcButton>
					<NcButton v-if="userStore.canEdit" type="error" @click="removeEmployee">
						{{ t('Delete') }}
					</NcButton>
				</template>

				<template #summary>
					<dl class="hrm-detail-list">
						<div v-for="field in summaryFields" :key="field.key">
							<dt>{{ field.label }}</dt>
							<dd>{{ formatField(field.key) }}</dd>
						</div>
					</dl>
				</template>

				<template #documents>
					<div class="hrm-employee-documents">
						<div v-if="userStore.canEdit" class="hrm-employee-documents__toolbar">
							<NcButton type="secondary" @click="openDocumentForm">
								{{ t('Add document') }}
							</NcButton>
						</div>
						<EntityTable
							:items="documentStore.items"
							:columns="documentColumns"
							:loading="documentStore.loading"
							:searchable="false"
							:actions="documentActions"
							@action="onDocumentAction">
							<template #cell-preview="{ item }">
								<AttachmentPreview
									object-type="document"
									:object-id="item.id"
									:company-id="selectedEmployee.oc_hr_companies_id"
									:refresh-key="previewRefreshKey" />
							</template>
						</EntityTable>
					</div>
				</template>

				<template #leave>
					<EntityTable
						:items="leaveStore.items"
						:columns="leaveColumns"
						:loading="leaveStore.loading"
						:actions="[]" />
				</template>

				<template #transfers>
					<EntityTable
						:items="transferStore.items"
						:columns="transferColumns"
						:loading="transferStore.loading"
						:actions="[]" />
				</template>

				<template #salary>
					<EntityTable
						:items="salaryStore.items"
						:columns="salaryColumns"
						:loading="salaryStore.loading"
						:actions="[]" />
				</template>
			</EntityDetail>
		</SlidePanel>

		<SlidePanel
			:title="t('Add document')"
			:open="uiStore.currentPanel === 'document-form'"
			@close="closePanel">
			<EntityForm
				:fields="documentFormFields"
				v-model="documentFormModel"
				:submit-label="t('Create')"
				:cancel-label="t('Cancel')"
				@submit="saveDocument"
				@cancel="closePanel" />
		</SlidePanel>

		<SlidePanel
			:title="selectedDocument ? (documentTypeOptions.find(o => o.value === selectedDocument.type)?.label || selectedDocument.type) : ''"
			:open="uiStore.currentPanel === 'document-attachments'"
			@close="closePanel">
			<AttachmentList
				v-if="selectedDocument && selectedEmployee"
				object-type="document"
				:object-id="selectedDocument.id"
				:company-id="selectedEmployee.oc_hr_companies_id" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntityTable from '../components/EntityTable.vue'
import EntityForm from '../components/EntityForm.vue'
import EntityDetail from '../components/EntityDetail.vue'
import AttachmentList from '../components/AttachmentList.vue'
import AttachmentPreview from '../components/AttachmentPreview.vue'
import SlidePanel from '../components/SlidePanel.vue'
import { createEntityStore } from '../stores/entities.js'
import { post } from '../services/api.js'
import { useCompanyStore } from '../stores/company.js'
import { useUserStore } from '../stores/user.js'
import { useUiStore } from '../stores/ui.js'
import { t } from '../utils/l10n.js'
import { formatDate } from '../utils/date.js'

const companyStore = useCompanyStore()
const userStore = useUserStore()
const uiStore = useUiStore()

const employeeStore = createEntityStore('employees', '/employee')()
const documentStore = createEntityStore('documents', '/document')()
const leaveStore = createEntityStore('leave', '/leave')()
const transferStore = createEntityStore('transfers', '/transfer')()
const salaryStore = createEntityStore('salary', '/salary')()
const departmentStore = createEntityStore('departments', '/department')()
const countryStore = createEntityStore('countries', '/country')()

const selectedEmployee = ref(null)
const activeDetailTab = ref('summary')
const formModel = ref({})
const documentFormModel = ref({})
const previewRefreshKey = ref(0)

const documentTypeOptions = [
	{ value: 'contract', label: t('Contract') },
	{ value: 'passport', label: t('Passport') },
	{ value: 'visa', label: t('Visa') },
	{ value: 'id', label: t('ID') },
	{ value: 'labor_card', label: t('Labor card') },
	{ value: 'emirates_id', label: t('Emirates ID') },
	{ value: 'other', label: t('Other') },
]

const documentFormFields = [
	{ key: 'type', label: t('Type'), type: 'select', options: documentTypeOptions },
	{ key: 'details', label: t('Details'), type: 'text' },
	{ key: 'issue_date', label: t('Issue date'), type: 'date' },
	{ key: 'expiry_date', label: t('Expiry date'), type: 'date' },
	{ key: 'remarks', label: t('Remarks'), type: 'textarea' },
]

const selectedDocument = ref(null)

const documentActions = [{ id: 'attachments', label: t('Attachments') }]

function onDocumentAction({ action, item }) {
	if (action === 'attachments') {
		selectedDocument.value = item
		uiStore.openPanel('document-attachments')
	}
}

function openDocumentForm() {
	documentFormModel.value = {}
	uiStore.openPanel('document-form')
}

async function saveDocument() {
	const payload = { ...documentFormModel.value, employee_id: selectedEmployee.value?.id }
	const isNew = !payload.id
	let saved = null
	try {
		saved = isNew
			? await documentStore.create(payload)
			: await documentStore.update(payload.id, payload)
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	if (selectedEmployee.value) {
		loadEmployeeChildren(selectedEmployee.value.id)
	}
	if (isNew && saved && confirm(t('Document created. Add an attachment to it now?'))) {
		selectedDocument.value = saved
		uiStore.openPanel('document-attachments')
		return
	}
	closePanel()
}

function departmentTitle(deptId) {
	const dept = departmentStore.items.find(d => d.id === deptId)
	return dept?.title || ''
}

const columns = [
	{ key: 'title', label: t('Name') },
	{ key: 'position', label: t('Position') },
	{ key: 'department_id', label: t('Department'), format: item => departmentTitle(item.department_id) },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const detailTabs = [
	{ id: 'summary', label: t('Summary') },
	{ id: 'documents', label: t('Documents') },
	{ id: 'leave', label: t('Leave') },
	{ id: 'transfers', label: t('Transfers') },
	{ id: 'salary', label: t('Salary') },
]

const summaryFields = [
	{ key: 'title', label: t('Name') },
	{ key: 'position', label: t('Position') },
	{ key: 'gender', label: t('Gender') },
	{ key: 'birthdate', label: t('Birthdate') },
	{ key: 'induction_date', label: t('Induction date') },
	{ key: 'contact_no', label: t('Contact number') },
	{ key: 'local_address', label: t('Local address') },
]

function documentTypeLabel(value) {
	return documentTypeOptions.find(o => o.value === value)?.label || value
}

const documentColumns = [
	{ key: 'type', label: t('Type'), format: item => documentTypeLabel(item.type) },
	{ key: 'details', label: t('Details') },
	{ key: 'issue_date', label: t('Issue date') },
	{ key: 'expiry_date', label: t('Expiry date') },
	{ key: 'preview', label: t('Files') },
]

const leaveColumns = [
	{ key: 'from_date', label: t('From') },
	{ key: 'to_date', label: t('To') },
	{ key: 'number_of_days', label: t('Days') },
]

const transferColumns = [
	{ key: 'effective_date', label: t('Effective date') },
	{ key: 'designation', label: t('Designation') },
]

const salaryColumns = [
	{ key: 'type', label: t('Type') },
	{ key: 'amount', label: t('Amount') },
	{ key: 'effective_date', label: t('Effective date') },
]

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit employee') : t('New employee')
)

const genderOptions = [
	{ value: 'male', label: t('Male') },
	{ value: 'female', label: t('Female') },
]

const civilStatusOptions = [
	{ value: 'single', label: t('Single') },
	{ value: 'married', label: t('Married') },
]

const religionOptions = [
	{ value: 'muslim', label: t('Muslim') },
	{ value: 'christian', label: t('Christian') },
	{ value: 'hindu', label: t('Hindu') },
	{ value: 'sikh', label: t('Sikh') },
	{ value: 'other', label: t('Other') },
]

const accommodationOptions = [
	{ value: 'shared_accommodation', label: t('Shared accommodation') },
	{ value: 'live_out', label: t('Live out') },
]

const ticketOptions = [
	{ value: 'annual', label: t('Annual') },
	{ value: 'bi_annual', label: t('Bi-annual') },
]

const companyOptions = computed(() =>
	companyStore.companies.map(company => ({ value: company.id, label: company.title || company.gid }))
)

const departmentOptions = computed(() => {
	const companyId = formModel.value.company_id
	if (!companyId) return []
	return departmentStore.items
		.filter(dept => dept.oc_hr_companies_id === companyId)
		.map(dept => ({ value: dept.id, label: dept.title }))
})

const countryOptions = computed(() =>
	countryStore.items.map(country => ({ value: country.id, label: country.name }))
)

const formFields = computed(() => [
	{ key: 'company_id', label: t('Company'), type: 'select', options: companyOptions.value },
	{ key: 'title', label: t('Name'), type: 'text' },
	{ key: 'position', label: t('Position'), type: 'text' },
	{ key: 'department_id', label: t('Department'), type: 'select', options: departmentOptions.value },
	{ key: 'uid', label: t('Nextcloud user ID'), type: 'text' },
	{ key: 'oc_hr_country_id', label: t('Nationality'), type: 'select', options: countryOptions.value },
	{ key: 'birthdate', label: t('Birthdate'), type: 'date' },
	{ key: 'induction_date', label: t('Induction date'), type: 'date' },
	{ key: 'gender', label: t('Gender'), type: 'select', options: genderOptions },
	{ key: 'civil_status', label: t('Civil status'), type: 'select', options: civilStatusOptions },
	{ key: 'religion', label: t('Religion'), type: 'select', options: religionOptions },
	{ key: 'mother_language', label: t('Mother language'), type: 'text' },
	{ key: 'other_language', label: t('Other language'), type: 'text' },
	{ key: 'local_address', label: t('Local address'), type: 'textarea' },
	{ key: 'home_town_address', label: t('Home town address'), type: 'textarea' },
	{ key: 'contact_no', label: t('Contact number'), type: 'text' },
	{ key: 'accommodation', label: t('Accommodation'), type: 'select', options: accommodationOptions },
	{ key: 'ticket', label: t('Ticket'), type: 'select', options: ticketOptions },
])

// Load departments for the form's company and reset a department that no longer belongs.
watch(() => formModel.value.company_id, (companyId) => {
	if (companyId && companyId !== companyStore.activeCompanyId) {
		departmentStore.fetchAll(companyId)
	}
	const deptId = formModel.value.department_id
	if (!deptId) return
	const dept = departmentStore.items.find(d => d.id === deptId)
	if (!dept || dept.oc_hr_companies_id !== companyId) {
		formModel.value = { ...formModel.value, department_id: null }
	}
})

watch(() => companyStore.activeCompanyId, (companyId) => {
	if (companyId) {
		employeeStore.fetchAll(companyId)
		departmentStore.fetchAll(companyId)
	}
}, { immediate: true })

onMounted(() => {
	countryStore.fetchAll()
	companyStore.fetchCompanies()
	// Ensure employees are loaded when the component mounts
	if (companyStore.activeCompanyId) {
		employeeStore.fetchAll(companyStore.activeCompanyId)
	} else {
		// Fallback: try to load employees when activeCompanyId becomes available
		const watcher = watch(() => companyStore.activeCompanyId, (companyId) => {
			if (companyId) {
				employeeStore.fetchAll(companyId)
				watcher() // Clean up the watcher
			}
		}, { immediate: true })
	}
})

function openDetail(employee) {
	selectedEmployee.value = employee
	activeDetailTab.value = 'summary'
	uiStore.openPanel('employee-detail')
	loadEmployeeChildren(employee.id)
}

async function loadEmployeeChildren(employeeId) {
	documentStore.loading = true
	leaveStore.loading = true
	transferStore.loading = true
	salaryStore.loading = true
	try {
		documentStore.setItems(await post('/document/getall', { employee_id: employeeId }))
		previewRefreshKey.value++
		leaveStore.setItems(await post('/leave/getall', { employee_id: employeeId }))
		transferStore.setItems(await post('/transfer/getall', { employee_id: employeeId }))
		salaryStore.setItems(await post('/salary/getall', { employee_id: employeeId }))
	} finally {
		documentStore.loading = false
		leaveStore.loading = false
		transferStore.loading = false
		salaryStore.loading = false
	}
}

function openCreate() {
	formModel.value = { company_id: companyStore.activeCompanyId }
	uiStore.openPanel('employee-form')
}

function openEdit() {
	formModel.value = { ...selectedEmployee.value, company_id: selectedEmployee.value?.oc_hr_companies_id }
	uiStore.openPanel('employee-form')
}

function closePanel() {
	uiStore.closePanel()
	previewRefreshKey.value++
}

async function saveEmployee() {
	const payload = { ...formModel.value }
	try {
		if (payload.id) {
			await employeeStore.update(payload.id, payload)
		} else {
			await employeeStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	const savedCompanyId = Number(payload.company_id) || null
	closePanel()
	if (savedCompanyId && savedCompanyId !== companyStore.activeCompanyId) {
		companyStore.setActiveCompany(savedCompanyId)
	} else if (companyStore.activeCompanyId) {
		employeeStore.fetchAll(companyStore.activeCompanyId)
	}
}

async function removeEmployee() {
	if (!selectedEmployee.value) return
	if (!confirm(t('Are you sure you want to delete this employee?'))) return
	await employeeStore.remove(selectedEmployee.value.id)
	closePanel()
	if (companyStore.activeCompanyId) {
		employeeStore.fetchAll(companyStore.activeCompanyId)
	}
}

function onAction({ action, item }) {
	if (action === 'edit') {
		selectedEmployee.value = item
		openEdit()
	} else if (action === 'delete') {
		selectedEmployee.value = item
		removeEmployee()
	}
}

function formatField(key) {
	const value = selectedEmployee.value?.[key]
	if (key.includes('date')) return formatDate(value)
	return value || '-'
}
</script>

<style scoped>
.hrm-view {
	padding: 24px;
}

.hrm-view__toolbar {
	margin-bottom: 16px;
}

.hrm-detail-list {
	display: grid;
	grid-template-columns: max-content 1fr;
	gap: 8px 16px;
}

.hrm-detail-list dt {
	font-weight: 600;
}

.hrm-detail-list dd {
	margin: 0;
}

.hrm-employee-documents__toolbar {
	margin-bottom: 8px;
}
</style>
