<template>
  <ProductLayout>
    <div class="flex flex-col h-full lg:h-auto w-full max-w-full overflow-x-hidden">
      <div class="flex-shrink-0 space-y-2 sm:space-y-3 md:space-y-4 p-2 sm:p-3 md:p-4 lg:p-6 pb-2 sm:pb-3 md:pb-4 lg:pb-4 w-full max-w-full overflow-hidden">
        <div class="bg-card text-card-foreground flex flex-col gap-2 sm:gap-3 md:gap-4 rounded-xl border border-border py-2 sm:py-3 md:py-4 shadow-sm overflow-hidden w-full max-w-full">
          <div class="flex flex-row flex-wrap items-center justify-between py-2 px-3 sm:px-4 md:px-6 w-full overflow-hidden gap-2 sm:gap-4">
            <div class="leading-none font-semibold min-w-[13rem] flex-1">
              <div class="title-golden min-w-0 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="title-icon sm:w-6 sm:h-6 flex-shrink-0">
                  <path d="m7.5 4.27 9 5.15"></path>
                  <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                  <path d="m3.3 7 8.7 5 8.7-5"></path>
                  <path d="M12 22V12"></path>
                </svg>
                <span class="text-sm sm:text-base truncate block min-w-0">Products Management</span>
              </div>
            </div>
            <div v-if="canWrite" class="flex flex-wrap items-center gap-2 min-w-0">
              <button
                type="button"
                class="inline-flex min-w-20 items-center cursor-pointer justify-center gap-1.5 rounded-md border border-border text-xs sm:text-sm font-semibold h-8 sm:h-9 px-3"
                :class="selecting ? 'chip-warning' : 'hover:bg-muted'"
                :aria-pressed="selecting"
                @click="toggleMode"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"></rect><path d="m9 12 2 2 4-4"></path></svg>
                {{ selecting ? 'إنهاء التحديد' : 'تحديد' }}
              </button>
              <ProductEnglishBulkDialog />
              <ProductBulkSeoDialog />
              <Link
                :href="route('admin.product.create')"
                class="inline-flex items-center cursor-pointer justify-center gap-1.5 sm:gap-2 whitespace-nowrap rounded-md text-xs sm:text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-8 sm:h-9 px-2 sm:px-3 md:px-4 py-2 flex-shrink-0 btn-golden"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 sm:h-4 sm:w-4">
                  <path d="M5 12h14"></path>
                  <path d="M12 5v14"></path>
                </svg>
                <span class="hidden sm:inline">Add New Product</span>
                <span class="sm:hidden">Add</span>
              </Link>
            </div>
          </div>

          <div class="px-2 sm:px-4 md:px-6 space-y-2 sm:space-y-3 md:space-y-4 w-full max-w-full overflow-hidden min-w-0">
            <FilterAccordion>
<ProductListFilterContent
              :initial-filters="filters"
              :creator-options="creatorOptions"
              :can-filter-by-creator="canFilterByCreator"
              :product-types="productTypes"
              :store-options="storeOptions"
              :store-category-options="storeCategoryOptions"
              :tag-options="tagOptions"
            />
</FilterAccordion>
          </div>
        </div>
      </div>

      <div class="flex-1 min-h-0 lg:flex-none w-full max-w-full px-2 sm:px-3 md:px-4 lg:px-6 pb-2 sm:pb-3 md:pb-4 lg:pb-6 overflow-hidden lg:overflow-visible">
        <ProductListTable :products="products" :product-types="productTypes" />
      </div>
    </div>
  </ProductLayout>
</template>

<script setup>
import FilterAccordion from "@/Components/ui/FilterAccordion.vue";
import ProductLayout from "../ProductLayout.vue";
import ProductListFilterContent from "./ProductListFilterContent.vue";
import ProductListTable from "./ProductListTable.vue";
import ProductBulkSeoDialog from "./ProductBulkSeoDialog.vue";
import ProductEnglishBulkDialog from "./ProductEnglishBulkDialog.vue";
import { useProductSelection } from "./useProductSelection";
import { Link } from "@inertiajs/vue3";
import { ref } from "vue";
import { usePermissions } from '@/composables/usePermissions';
import { computed } from "vue";

const { canManage } = usePermissions();
// Create/export/import are writes: hidden from read-only accounts,
// and refused by the routes behind them either way.
const canWrite = computed(() => canManage('manage own products', 'manage products'));


const props = defineProps({
  products: {
    type: Object,
    required: true
  },
  filters: {
    type: Object,
    default: () => ({
      search: '',
      creator_id: null
    })
  },
  creatorOptions: {
    type: Array,
    default: () => []
  },
  canFilterByCreator: {
    type: Boolean,
    default: true
  },
  productTypes: {
    type: Array,
    default: () => []
  },
  storeOptions: {
    type: Array,
    default: () => []
  },
  storeCategoryOptions: {
    type: Array,
    default: () => []
  },
  tagOptions: {
    type: Array,
    default: () => []
  }
});

const { selecting, toggleMode } = useProductSelection();

const filters = ref(props.filters || { search: '', creator_id: null });
</script>
