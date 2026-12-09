<template>
  <MemberLayout>
    <!-- Natural page scroll on all screen sizes -->
    <div class="w-full max-w-full">
      <div class="space-y-2 sm:space-y-3 md:space-y-4 p-2 sm:p-3 md:p-4 lg:p-6 pb-2 sm:pb-3 md:pb-4 lg:pb-4 w-full max-w-full">
        <!-- Header Card with Actions and Filters -->
        <div data-slot="card" class="bg-card text-card-foreground flex flex-col gap-2 sm:gap-3 md:gap-4 rounded-xl border border-border py-2 sm:py-3 md:py-4 shadow-sm overflow-visible w-full max-w-full">
          <div data-slot="card-header" class="flex flex-row flex-wrap items-center justify-between py-2 px-3 sm:px-4 md:px-6 w-full gap-2 sm:gap-4">
            <div data-slot="card-title" class="leading-none font-semibold min-w-[10rem] flex-1">
              <div class="title-golden min-w-0 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users title-icon sm:w-6 sm:h-6 flex-shrink-0">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span class="text-sm sm:text-base truncate block min-w-0">{{ t.header?.title || 'User Management' }}</span>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto sm:max-w-full sm:min-w-0 sm:justify-end">
              <!-- Shown for as long as ANY member signs in without the real SMS code. -->
              <span
                v-if="fixedCodeMembers > 0"
                class="rounded-md border border-amber-500/60 bg-amber-500/10 px-2 py-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400"
                title="Members who sign in with a fixed code instead of an SMS code. Filter by “static OTP” to see them."
              >⚠ {{ fixedCodeMembers }} member(s) bypass the SMS code</span>
              <!-- Turning SMS off weakens the login for every member at once,
                   so this is shown only to accounts that may change settings —
                   the same permission the route enforces. -->
              <button
                v-if="canManageOtp"
                type="button"
                @click="otpDialogOpen = true"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2"
                :title="otpButtonTitle"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 sm:h-4 sm:w-4">
                  <path d="M2 18v3c0 .6.4 1 1 1h4v-3h3v-3h2l1.4-1.4a6.5 6.5 0 1 0-4-4Z"/>
                  <circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/>
                </svg>
                <span class="hidden sm:inline">Login codes</span>
                <span
                  v-if="otpPolicy && !otpPolicy.sms_active"
                  class="rounded bg-amber-500 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                >fixed</span>
                <span
                  v-if="otpPolicy?.master?.active"
                  class="rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                  title="A master login code is active"
                >master</span>
              </button>
              <div class="flex-shrink-0">
                <button
                  v-if="canWrite"
                  ref="exportTriggerRef"
                  type="button"
                  @click="toggleExportMenu"
                  class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2"
                  :title="exportButtonTitle"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 sm:h-4 sm:w-4">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" x2="12" y1="15" y2="3"></line>
                  </svg>
                  <span class="hidden sm:inline">{{ t.actions?.export_long || 'Export' }}</span>
                  <span class="sm:hidden">{{ t.actions?.export_short || 'Exp' }}</span>
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 opacity-70">
                    <polyline points="6 9 12 15 18 9"></polyline>
                  </svg>
                </button>
              </div>
              <Teleport to="body">
                <div
                  v-if="exportMenuOpen"
                  ref="exportMenuRef"
                  :style="exportMenuStyle"
                  class="fixed z-[1000] w-96 rounded-md border border-border bg-popover text-popover-foreground shadow-2xl p-3 space-y-3"
                >
                  <div>
                    <div class="text-[11px] font-semibold uppercase text-muted-foreground mb-1.5">{{ t.export_menu?.include_label || 'Include' }}</div>
                    <div class="grid grid-cols-2 gap-1">
                      <button
                        type="button"
                        @click="includeFamily = false"
                        :class="includeFamily ? 'border-border bg-background text-foreground' : 'border-primary bg-primary text-primary-foreground'"
                        class="text-xs px-2 py-1.5 rounded border font-medium transition-colors"
                      >
                        {{ t.export_menu?.members_only || 'Members' }}
                      </button>
                      <button
                        type="button"
                        @click="includeFamily = true"
                        :class="includeFamily ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground'"
                        class="text-xs px-2 py-1.5 rounded border font-medium transition-colors"
                      >
                        {{ t.export_menu?.with_family || '+ Family' }}
                      </button>
                    </div>
                  </div>
                  <div>
                    <div class="text-[11px] font-semibold uppercase text-muted-foreground mb-1.5">{{ t.export_menu?.split_label || 'Split into files of' }}</div>
                    <div class="grid grid-cols-5 gap-1 mb-1.5">
                      <button
                        v-for="opt in [0, 100, 200, 300, 500]"
                        :key="opt"
                        type="button"
                        @click="chunkSize = opt"
                        :class="chunkSize === opt ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground'"
                        class="text-[11px] px-1 py-1.5 rounded border font-medium transition-colors"
                      >
                        {{ opt === 0 ? (t.export_menu?.no_split || 'None') : opt }}
                      </button>
                    </div>
                    <div class="flex items-center gap-2">
                      <span class="text-[11px] text-muted-foreground whitespace-nowrap">{{ t.export_menu?.custom_label || 'Custom:' }}</span>
                      <input
                        type="number"
                        min="1"
                        step="1"
                        v-model.number="chunkSize"
                        :placeholder="t.export_menu?.custom_placeholder || 'rows / file'"
                        class="flex-1 h-7 px-2 text-xs rounded border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-primary"
                      />
                    </div>
                  </div>
                  <div>
                    <div class="flex items-center justify-between mb-1.5">
                      <span class="text-[11px] font-semibold uppercase text-muted-foreground">{{ t.export_menu?.columns_label || 'Columns' }}</span>
                      <button
                        type="button"
                        @click="toggleAllColumns"
                        class="text-[10px] text-muted-foreground hover:text-foreground underline"
                      >
                        {{ allColumnsSelected ? (t.export_menu?.deselect_all || 'Deselect all') : (t.export_menu?.select_all || 'Select all') }}
                      </button>
                    </div>
                    <div class="max-h-56 overflow-y-auto grid grid-cols-2 gap-x-2 gap-y-0.5">
                      <label
                        v-for="col in exportColumnOptions"
                        :key="col.key"
                        class="flex items-center gap-1.5 py-0.5 cursor-pointer"
                      >
                        <input
                          type="checkbox"
                          :value="col.key"
                          v-model="selectedColumns"
                          class="h-3 w-3 rounded border-border accent-primary"
                        />
                        <span class="text-[11px] text-foreground truncate">{{ col.label }}</span>
                      </label>
                    </div>
                  </div>
                  <div class="pt-2 border-t border-border space-y-1.5">
                    <a
                      :href="exportComputedUrl"
                      @click="exportMenuOpen = false"
                      class="block w-full text-center bg-primary text-primary-foreground rounded-md px-3 py-2 text-xs font-semibold hover:bg-primary/90 btn-golden"
                    >
                      {{ chunkSize ? (t.export_menu?.download_zip || 'Download ZIP') : (t.export_menu?.download_excel || 'Download Excel') }}
                    </a>
                    <a
                      v-if="false && canManagePayments"
                      :href="exportToPayUrl"
                      @click="exportMenuOpen = false"
                      class="block w-full text-center border border-input bg-background text-foreground rounded-md px-3 py-2 text-xs font-semibold hover:bg-muted"
                    >
                      {{ t.export_menu?.export_to_pay || 'Export to Pay' }}
                    </a>
                  </div>
                </div>
              </Teleport>
              <Link
                v-if="canWrite"
                :href="route('admin.user.membership.import.page')"
                data-slot="button"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2 flex-shrink-0"
                :title="t.actions?.import_tooltip || 'Import members from CSV/XLSX'"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 sm:h-4 sm:w-4">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" x2="12" y1="3" y2="15"></line>
                </svg>
                <span class="hidden sm:inline">{{ t.actions?.import_long || 'Import' }}</span>
                <span class="sm:hidden">{{ t.actions?.import_short || 'Imp' }}</span>
              </Link>
              <Link
                :href="route('admin.user.membership.trash')"
                data-slot="button"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2 flex-shrink-0 btn-view-trash"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash2 h-3.5 w-3.5 sm:h-4 sm:w-4">
                  <path d="M3 6h18"></path>
                  <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                  <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                  <line x1="10" x2="10" y1="11" y2="17"></line>
                  <line x1="14" x2="14" y1="11" y2="17"></line>
                </svg>
                <span class="hidden sm:inline">{{ t.actions?.view_trash_long || 'View Trash' }}</span>
                <span class="sm:hidden">{{ t.actions?.view_trash_short || 'Trash' }}</span>
              </Link>
              <Link
                v-if="canWrite"
                :href="route('admin.user.membership.quick-add.page')"
                data-testid="quick-add-open"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2 flex-shrink-0"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                <span>{{ t.actions?.quick_add || 'Quick add' }}</span>
              </Link>
              <Link
                :href="printCardsHref"
                data-testid="print-cards-open"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2 flex-shrink-0"
                title="Choose members and print their cards on sheets"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>Print cards</span>
              </Link>
              <Link
                v-if="canWrite"
                :href="route('admin.user.membership.create')"
                data-slot="button"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2 flex-shrink-0 btn-golden"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus h-3.5 w-3.5 sm:h-4 sm:w-4">
                  <path d="M5 12h14"></path>
                  <path d="M12 5v14"></path>
                </svg>
                <span class="hidden sm:inline">{{ t.actions?.add_new_long || 'Add New User' }}</span>
                <span class="sm:hidden">{{ t.actions?.add_short || 'Add' }}</span>
              </Link>
            </div>
          </div>
          
          <!-- Filter Content -->
          <div data-slot="card-content" class="px-2 sm:px-4 md:px-6 space-y-2 sm:space-y-3 md:space-y-4 w-full max-w-full overflow-visible min-w-0">
            <FilterAccordion>
