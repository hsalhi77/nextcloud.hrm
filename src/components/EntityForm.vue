<template>
	<form class="hrm-entity-form" @submit.prevent="onSubmit">
		<div v-for="field in fields" :key="field.key" class="hrm-entity-form__field">
			<label v-if="field.type !== 'checkbox'" :for="`field-${field.key}`">{{ field.label }}</label>

			<NcTextField
				v-if="field.type === 'text'"
				:id="`field-${field.key}`"
				:model-value="modelValue[field.key] || ''"
				:label="field.label"
				@update:model-value="updateField(field.key, $event)" />

			<NcTextArea
				v-else-if="field.type === 'textarea'"
				:id="`field-${field.key}`"
				:model-value="modelValue[field.key] || ''"
				:label="field.label"
				@update:model-value="updateField(field.key, $event)" />

			<NcSelect
				v-else-if="field.type === 'select'"
				:id="`field-${field.key}`"
				:options="field.options"
				:model-value="selectedOption(field)"
				label="label"
				:placeholder="field.label"
				@update:model-value="updateField(field.key, $event?.value ?? null)" />

			<NcDateTimePicker
				v-else-if="field.type === 'date'"
				:id="`field-${field.key}`"
				:model-value="parseDate(modelValue[field.key])"
				:label="field.label"
				type="date"
				@update:model-value="updateField(field.key, formatDate($event))" />

			<NcTextField
				v-else-if="field.type === 'number'"
				:id="`field-${field.key}`"
				:model-value="modelValue[field.key] || ''"
				:label="field.label"
				type="number"
				@update:model-value="updateField(field.key, $event === '' ? null : Number($event))" />

			<NcCheckboxRadioSwitch
				v-else-if="field.type === 'checkbox'"
				:id="`field-${field.key}`"
				:model-value="Boolean(modelValue[field.key])"
				@update:model-value="updateField(field.key, $event)">
				{{ field.label }}
			</NcCheckboxRadioSwitch>
		</div>

		<div class="hrm-entity-form__actions">
			<NcButton
				type="primary"
				native-type="submit"
				:disabled="loading">
				{{ submitLabel || t('Save') }}
			</NcButton>
			<NcButton
				type="tertiary"
				:disabled="loading"
				@click="$emit('cancel')">
				{{ cancelLabel || t('Cancel') }}
			</NcButton>
		</div>
	</form>
</template>

<script setup>
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcDateTimePicker from '@nextcloud/vue/components/NcDateTimePicker'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcButton from '@nextcloud/vue/components/NcButton'
import { t } from '../utils/l10n.js'
import { formatDate, parseDate } from '../utils/date.js'

const props = defineProps({
	fields: {
		type: Array,
		default: () => [],
	},
	modelValue: {
		type: Object,
		default: () => ({}),
	},
	submitLabel: {
		type: String,
		default: '',
	},
	cancelLabel: {
		type: String,
		default: '',
	},
	loading: {
		type: Boolean,
		default: false,
	},
})

const emit = defineEmits(['update:modelValue', 'submit', 'cancel'])

function selectedOption(field) {
	const value = props.modelValue[field.key]
	return field.options?.find(option => option.value === value) || null
}

function updateField(key, value) {
	emit('update:modelValue', {
		...props.modelValue,
		[key]: value,
	})
}

function onSubmit() {
	emit('submit')
}
</script>

<style scoped>
.hrm-entity-form {
	display: flex;
	flex-direction: column;
	gap: 16px;
}

.hrm-entity-form__field {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.hrm-entity-form__field > label {
	font-weight: 600;
}

.hrm-entity-form__actions {
	display: flex;
	gap: 8px;
	margin-top: 8px;
}
</style>
