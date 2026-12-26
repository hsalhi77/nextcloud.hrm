<template>
	<div class="hrm-entity-detail">
		<div v-if="$slots.actions" class="hrm-entity-detail__actions">
			<slot name="actions" />
		</div>

		<div class="hrm-entity-detail__tabs" role="tablist">
			<button
				v-for="tab in tabs"
				:key="tab.id"
				class="hrm-entity-detail__tab"
				:class="{ 'hrm-entity-detail__tab--active': activeTab === tab.id }"
				:aria-selected="activeTab === tab.id"
				role="tab"
				@click="$emit('update:activeTab', tab.id)">
				{{ tab.label }}
			</button>
		</div>

		<div class="hrm-entity-detail__content">
			<slot :name="activeTab" />
		</div>
	</div>
</template>

<script setup>
defineProps({
	title: {
		type: String,
		default: '',
	},
	tabs: {
		type: Array,
		default: () => [],
	},
	activeTab: {
		type: String,
		default: '',
	},
})

defineEmits(['update:activeTab'])
</script>

<style scoped>
.hrm-entity-detail {
	display: flex;
	flex-direction: column;
	--cm-accent: #C9A227;
	--cm-accent-rgb: 201, 162, 39;
}

.hrm-entity-detail__actions {
	display: flex;
	justify-content: flex-end;
	gap: 8px;
	margin-bottom: 4px;
}

.hrm-entity-detail__tabs {
	display: flex;
	gap: 2px;
	border-bottom: 1px solid var(--color-border);
	margin: 2px 0 8px;
	overflow-x: scroll;
	overflow-y: hidden;
	scrollbar-width: thin;
	padding-block-start: 2px;
	padding-block-end: 0;
}

.hrm-entity-detail__tab {
	flex-shrink: 0;
	white-space: nowrap;
	background: transparent;
	border: none;
	padding-block: 6px;
	padding-inline: 10px;
	font-size: 12px;
	font-weight: 600;
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	border-block-end: 3px solid transparent;
	border-radius: 6px 6px 0 0;
	transition: color 0.15s, border-color 0.15s, background 0.15s;
}

.hrm-entity-detail__tab:hover {
	background: var(--color-background-hover);
	color: var(--color-main-text);
}

.hrm-entity-detail__tab--active {
	color: var(--cm-accent, var(--color-primary-element));
	border-block-end-color: var(--cm-accent, var(--color-primary-element));
	background: rgba(var(--cm-accent-rgb, var(--color-primary-element-rgb)), 0.08);
}

.hrm-entity-detail__content {
	padding-top: 0;
}
</style>