<UserMembershipListFilterContent :initial-filters="filters" @filter-change="handleFilterChange" />
</FilterAccordion>
          </div>
        </div>

      </div>

      <!-- Members Chart Toggle -->
      <div class="w-full max-w-full px-2 sm:px-3 md:px-4 lg:px-6">
        <button
          type="button"
          @click="chartExpanded = !chartExpanded"
          class="w-full flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl border border-border bg-card text-card-foreground shadow-sm hover:bg-muted/50 transition-colors cursor-pointer"
        >
          <span class="text-sm font-semibold flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" x2="18" y1="20" y2="10"/><line x1="12" x2="12" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="14"/>
            </svg>
            {{ t.member_list?.chart_title || 'Members over time' }}
          </span>
          <svg
            xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
            :class="chartExpanded ? 'rotate-180' : ''"
            class="transition-transform duration-200 text-muted-foreground"
          >
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
      </div>

      <!-- Members Chart (collapsible) -->
      <Transition
        enter-active-class="transition-all duration-300 ease-out"
        enter-from-class="opacity-0 -translate-y-2 max-h-0"
        enter-to-class="opacity-100 translate-y-0 max-h-[400px]"
        leave-active-class="transition-all duration-200 ease-in"
        leave-from-class="opacity-100 translate-y-0 max-h-[400px]"
        leave-to-class="opacity-0 -translate-y-2 max-h-0"
      >
        <div v-if="chartExpanded" class="w-full max-w-full px-2 sm:px-3 md:px-4 lg:px-6 pt-2">
          <MembersChart :chart-data="chartData" :chart-days="chartDays" />
        </div>
      </Transition>

      <!-- spacing -->
      <div class="w-full max-w-full px-2 sm:px-3 md:px-4 lg:px-6">
        <div class="h-3 sm:h-4"></div>
      </div>

      <!-- Table Card -->
      <div class="w-full max-w-full px-2 sm:px-3 md:px-4 lg:px-6 pb-2 sm:pb-3 md:pb-4 lg:pb-6">
        <MemberListTable :members="members" @delete="handleDelete" />
      </div>
    </div>

    <!-- Teleports to <body>; parked here so it is not nested in a card. -->
    <MemberOtpDialog
      :open="otpDialogOpen"
      :policy="otpPolicy"
      @close="otpDialogOpen = false"
    />
  </MemberLayout>
