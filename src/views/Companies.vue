<template>
	<div class="hrm-view">
		<h1>{{ t('Companies') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton type="primary" @click="openCreate">
				{{ t('Add company') }}
			</NcButton>
		</div>

		<EntityTable
			:items="companyStore.items"
			:columns="columns"
			:loading="companyStore.loading"
			:actions="tableActions"
			@row-click="openDetail"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'company-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="companyStore.loading"
				@submit="saveCompany"
				@cancel="closePanel" />
		</SlidePanel>

		<SlidePanel
			:title="selectedCompany?.title || ''"
			:open="uiStore.currentPanel === 'company-detail'"
			@close="closePanel">
			<EntityDetail
				:title="selectedCompany?.title || ''"
				:tabs="detailTabs"
				:active-tab="activeDetailTab"
				@update:active-tab="activeDetailTab = $event"
				@close="closePanel">
				<template #actions>
					<NcButton type="secondary" @click="openEdit(selectedCompany)">
						{{ t('Edit') }}
					</NcButton>
				</template>

				<template #summary>
					<dl class="hrm-detail-list">
						<div v-for="field in summaryFields" :key="field.key">
							<dt>{{ field.label }}</dt>
							<dd>{{ formatField(field.key) }}</dd>
						</div>
					</dl>

					<div class="hrm-company-departments">
						<h3>{{ t('Departments') }}</h3>
						<EntityTable
							:items="departmentStore.items"
							:columns="departmentColumns"
							:loading="departmentStore.loading"
							:searchable="false"
							:actions="[]" />
					</div>
				</template>

				<template #documents>
					<div class="hrm-company-documents">
						<div v-if="userStore.canEdit" class="hrm-company-documents__toolbar">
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
									:company-id="selectedCompany.id"
									:refresh-key="previewRefreshKey" />
							</template>
						</EntityTable>
					</div>
				</template>

				<template #attachments>
					<AttachmentList
						v-if="selectedCompany"
						object-type="company"
						:object-id="selectedCompany.id"
						:company-id="selectedCompany.id" />
				</template>
			</EntityDetail>
		</SlidePanel>

		<SlidePanel
			:title="t('Add document')"
			:open="uiStore.currentPanel === 'company-document-form'"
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
			:title="selectedDocument ? documentTypeLabel(selectedDocument.type) : ''"
			:open="uiStore.currentPanel === 'document-attachments'"
			@close="closePanel">
			<AttachmentList
				v-if="selectedDocument && selectedCompany"
				object-type="document"
				:object-id="selectedDocument.id"
				:company-id="selectedCompany.id" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntityTable from '../components/EntityTable.vue'
import EntityForm from '../components/EntityForm.vue'
import EntityDetail from '../components/EntityDetail.vue'
import AttachmentList from '../components/AttachmentList.vue'
import AttachmentPreview from '../components/AttachmentPreview.vue'
import SlidePanel from '../components/SlidePanel.vue'
import { createEntityStore } from '../stores/entities.js'
import { post } from '../services/api.js'
import { useUiStore } from '../stores/ui.js'
import { useUserStore } from '../stores/user.js'
import { useCompanyStore } from '../stores/company.js'
import { t } from '../utils/l10n.js'

const uiStore = useUiStore()
const userStore = useUserStore()
const appCompanyStore = useCompanyStore()
const companyStore = createEntityStore('companies', '/company')()
const cityStore = createEntityStore('cities', '/city')()
const authorityStore = createEntityStore('authorities', '/authority')()
const departmentStore = createEntityStore('departments', '/department')()
const documentStore = createEntityStore('documents', '/document')()

const formModel = ref({})
const selectedCompany = ref(null)
const activeDetailTab = ref('summary')
const documentFormModel = ref({})
const previewRefreshKey = ref(0)

const detailTabs = [
	{ id: 'summary', label: t('Details') },
	{ id: 'documents', label: t('Documents') },
	{ id: 'attachments', label: t('Attachments') },
]

const documentTypeOptions = [
	{ value: 'moa', label: t('Memorandum of Association (MOA)') },
	{ value: 'coi', label: t('Certificate of Incorporation (COI)') },
	{ value: 'labor_card', label: t('Labor Card') },
	{ value: 'immigration_card', label: t('Immigration Card') },
	{ value: 'resolution', label: t('Resolution') },
	{ value: 'trade_license', label: t('Trade License') },
	{ value: 'other', label: t('Other') },
]

const selectedDocument = ref(null)

const documentActions = [{ id: 'attachments', label: t('Attachments') }]

function onDocumentAction({ action, item }) {
	if (action === 'attachments') {
		selectedDocument.value = item
		uiStore.openPanel('document-attachments')
	}
}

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

const documentFormFields = [
	{ key: 'type', label: t('Type'), type: 'select', options: documentTypeOptions },
	{ key: 'details', label: t('Details'), type: 'text' },
	{ key: 'issue_date', label: t('Issue date'), type: 'date' },
	{ key: 'expiry_date', label: t('Expiry date'), type: 'date' },
	{ key: 'remarks', label: t('Remarks'), type: 'textarea' },
]

function openDocumentForm() {
	documentFormModel.value = {}
	uiStore.openPanel('company-document-form')
}

async function saveDocument() {
	const payload = { ...documentFormModel.value, company_id: selectedCompany.value?.id }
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
	if (selectedCompany.value) {
		loadCompanyChildren(selectedCompany.value.id)
	}
	if (isNew && saved && confirm(t('Document created. Add an attachment to it now?'))) {
		selectedDocument.value = saved
		uiStore.openPanel('document-attachments')
		return
	}
	closePanel()
}

async function loadCompanyChildren(companyId) {
	documentStore.loading = true
	try {
		documentStore.setItems(await post('/document/getall', { company_id: companyId }))
		previewRefreshKey.value++
	} finally {
		documentStore.loading = false
	}
}

const departmentColumns = [
	{ key: 'title', label: t('Name') },
]

const summaryFields = [
	{ key: 'title', label: t('Name') },
	{ key: 'license_number', label: t('License number') },
	{ key: 'oc_hr_city_id', label: t('City') },
	{ key: 'oc_hr_authoritylov_id', label: t('Authority') },
	{ key: 'description', label: t('Description') },
]

function formatField(key) {
	const item = selectedCompany.value
	if (!item) return ''
	switch (key) {
	case 'title':
		return item.title || item.gid || ''
	case 'oc_hr_city_id':
		return cityTitle(item.oc_hr_city_id)
	case 'oc_hr_authoritylov_id':
		return authorityTitle(item.oc_hr_authoritylov_id)
	default:
		return item[key] ?? ''
	}
}

const columns = [
	{ key: 'title', label: t('Name'), format: item => item.title || item.gid },
	{ key: 'license_number', label: t('License number') },
	{ key: 'oc_hr_city_id', label: t('City'), format: item => cityTitle(item.oc_hr_city_id) },
	{ key: 'oc_hr_authoritylov_id', label: t('Authority'), format: item => authorityTitle(item.oc_hr_authoritylov_id) },
	{ key: 'description', label: t('Description') },
]

const tableActions = computed(() => {
	const actions = [{ id: 'edit', label: t('Edit') }]
	if (userStore.isAdmin) {
		actions.push({ id: 'delete', label: t('Delete') })
	}
	return actions
})

const cityOptions = computed(() =>
	cityStore.items.map(city => ({ value: city.id, label: city.title }))
)

function cityTitle(cityId) {
	const city = cityStore.items.find(c => c.id === cityId)
	return city?.title || cityId || ''
}

function authorityTitle(authorityId) {
	const authority = authorityStore.items.find(a => a.id === authorityId)
	return authority?.title || authorityId || ''
}

const authorityOptions = computed(() => {
	const cityId = formModel.value.oc_hr_city_id
	if (!cityId) return []
	return authorityStore.items
		.filter(authority => authority.oc_hr_city_id === cityId)
		.map(authority => ({ value: authority.id, label: authority.title }))
})

const formFields = computed(() => [
	{ key: 'title', label: t('Name'), type: 'text' },
	{ key: 'license_number', label: t('License number'), type: 'text' },
	{ key: 'oc_hr_city_id', label: t('City'), type: 'select', options: cityOptions.value },
	{
		key: 'oc_hr_authoritylov_id',
		label: t('Authority'),
		type: 'select',
		options: authorityOptions.value,
	},
	{ key: 'description', label: t('Description'), type: 'textarea' },
])

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit company') : t('New company')
)

onMounted(() => {
	companyStore.fetchAll()
	cityStore.fetchAll()
	authorityStore.fetchAll()
})

// Reset the authority when it no longer belongs to the selected city.
watch(() => formModel.value.oc_hr_city_id, (cityId) => {
	const authorityId = formModel.value.oc_hr_authoritylov_id
	if (!authorityId) return
	const authority = authorityStore.items.find(a => a.id === authorityId)
	if (!authority || authority.oc_hr_city_id !== cityId) {
		formModel.value = { ...formModel.value, oc_hr_authoritylov_id: null }
	}
})

function openCreate() {
	formModel.value = {}
	selectedCompany.value = null
	uiStore.openPanel('company-form')
}

function openDetail(item) {
	selectedCompany.value = item
	activeDetailTab.value = 'summary'
	uiStore.openPanel('company-detail')
	departmentStore.fetchAll(item.id)
	loadCompanyChildren(item.id)
}

function openEdit(item) {
	if (!item) return
	formModel.value = { ...item }
	uiStore.openPanel('company-form')
}

function closePanel() {
	uiStore.closePanel()
	selectedCompany.value = null
	previewRefreshKey.value++
}

async function saveCompany() {
	const payload = { ...formModel.value }
	const wasNew = !payload.id
	let saved = null
	try {
		if (payload.id) {
			await companyStore.update(payload.id, payload)
		} else {
			saved = await companyStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	closePanel()
	companyStore.fetchAll()
	appCompanyStore.fetchCompanies()
	if (wasNew && saved?.id) {
		appCompanyStore.setActiveCompany(saved.id)
	}
}

async function removeCompany(item) {
	if (!confirm(t('Are you sure?'))) return
	try {
		await companyStore.remove(item.id)
	} catch (err) {
		alert(err.message || t('Delete failed'))
		return
	}
	companyStore.fetchAll()
	appCompanyStore.fetchCompanies()
	if (appCompanyStore.activeCompanyId === item.id) {
		appCompanyStore.setActiveCompany(null)
	}
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeCompany(item)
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

.hrm-detail-list {
	margin: 0;
	display: flex;
	flex-direction: column;
	gap: 8px;
}

.hrm-detail-list dt {
	font-weight: 600;
	color: var(--color-text-maxcontrast);
	font-size: 0.85em;
}

.hrm-detail-list dd {
	margin: 0 0 4px;
}

.hrm-company-departments {
	margin-top: 16px;
}

.hrm-company-departments h3 {
	margin: 0 0 8px;
	font-size: 14px;
}

.hrm-company-documents__toolbar {
	margin-bottom: 8px;
}
</style>
