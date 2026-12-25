<template>
	<Teleport to="#hrm-slide-panel-target">
		<transition name="hrm-slide">
			<aside
				v-if="open"
				class="hrm-slide-panel"
				role="dialog"
				aria-modal="true"
				:aria-label="title">
				<header class="hrm-slide-panel__header">
					<h2 class="hrm-slide-panel__title">{{ title }}</h2>
					<NcButton
						type="tertiary"
						:aria-label="t('Close panel')"
						@click="$emit('close')">
						<template #icon>
							<CloseIcon :size="20" />
						</template>
					</NcButton>
				</header>
				<div class="hrm-slide-panel__content">
					<slot />
				</div>
			</aside>
		</transition>
	</Teleport>
</template>

<script setup>
import NcButton from '@nextcloud/vue/components/NcButton'
import CloseIcon from 'vue-material-design-icons/Close.vue'
import { t } from '../utils/l10n.js'

defineProps({
	title: {
		type: String,
		default: '',
	},
	open: {
		type: Boolean,
		default: false,
	},
})

defineEmits(['close'])
</script>

<style scoped>
.hrm-slide-panel {
	position: absolute;
	top: 0;
	inset-inline-end: 0;
	width: min(420px, 100vw);
	max-width: 100vw;
	height: 100%;
	background: var(--color-main-background);
	border-inline-start: 1px solid var(--color-border);
	box-shadow: var(--color-box-shadow);
	z-index: 100;
	display: flex;
	flex-direction: column;
}

.hrm-slide-panel__header {
	display: flex;
	align-items: center;
	justify-content: flex-end;
	padding: 2px 12px;
	border-bottom: none;
	background: transparent;
	min-height: 32px;
}

.hrm-slide-panel__title {
	display: none;
}

.hrm-slide-panel__content {
	flex: 1;
	overflow-y: auto;
	padding: 4px 16px 16px;
}

.hrm-slide-enter-active,
.hrm-slide-leave-active {
	transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.hrm-slide-enter-from,
.hrm-slide-leave-to {
	transform: translateX(100%);
}

[dir='rtl'] .hrm-slide-panel {
	box-shadow: -4px 0 16px rgba(0, 0, 0, 0.1);
}
</style>