</template>

<script setup>
import FilterAccordion from "@/Components/ui/FilterAccordion.vue";
import MemberLayout from "../MemberLayout.vue";
import UserMembershipListFilterContent from "./UserMembershipListFilterContent.vue";
import MemberListTable from "./MemberListTable.vue";
import MemberOtpDialog from "./MemberOtpDialog.vue";
import MembersChart from "./MembersChart.vue";
import { useMemberStore } from "../Stores/MemberStore";
import { Link, usePage } from "@inertiajs/vue3";
import { storeToRefs } from "pinia";
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import { usePermissions } from '@/composables/usePermissions';

const { canManage, can } = usePermissions();
// Export, import and create are writes; a read-only account keeps the
// list, the trash view and the detail pages.
const canWrite = computed(() => canManage('manage memberships', 'manage own memberships', 'manage partner memberships'));

/* The site-wide login policy is a settings change on top of membership
   administration: the route sits in the write group AND adds
   `manage settings`, so both are required and this asks for both. A viewer
   with `manage settings` but read-only membership access would otherwise be
   shown a button that only ever 403s. */
const canManageOtp = computed(() => canWrite.value && can('manage settings'));
const otpDialogOpen = ref(false);

/* The dialog is mirrored in the URL (#login-codes) so it can be linked, reloaded and closed with Back. */
const OTP_HASH = '#login-codes';
const syncOtpFromHash = () => { otpDialogOpen.value = canManageOtp.value && window.location.hash === OTP_HASH; };
watch(otpDialogOpen, (open) => {
  if (open && window.location.hash !== OTP_HASH) {
    history.pushState(history.state, '', window.location.pathname + window.location.search + OTP_HASH);
  } else if (!open && window.location.hash === OTP_HASH) {
    history.replaceState(history.state, '', window.location.pathname + window.location.search);
  }
});
onMounted(() => { syncOtpFromHash(); window.addEventListener('hashchange', syncOtpFromHash); window.addEventListener('popstate', syncOtpFromHash); });
onUnmounted(() => { window.removeEventListener('hashchange', syncOtpFromHash); window.removeEventListener('popstate', syncOtpFromHash); });


