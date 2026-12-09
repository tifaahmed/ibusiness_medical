<template>
  <div class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 2xl:grid-cols-6 gap-4 items-end">
      <!-- Search: name (both languages), short subject, slug, admin note, id -->
      <div class="space-y-2 sm:col-span-2 xl:col-span-2 min-w-0">
        <label class="text-sm leading-none font-medium" for="product-search">Search</label>
        <div class="relative">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.3-4.3"></path>
          </svg>
          <input
            v-model="filters.search"
            @input="handleSearch"
            :class="inputClass + ' pl-9'"
            id="product-search"
            placeholder="Name, short subject, slug, admin note or id..."
          />
        </div>
      </div>

      <div v-if="canFilterByCreator" class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" for="product-creator">Creator</label>
        <Select v-model="filters.creator_id" :options="creatorSelectOptions" placeholder="All creators" id="product-creator" @change="applyFilters()" />
      </div>

      <div v-for="field in selectFields" :key="field.key" class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" :for="'product-' + field.key">{{ field.label }}</label>
        <Select v-model="filters[field.key]" :options="field.options" :placeholder="field.placeholder" :id="'product-' + field.key" @change="applyFilters()" />
      </div>

      <div class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" for="product-price-min">Price from (EGP)</label>
        <input v-model="filters.price_min" @change="applyFilters()" type="number" min="0" step="0.01" id="product-price-min" :class="inputClass" placeholder="Min" />
      </div>
      <div class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" for="product-price-max">Price to (EGP)</label>
        <input v-model="filters.price_max" @change="applyFilters()" type="number" min="0" step="0.01" id="product-price-max" :class="inputClass" placeholder="Max" />
      </div>

      <div class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" for="product-created-from">Created from</label>
        <input v-model="filters.created_from" @change="applyFilters()" type="date" id="product-created-from" :class="inputClass" />
      </div>
      <div class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" for="product-created-to">Created to</label>
        <input v-model="filters.created_to" @change="applyFilters()" type="date" id="product-created-to" :class="inputClass" />
      </div>

      <div v-for="field in switchFields" :key="field.key" class="space-y-2 min-w-0">
        <label class="text-sm leading-none font-medium" :for="'product-' + field.key">{{ field.label }}</label>
        <Select v-model="filters[field.key]" :options="yesNoOptions" :placeholder="field.placeholder" :id="'product-' + field.key" @change="applyFilters()" />
      </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-2">
      <button
        type="button"
        @click="handleReset"
        class="cursor-pointer justify-center whitespace-nowrap text-sm font-medium transition-all bg-destructive text-white shadow-xs hover:bg-destructive/90 h-8 rounded-md px-3 flex items-center gap-2 ml-auto"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
          <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
          <path d="M3 3v5h5"></path>
        </svg>
        Reset Filters
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Select from '@/Components/ui/Select.vue';

const props = defineProps({
  initialFilters: { type: Object, default: () => ({}) },
  creatorOptions: { type: Array, default: () => [] },
  canFilterByCreator: { type: Boolean, default: true },
  productTypes: { type: Array, default: () => [] },
  storeOptions: { type: Array, default: () => [] },
  storeCategoryOptions: { type: Array, default: () => [] },
  tagOptions: { type: Array, default: () => [] },
});

const inputClass = 'flex h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-all outline-none placeholder:text-white focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';

const yesNoOptions = [
  { value: 'yes', label: 'Yes' },
  { value: 'no', label: 'No' },
];

// Every filter the list accepts, with its empty value. Sent to the server as a query string; empty ones are left out.
const DEFAULTS = {
  search: '',
  creator_id: '',
  store_id: '',
  store_category_id: '',
  product_type_id: '',
  tag_id: '',
  price_min: '',
  price_max: '',
  created_from: '',
  created_to: '',
  banner: '',
  image: '',
  icafe: '',
  visible: '',
  accessible: '',
  purchasable: '',
  points: '',
  wallet: '',
};

const creatorSelectOptions = computed(() =>
  props.creatorOptions.map((opt) => ({ value: opt.value, label: opt.label, email: opt.email }))
);

// The dropdowns other than creator, in the order they read on the page.
const selectFields = computed(() => [
  { key: 'store_id', label: 'Store', placeholder: 'All stores', options: [{ value: 'none', label: 'No store' }, ...props.storeOptions] },
  { key: 'store_category_id', label: 'Store category', placeholder: 'All categories', options: props.storeCategoryOptions },
  { key: 'product_type_id', label: 'Product type', placeholder: 'All types', options: props.productTypes },
  { key: 'tag_id', label: 'Tag', placeholder: 'All tags', options: props.tagOptions },
]);

// Yes/no switches on the product itself.
const switchFields = [
  { key: 'banner', label: 'Has banner', placeholder: 'All' },
  { key: 'image', label: 'Has large image', placeholder: 'All' },
  { key: 'icafe', label: 'On iCafe', placeholder: 'All' },
  { key: 'visible', label: 'Visible in shop', placeholder: 'All' },
  { key: 'accessible', label: 'Accessible', placeholder: 'All' },
  { key: 'purchasable', label: 'Purchasable', placeholder: 'All' },
  { key: 'points', label: 'Pays with points', placeholder: 'All' },
  { key: 'wallet', label: 'Pays with wallet', placeholder: 'All' },
];

const readFilters = () => {
  const base = { ...DEFAULTS };
  for (const key of Object.keys(DEFAULTS)) {
    if (props.initialFilters && props.initialFilters[key] !== undefined && props.initialFilters[key] !== null) {
      base[key] = String(props.initialFilters[key]);
    }
  }
  if (typeof window !== 'undefined') {
    const urlParams = new URLSearchParams(window.location.search);
    for (const key of Object.keys(DEFAULTS)) {
      if (urlParams.get(key)) base[key] = urlParams.get(key);
    }
  }
  return base;
};

const filters = ref(readFilters());

let searchTimeout = null;
const debouncedSearch = (value) => {
  if (searchTimeout) clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    applyFilters({ ...filters.value, search: value });
  }, 300);
};

const handleSearch = (event) => {
  filters.value.search = event.target.value;
  debouncedSearch(event.target.value);
};

const handleReset = () => {
  filters.value = { ...DEFAULTS };
  applyFilters();
};

const applyFilters = (filterValues = null) => {
  const current = filterValues || filters.value;
  const params = {};
  for (const key of Object.keys(DEFAULTS)) {
    const value = current[key];
    if (value !== '' && value !== null && value !== undefined) params[key] = value;
  }

  router.get(route('admin.product.list'), params, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

watch(() => props.initialFilters, () => {
  filters.value = { ...filters.value, ...readFilters() };
}, { deep: true });
</script>
