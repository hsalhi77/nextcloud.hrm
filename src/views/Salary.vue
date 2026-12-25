<template>
	<div class="hrm-view">
		<h1>{{ t('Salary') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add salary') }}
			</NcButton>
		</div>

		<EntityTable
			:items="salaryStore.items"
			:columns="columns"
			:loading="salaryStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'salary-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="salaryStore.loading"
				@submit="saveSalary"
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
const salaryStore = createEntityStore('salary', '/salary', {
	dateFields: ['effective_date'],
})()

const formModel = ref({})

const columns = [
	{ key: 'type', label: t('Type') },
	{ key: 'amount', label: t('Amount') },
	{ key: 'effective_date', label: t('Effective date') },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const salaryTypeOptions = [
	{ value: 'basic', label: t('Basic') },
	{ value: 'allowance', label: t('Allowance') },
	{ value: 'increment', label: t('Increment') },
	{ value: 'bonus', label: t('Bonus') },
	{ value: 'live_out', label: t('Live out') },
]

const formFields = [
	{ key: 'oc_hr_employee_id', label: t('Employee'), type: 'number' },
	{ key: 'type', label: t('Type'), type: 'select', options: salaryTypeOptions },
	{ key: 'specific', label: t('Specific'), type: 'text' },
	{ key: 'amount', label: t('Amount'), type: 'number' },
	{ key: 'effective_date', label: t('Effective date'), type: 'date' },
]

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit salary') : t('New salary')
)

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('salary-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('salary-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveSalary() {
	const payload = { ...formModel.value }
	if (payload.id) {
		await salaryStore.update(payload.id, payload)
	} else {
		await salaryStore.create(payload)
	}
	closePanel()
}

async function removeSalary(item) {
	if (!confirm(t('Are you sure?'))) return
	await salaryStore.remove(item.id)
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeSalary(item)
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