// `page.props.translations.admin.member_list.*` — shared via HandleInertiaRequests
// every label below uses an English fallback so the page still renders if a
// key is missing or the locale fails to load.
const page = usePage();
const t = computed(() => page.props.translations?.admin?.member_list || {});
const canManagePayments = computed(() => {
  const perms = page.props.auth?.user?.permissions || [];
  return perms.some(p => ['manage member payments', 'manage own member payments', 'manage partner member payments'].includes(p));
});

const props = defineProps({
  members: {
    type: Object,
    required: true
  },
  filters: {
    type: Object,
    default: () => ({
      search: '',
      role: '',
      status: ''
    })
  },
  chartData: {
    type: Object,
    default: () => ({ daily: {}, monthly: {} })
  },
  chartDays: {
    type: [String, Number],
    default: null
  },
  /* The storefront login policy as the server has it — what is actually in
     force, not merely what the settings rows say. */
  otpPolicy: {
    type: Object,
    default: null
  }
});

const otpPolicy = computed(() => props.otpPolicy);
const fixedCodeMembers = computed(() => Number(page.props.fixedCodeMembers || 0));
const otpButtonTitle = computed(() => (
  otpPolicy.value?.sms_active
    ? 'Members receive a real code by SMS'
    : `SMS is off — everyone signs in with ${otpPolicy.value?.fixed_code || 'no code set'}`
));

const memberStore = useMemberStore();
const { members: storeMembers } = storeToRefs(memberStore);

// Initialize store with props data immediately
memberStore.setMembers(props.members);

// Use props.members directly instead of store members to ensure we have the latest data
const members = computed(() => props.members);

const chartExpanded = ref(false);

const filters = ref(props.filters || {
  search: '',
  is_active: null
});

const chunkSize = ref(0);
const includeFamily = ref(false);
const exportMenuOpen = ref(false);
const exportTriggerRef = ref(null);
const exportMenuRef = ref(null);
const exportMenuStyle = ref({});

const exportColumnOptions = [
  { key: 'index', label: '#' },
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'phone', label: 'Phone' },
  { key: 'membership_number', label: 'Membership No.' },
  { key: 'national_id', label: 'National ID' },
  { key: 'status', label: 'Status' },
  { key: 'visibility', label: 'Visibility' },
  { key: 'job_title', label: 'Job Title' },
  { key: 'company', label: 'Company' },
  { key: 'partner', label: 'Partner' },
  { key: 'sales', label: 'Sales' },
  { key: 'governorate', label: 'Governorate' },
  { key: 'city', label: 'City' },
  { key: 'registration_date', label: 'Reg. Date' },
  { key: 'created_at', label: 'Created At' },
  { key: 'updated_at', label: 'Updated At' },
  { key: 'family_members', label: 'Family Members' },
  { key: 'last_active_history', label: 'Last Activation' },
  { key: 'creator', label: 'Created By' },
];
const allColumnKeys = exportColumnOptions.map(c => c.key);
const selectedColumns = ref([...allColumnKeys]);
const allColumnsSelected = computed(() => selectedColumns.value.length === allColumnKeys.length);
const toggleAllColumns = () => {
  selectedColumns.value = allColumnsSelected.value ? [] : [...allColumnKeys];
};

