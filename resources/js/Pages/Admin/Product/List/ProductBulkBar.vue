<template>
  <div class="sticky top-0 z-20 space-y-2 rounded-t-xl border-b border-border bg-card px-3 py-2 sm:px-4 backdrop-blur">
    <div class="flex flex-wrap items-center gap-2">
      <span class="chip chip-info">المحدد: {{ selectedIds.length }}</span>
      <span v-if="offPage" class="chip chip-warning">منهم {{ offPage }} في صفحات تانية</span>
      <button type="button" class="min-w-24 rounded-md border border-border h-8 px-3 text-xs font-medium cursor-pointer hover:bg-muted" @click="setMany(pageIds, true)">تحديد كل الصفحة</button>
      <button type="button" class="min-w-24 rounded-md border border-border h-8 px-3 text-xs font-medium cursor-pointer hover:bg-muted disabled:opacity-50" :disabled="!selectedIds.length" @click="clear">إلغاء التحديد</button>
    </div>
    <div class="flex flex-wrap items-center gap-2" dir="rtl">
      <label class="text-xs font-medium" for="bulk-field">غيّر</label>
      <select id="bulk-field" v-model="field" class="h-8 min-w-48 rounded-md border border-border bg-card text-card-foreground px-2 text-xs" @change="value = ''">
        <option v-for="option in fields" :key="option.value" :value="option.value">{{ option.label }}</option>
      </select>
      <template v-if="field === 'product_type_id'">
        <select v-model="value" class="h-8 min-w-48 rounded-md border border-border bg-card text-card-foreground px-2 text-xs" aria-label="نوع المنتج">
          <option value="" disabled>اختار النوع</option>
          <option v-for="type in productTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
        </select>
        <button type="button" class="chip chip-info min-w-20 justify-center h-8 cursor-pointer disabled:opacity-50" :disabled="disabled || value === ''" @click="apply(value, 'تغيير النوع')">تطبيق</button>
      </template>
      <template v-else>
        <button type="button" class="chip chip-positive min-w-20 justify-center h-8 cursor-pointer disabled:opacity-50" :disabled="disabled" @click="apply(true, 'تشغيل')">✓ {{ current.on }}</button>
        <button type="button" class="chip chip-negative min-w-20 justify-center h-8 cursor-pointer disabled:opacity-50" :disabled="disabled" @click="apply(false, 'إيقاف')">✕ {{ current.off }}</button>
      </template>
    </div>
    <p class="text-[11px] text-muted-foreground" dir="rtl">دوس على أي سطر عشان تحدده، و Shift + ضغطة تحدد كل اللي بينهم.</p>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useNotification } from '@/composables/useNotification';
import { useProductSelection } from './useProductSelection';

const props = defineProps({
  pageIds: { type: Array, required: true },
  productTypes: { type: Array, default: () => [] },
});

const { selectedIds, setMany, clear } = useProductSelection();
const page = usePage();

const fields = [
  { value: 'show_on_icafe', label: 'الظهور على موقع iCafe', on: 'اظهر', off: 'اخفي' },
  { value: 'is_visible', label: 'الظهور في المتجر', on: 'اظهر', off: 'اخفي' },
  { value: 'is_accessible', label: 'فتح صفحة المنتج', on: 'تفتح', off: 'تتقفل' },
  { value: 'is_purchasable', label: 'الشراء', on: 'متاح', off: 'موقوف' },
  { value: 'points_payable', label: 'الدفع بنقاط الولاء', on: 'يقبل', off: 'لا يقبل' },
  { value: 'product_type_id', label: 'نوع المنتج' },
];

const field = ref('show_on_icafe');
const value = ref('');
const saving = ref(false);
const current = computed(() => fields.find((option) => option.value === field.value));
const disabled = computed(() => saving.value || !selectedIds.value.length);
const offPage = computed(() => selectedIds.value.filter((id) => !props.pageIds.includes(id)).length);

const apply = (newValue, verb) => {
  if (!confirm(`${verb} — ${current.value.label} لعدد ${selectedIds.value.length} منتج؟`)) return;

  saving.value = true;
  router.post(route('admin.product.bulk-update'), { ids: selectedIds.value, field: field.value, value: newValue }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      if (page.props.flash?.error) {
        useNotification().error(page.props.flash.error);
        return;
      }
      useNotification().success(page.props.flash?.success || 'Products updated');
    },
    onError: (errors) => useNotification().error(Object.values(errors)[0] || 'Failed to update the products'),
    onFinish: () => { saving.value = false; },
  });
};
</script>
