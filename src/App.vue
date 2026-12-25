<template>
	<NcContent app-name="hrm" class="hrm-app" :class="{ 'hrm-app--compact': navCollapsed }">
		<NcAppNavigation @mouseenter.native="onNavEnter" @mouseleave.native="onNavLeave">
			<template #list>
				<NcAppNavigationItem
					v-for="item in menuItems"
					:key="item.to"
					:name="item.label"
					:to="item.to"
					:exact="item.exact"
					@click="navigateTo(item.to)">
					<template #icon>
						<component :is="item.icon" :size="20" />
					</template>
				</NcAppNavigationItem>
			</template>

			<template #footer>
				<div class="hrm-nav__edge">
					<button
						class="hrm-nav__pin"
						:class="{ 'hrm-nav__pin--on': navAuto }"
						:title="t('Auto-collapse')"
						:aria-label="t('Auto-collapse')"
						:aria-pressed="navAuto ? 'true' : 'false'"
						@click="toggleAuto">
						<component :is="navAuto ? PinOffOutlineIcon : PinOutlineIcon" :size="18" />
					</button>
					<button
						class="hrm-nav__handle"
						:aria-label="navCollapsed ? t('Expand menu') : t('Collapse menu')"
						@click="toggleCompact">
						<component :is="navCollapsed ? ChevronDoubleRightIcon : ChevronDoubleLeftIcon" :size="18" />
					</button>
				</div>
			</template>
		</NcAppNavigation>

		<NcAppContent class="hrm-app-content">
			<div v-if="companyStore.companies.length > 1" class="hrm-app__company-switcher">
				<label>{{ t('Company') }}</label>
				<NcSelect
					:options="companyOptions"
					:model-value="selectedCompany"
					@update:model-value="onCompanyChange" />
			</div>
			<router-view />
			<div id="hrm-slide-panel-target" class="hrm-slide-panel-target" />
		</NcAppContent>
	</NcContent>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import { emit, subscribe, unsubscribe } from '@nextcloud/event-bus'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import ViewDashboardIcon from 'vue-material-design-icons/ViewDashboard.vue'
import OfficeBuildingIcon from 'vue-material-design-icons/OfficeBuilding.vue'
import LayersIcon from 'vue-material-design-icons/Layers.vue'
import AccountIcon from 'vue-material-design-icons/Account.vue'
import CalendarIcon from 'vue-material-design-icons/Calendar.vue'
import SwapHorizontalIcon from 'vue-material-design-icons/SwapHorizontal.vue'
import CashIcon from 'vue-material-design-icons/Cash.vue'
import FileDocumentIcon from 'vue-material-design-icons/FileDocument.vue'
import MapMarkerIcon from 'vue-material-design-icons/MapMarker.vue'
import EarthIcon from 'vue-material-design-icons/Earth.vue'
import BankIcon from 'vue-material-design-icons/Bank.vue'
import PinOutlineIcon from 'vue-material-design-icons/PinOutline.vue'
import PinOffOutlineIcon from 'vue-material-design-icons/PinOffOutline.vue'
import ChevronDoubleLeftIcon from 'vue-material-design-icons/ChevronDoubleLeft.vue'
import ChevronDoubleRightIcon from 'vue-material-design-icons/ChevronDoubleRight.vue'
import { useCompanyStore } from './stores/company.js'
import { useUserStore } from './stores/user.js'
import { t } from './utils/l10n.js'

const router = useRouter()
const companyStore = useCompanyStore()
const userStore = useUserStore()

const navCollapsed = ref(false)
const navAuto = ref(false)

const menuItems = computed(() => [
	{ to: '/', label: t('Dashboard'), exact: true, icon: ViewDashboardIcon },
	...(userStore.canEdit ? [{ to: '/companies', label: t('Companies'), icon: OfficeBuildingIcon }] : []),
	{ to: '/departments', label: t('Departments'), icon: LayersIcon },
	{ to: '/employees', label: t('Employees'), icon: AccountIcon },
	{ to: '/leave', label: t('Leave'), icon: CalendarIcon },
	{ to: '/transfers', label: t('Transfers'), icon: SwapHorizontalIcon },
	{ to: '/salary', label: t('Salary'), icon: CashIcon },
	{ to: '/documents', label: t('Documents'), icon: FileDocumentIcon },
	...(userStore.isAdmin ? [
		{ to: '/cities', label: t('Cities'), icon: MapMarkerIcon },
		{ to: '/countries', label: t('Countries'), icon: EarthIcon },
		{ to: '/authorities', label: t('Authorities'), icon: BankIcon },
	] : []),
])

