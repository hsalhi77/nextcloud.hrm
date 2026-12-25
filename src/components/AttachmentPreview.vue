<template>
	<div v-if="attachments.length" class="hrm-att-preview">
		<div v-if="firstPdf" class="hrm-att-preview__pdf">
			<iframe
				:src="fileUrl(firstPdf.id) + '#view=FitH&toolbar=0'"
				class="hrm-att-preview__pdf-frame"
				:title="firstPdf.fileName" />
		</div>
		<div class="hrm-att-preview__items">
			<a
				v-for="att in attachments.slice(0, 3)"
				:key="att.id"
				class="hrm-att-preview__item"
				:href="fileUrl(att.id)"
				target="_blank"
				rel="noopener"
				:title="att.fileName">
				<img
					v-if="isImage(att)"
					:src="fileUrl(att.id)"
					:alt="att.fileName"
					class="hrm-att-preview__thumb">
				<span v-else class="hrm-att-preview__file">
					<FileDocumentIcon :size="16" />
					<span class="hrm-att-preview__name">{{ att.fileName }}</span>
				</span>
			</a>
			<span v-if="attachments.length > 3" class="hrm-att-preview__more">
				+{{ attachments.length - 3 }}
			</span>
		</div>
	</div>
	<span v-else class="hrm-att-preview__none">—</span>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import FileDocumentIcon from 'vue-material-design-icons/FileDocument.vue'
import { post, appUrl } from '../services/api.js'

const props = defineProps({
	objectType: {
		type: String,
		required: true,
	},
	objectId: {
		type: Number,
		required: true,
	},
	companyId: {
		type: Number,
		required: true,
	},
	refreshKey: {
		type: Number,
		default: 0,
	},
})

const attachments = ref([])

watch(() => [props.objectId, props.refreshKey], () => {
	if (props.objectId > 0) {
		fetchAttachments()
	} else {
		attachments.value = []
	}
}, { immediate: true })

async function fetchAttachments() {
	try {
		const data = await post('/attachment/list', {
			object_type: props.objectType,
			object_id: props.objectId,
			company_id: props.companyId,
		})
		attachments.value = (Array.isArray(data) ? data : []).filter(a => a.isactive !== false)
	} catch (e) {
		attachments.value = []
	}
}

const firstPdf = computed(() => {
	return attachments.value.find(a => isPdf(a)) || null
})

function fileUrl(id) {
	return appUrl(`/attachment/${id}/file`)
}

function isPdf(att) {
	return String(att.fileName || '').split('.').pop().toLowerCase() === 'pdf'
}

function isImage(att) {
	const ext = String(att.fileName || '').split('.').pop().toLowerCase()
	return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].includes(ext)
}
</script>

<style scoped>
.hrm-att-preview {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.hrm-att-preview__items {
	display: flex;
	align-items: center;
	gap: 4px;
	flex-wrap: wrap;
}

.hrm-att-preview__pdf {
	width: 100%;
}

.hrm-att-preview__pdf-frame {
	width: 100%;
	height: 220px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	background: var(--color-main-background);
}

.hrm-att-preview__item {
	display: flex;
	align-items: center;
}

.hrm-att-preview__thumb {
	width: 32px;
	height: 32px;
	object-fit: cover;
	border-radius: 4px;
	border: 1px solid var(--color-border);
}

.hrm-att-preview__file {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	max-width: 140px;
	color: var(--color-primary-element);
	font-size: 12px;
}

.hrm-att-preview__name {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.hrm-att-preview__more {
	color: var(--color-text-maxcontrast);
	font-size: 11px;
}

.hrm-att-preview__none {
	color: var(--color-text-maxcontrast);
}
</style>