const MARGIN = 8;
const POPOVER_W = 384; // w-96

const positionExportMenu = () => {
  const r = exportTriggerRef.value?.getBoundingClientRect();
  if (!r) return;
  const right = Math.max(
    MARGIN,
    Math.min(window.innerWidth - r.right, window.innerWidth - POPOVER_W - MARGIN)
  );
  exportMenuStyle.value = {
    top: `${r.bottom + 6}px`,
    right: `${right}px`,
  };
};

const toggleExportMenu = () => {
  exportMenuOpen.value = !exportMenuOpen.value;
  if (exportMenuOpen.value) {
    // Position after the menu is in the DOM.
    requestAnimationFrame(positionExportMenu);
  }
};

const handleClickOutside = (e) => {
  if (!exportMenuOpen.value) return;
  if (exportTriggerRef.value?.contains(e.target)) return;
  if (exportMenuRef.value?.contains(e.target)) return;
  exportMenuOpen.value = false;
};
const closeOnScrollOrResize = () => {
  if (exportMenuOpen.value) positionExportMenu();
};
onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  window.addEventListener('resize', closeOnScrollOrResize);
  window.addEventListener('scroll', closeOnScrollOrResize, true);
});
onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
  window.removeEventListener('resize', closeOnScrollOrResize);
  window.removeEventListener('scroll', closeOnScrollOrResize, true);
});

const handleDelete = (memberSlug) => {
  memberStore.confirmDelete(memberSlug);
};

// The picker opens with the filters the list is showing now.
const printCardsHref = computed(() => route('admin.user.membership.print-cards') + (typeof window !== 'undefined' ? window.location.search.replace(/([?&])page=\d+&?/, '$1').replace(/[?&]$/, '') : ''));

const handleFilterChange = (newFilters) => {
  filters.value = newFilters;
};

const buildExportUrl = (extraParams = {}) => {
  const params = new URLSearchParams();
  const f = filters.value || {};
  if (f.search && String(f.search).trim()) params.set('search', f.search);
  if (f.email && String(f.email).trim()) params.set('email', String(f.email).trim());
  if (f.phone && String(f.phone).trim()) params.set('phone', String(f.phone).trim());
  if (f.membership_number && String(f.membership_number).trim()) params.set('membership_number', String(f.membership_number).trim());
  if (f.is_active !== null && f.is_active !== undefined && f.is_active !== '') {
    params.set('is_active', f.is_active ? 1 : 0);
  }
  if (f.is_paid !== null && f.is_paid !== undefined && f.is_paid !== '') {
    params.set('is_paid', f.is_paid ? 1 : 0);
  }
  if (f.is_from_card_patch !== null && f.is_from_card_patch !== undefined && f.is_from_card_patch !== '') {
    params.set('is_from_card_patch', f.is_from_card_patch ? 1 : 0);
  }
  if (f.has_custom_card !== null && f.has_custom_card !== undefined && f.has_custom_card !== '') {
    params.set('has_custom_card', f.has_custom_card ? 1 : 0);
  }
  if (f.partner_id !== null && f.partner_id !== undefined && f.partner_id !== '') {
    params.set('partner_id', f.partner_id);
  }
  if (f.creator_id !== null && f.creator_id !== undefined && f.creator_id !== '') {
    params.set('creator_id', f.creator_id);
  }
  if (f.sale_id !== null && f.sale_id !== undefined && f.sale_id !== '') {
    params.set('sale_id', f.sale_id);
  }
  if (f.company_id !== null && f.company_id !== undefined && f.company_id !== '') {
    params.set('company_id', f.company_id);
  }
  if (f.created_from) params.set('created_from', f.created_from);
  if (f.created_to) params.set('created_to', f.created_to);
  if (f.registration_date_from) params.set('registration_date_from', f.registration_date_from);
  if (f.registration_date_to) params.set('registration_date_to', f.registration_date_to);
  if (f.expiration_date_from) params.set('expiration_date_from', f.expiration_date_from);
  if (f.expiration_date_to) params.set('expiration_date_to', f.expiration_date_to);
  if (f.last_activation_changer && String(f.last_activation_changer).trim()) params.set('last_activation_changer', String(f.last_activation_changer).trim());
  if (f.last_activation_from) params.set('last_activation_from', f.last_activation_from);
  if (f.last_activation_to) params.set('last_activation_to', f.last_activation_to);
  if (f.outstanding_days_from !== null && f.outstanding_days_from !== undefined && f.outstanding_days_from !== '') params.set('outstanding_days_from', f.outstanding_days_from);
  if (f.outstanding_days_to !== null && f.outstanding_days_to !== undefined && f.outstanding_days_to !== '') params.set('outstanding_days_to', f.outstanding_days_to);
  if (selectedColumns.value.length < allColumnKeys.length) {
    params.set('columns', selectedColumns.value.join(','));
  }
  for (const [k, v] of Object.entries(extraParams)) params.set(k, v);
  if (chunkSize.value > 0) params.set('chunk_size', chunkSize.value);
  const qs = params.toString();
  const base = route('admin.user.membership.export');
  return qs ? `${base}?${qs}` : base;
};

