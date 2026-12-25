<template>
	<div class="hrm-view">
		<h1>{{ t('Transfers') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add transfer') }}
			</NcButton>
		</div>

		<EntityTable
			:items="transferStore.items"
			:columns="columns"
			:loading="transferStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'transfer-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="transferStore.loading"
				@submit="saveTransfer"
				@cancel="closePanel" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntityTable from '../components/EntityTable.vue'
import EntityForm from '../components/EntityForm.vue'
import SlidePanel from '../components/SlidePanel.vue'
import { createEntityStore } from '../stores/entities.js'
import { useUserStore } from '../stores/user.js'
import { useUiStore } from '../stores/ui.js'
import { t } from '../utils/l10n.js'

const userStore = useUserStore()
const uiStore = useUiStore()
const transferStore = createEntityStore('transfers', '/transfer', {
	dateFields: ['effective_date', 'due_date'],
})()

const formModel = ref({})

const columns = [
	{ key: 'effective_date', label: t('Effective date') },
	{ key: 'designation', label: t('Designation') },
	{ key: 'amount', label: t('Amount') },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const formFields = [
	{ key: 'oc_hr_employee_id', label: t('Employee'), type: 'number' },
	{ key: 'from_hr_departments_id', label: t('From department'), type: 'number' },
	{ key: 'to_hr_departments_id', label: t('To department'), type: 'number' },
	{ key: 'designation', label: t('Designation'), type: 'text' },
	{ key: 'effective_date', label: t('Effective date'), type: 'date' },
	{ key: 'leave_salary', label: t('Leave salary'), type: 'checkbox' },
	{ key: 'amount', label: t('Amount'), type: 'number' },
	{ key: 'due_date', label: t('Due date'), type: 'date' },
]

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit transfer') : t('New transfer')
)

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('transfer-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('transfer-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveTransfer() {
	const payload = { ...formModel.value }
	if (payload.id) {
		await transferStore.update(payload.id, payload)
	} else {
		await transferStore.create(payload)
	}
	closePanel()
}

async function removeTransfer(item) {
	if (!confirm(t('Are you sure?'))) return
	await transferStore.remove(item.id)
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeTransfer(item)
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