const companyOptions = computed(() =>
	companyStore.companies.map(company => ({
		label: company.title || company.gid,
		value: company.id,
	}))
)

const selectedCompany = computed(() =>
	companyOptions.value.find(option => option.value === companyStore.activeCompanyId) || null
)

function onCompanyChange(option) {
	if (option) {
		companyStore.setActiveCompany(option.value)
	}
}

function navigateTo(path) {
	router.push(path)
}

function toggleCompact() {
	navCollapsed.value = !navCollapsed.value
}

function toggleAuto() {
	navAuto.value = !navAuto.value
}

function onNavEnter() {
	if (navAuto.value) {
		navCollapsed.value = false
	}
}

function onNavLeave() {
	if (navAuto.value) {
		navCollapsed.value = true
	}
}

function onNavigationToggled({ open }) {
	if (!open) {
		// Prevent NcAppNavigation from internally closing (which sets
		// aria-hidden/inert and breaks interaction). We manage visual
		// compactness via CSS class on .hrm-app instead.
		emit('toggle-navigation', { open: true })
	}
}

onMounted(() => {
	subscribe('navigation-toggled', onNavigationToggled)
})

onBeforeUnmount(() => {
	unsubscribe('navigation-toggled', onNavigationToggled)
})
</script>

<style scoped>
.hrm-app__company-switcher {
	max-width: 260px;
	margin: 8px 0;
	padding: 4px 12px 8px;
	border-bottom: 1px solid var(--color-border, #ededed);
}

.hrm-app__company-switcher label {
	display: block;
	margin-bottom: 4px;
	font-weight: 600;
}

/* Collapse handle + pin container */
.hrm-nav__edge {
	position: absolute;
	top: 50%;
	inset-inline-end: 4px;
	transform: translateY(-50%);
	z-index: 200;
	display: flex;
	align-items: center;
	gap: 4px;
}

.hrm-nav__pin {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 22px;
	height: 36px;
	padding: 0;
	border: none;
	border-radius: 6px;
	background: transparent;
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	opacity: 0.55;
	transition: opacity 160ms ease, background-color 160ms ease, color 160ms ease;
}

.hrm-nav__pin:hover {
	opacity: 1;
	background: var(--color-background-darker, #CBD5E1);
	color: var(--color-main-text);
}

/* Highlight the pin when auto-collapse is armed */
.hrm-nav__pin--on {
	opacity: 1;
	color: var(--color-primary-element, #006aa3);
}

/* Collapse handle: sits next to the pin at the menu's inline-end edge */
.hrm-nav__handle {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 22px;
	height: 36px;
	padding: 0;
	border: none;
	border-radius: 6px;
	background: var(--color-background-dark, #E2E8F0);
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	opacity: 0.55;
	transition: opacity 160ms ease, background-color 160ms ease, color 160ms ease;
}

.hrm-nav__handle:hover {
	opacity: 1;
	background: var(--color-background-darker, #CBD5E1);
	color: var(--color-main-text);
}

@media (max-width: 1024px) {
	.hrm-nav__handle {
		display: none;
	}
}
</style>

<style>
/* Sidebar: 40% narrower than the 300px default, with a smooth width animation */
.hrm-app .app-navigation {
	width: 180px !important;
	position: relative;
	background: #F1F5F9;
	transition: width 280ms cubic-bezier(0.22, 0.61, 0.36, 1) !important;
}

/* Clip entry labels while the width animates */
.hrm-app .app-navigation__content {
	overflow: hidden;
}

/* Compact sidebar mode: narrow icon strip */
.hrm-app--compact .app-navigation {
	width: 52px !important;
}

/* Prevent close class from sliding the nav off-screen */
.hrm-app--compact .app-navigation.app-navigation--close {
	margin-inline-start: 0 !important;
}

/* Fade labels out smoothly instead of snapping them away */
.hrm-app .app-navigation-entry__name {
	transition: opacity 200ms ease, visibility 200ms ease;
}

.hrm-app--compact .app-navigation-entry__name {
	opacity: 0;
	visibility: hidden;
}

/* Hide the built-in toggle button — we use our own */
.app-navigation-toggle-wrapper {
	display: none !important;
}

/* Positioning context for the globally-teleported slide panel */
.hrm-app-content {
	position: relative;
}

.hrm-slide-panel-target {
	position: absolute;
	top: 0;
	inset-inline-end: 0;
	bottom: 0;
	width: 0;
	z-index: 100;
}

/* Prevent horizontal scroll when the slide panel animates in */
.hrm-view {
	overflow: hidden;
}
</style>