const exportComputedUrl = computed(() => buildExportUrl(includeFamily.value ? { include_family: 1 } : {}));

const exportToPayUrl = computed(() => {
  const params = new URLSearchParams();
  const f = filters.value || {};
  if (f.search && String(f.search).trim()) params.set('search', f.search);
  if (f.email && String(f.email).trim()) params.set('email', String(f.email).trim());
  if (f.phone && String(f.phone).trim()) params.set('phone', String(f.phone).trim());
  if (f.membership_number && String(f.membership_number).trim()) params.set('membership_number', String(f.membership_number).trim());
  if (f.is_active !== null && f.is_active !== undefined && f.is_active !== '') {
    params.set('is_active', f.is_active ? 1 : 0);
  }
  if (f.is_paid !== null && f.is_paid !== undefined && f.is_paid !== '') {
    params.set('is_paid', f.is_paid ? 1 : 0);
  }
  if (f.partner_id !== null && f.partner_id !== undefined && f.partner_id !== '') {
    params.set('partner_id', f.partner_id);
  }
  if (f.creator_id !== null && f.creator_id !== undefined && f.creator_id !== '') {
    params.set('creator_id', f.creator_id);
  }
  if (f.sale_id !== null && f.sale_id !== undefined && f.sale_id !== '') {
    params.set('sale_id', f.sale_id);
  }
  if (f.created_from) params.set('created_from', f.created_from);
  if (f.created_to) params.set('created_to', f.created_to);
  if (f.registration_date_from) params.set('registration_date_from', f.registration_date_from);
  if (f.registration_date_to) params.set('registration_date_to', f.registration_date_to);
  if (f.expiration_date_from) params.set('expiration_date_from', f.expiration_date_from);
  if (f.expiration_date_to) params.set('expiration_date_to', f.expiration_date_to);
  if (f.is_from_card_patch !== null && f.is_from_card_patch !== undefined && f.is_from_card_patch !== '') {
    params.set('is_from_card_patch', f.is_from_card_patch ? 1 : 0);
  }
  if (f.has_custom_card !== null && f.has_custom_card !== undefined && f.has_custom_card !== '') {
    params.set('has_custom_card', f.has_custom_card ? 1 : 0);
  }
  const qs = params.toString();
  const base = route('admin.member-payment.export-to-pay');
  return qs ? `${base}?${qs}` : base;
});

const exportButtonTitle = computed(() => {
  const m = t.value.export_menu || {};
  const parts = [includeFamily.value
    ? (m.tooltip_with_family || 'with family')
    : (m.tooltip_members_only || 'members only')];
  if (chunkSize.value) {
    const split = m.tooltip_split || 'split / :size';
    parts.push(split.replace(':size', chunkSize.value));
  }
  return `${m.tooltip_prefix || 'Export'} — ${parts.join(', ')}`;
});
</script>
