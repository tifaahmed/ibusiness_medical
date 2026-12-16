<template>
  <AppLayout title="إضافة مخزن ABS">
    <form class="mx-auto w-full max-w-3xl space-y-3 p-3 sm:p-4 lg:p-6" dir="rtl" data-testid="abs-warehouse-form" @submit.prevent="submit">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold">إضافة مخزن جديد في ABS — {{ store.name }}</h2>
        <Link :href="back" class="h-8 px-3 inline-flex items-center rounded-md border border-border text-sm hover:bg-muted">رجوع</Link>
      </div>

      <p v-if="loadError" class="panel-danger rounded-md p-3 text-sm">{{ loadError }}</p>
      <p v-if="form.errors.abs" role="alert" class="panel-danger rounded-md p-3 text-sm" data-testid="abs-warehouse-error">{{ form.errors.abs }}</p>
      <div v-if="store.abs_location_id" class="panel-note rounded-md border border-border p-3 text-sm space-y-2">
        <p>المتجر مربوط دلوقتي بمخزن <span dir="ltr">{{ store.abs_location_id }}</span>: {{ store.abs_location_label }}</p>
        <label class="flex items-center gap-2"><input v-model="form.replace" type="checkbox" /> اربط المتجر بالمخزن الجديد بدل ده</label>
        <p v-if="form.errors.replace" class="text-xs text-destructive">لازم توافق على تغيير المخزن.</p>
      </div>

      <div class="bg-card rounded-xl border border-border p-4 shadow-sm grid grid-cols-[repeat(auto-fit,minmax(min(100%,220px),1fr))] gap-3">
        <div v-for="list in lists" :key="list.key" class="min-w-0 space-y-1">
          <label class="text-sm font-medium" :for="list.key">{{ list.label }} <span class="text-destructive">*</span></label>
          <SearchableSelect
            :id="list.key"
            v-model="place[list.key]"
            :options="list.options.map(o => ({ value: o.id, label: o.label }))"
            :disabled="!list.options.length"
            placeholder="اختار…"
            @update:modelValue="list.changed"
          />
          <p v-if="list.key === 'district' && form.errors.district_id" class="text-xs text-destructive">{{ form.errors.district_id }}</p>
        </div>
        <p v-if="placeError" class="col-span-full text-xs text-destructive">{{ placeError }}</p>
        <div v-for="f in fields" :key="f.key" class="min-w-0 space-y-1">
          <label class="text-sm font-medium" :for="f.key">{{ f.label }} <span v-if="f.required" class="text-destructive">*</span></label>
          <input :id="f.key" v-model="form[f.key]" :dir="f.dir" :required="f.required" class="flex h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-sm" />
          <p v-if="form.errors[f.key]" class="text-xs text-destructive">{{ form.errors[f.key] }}</p>
        </div>
      </div>

      <p class="text-xs text-muted-foreground">بيتسجل في حساب ABS الحقيقي. راجع البيانات قبل ما تضغط.</p>
      <button type="submit" :disabled="form.processing || !place.district" class="btn-golden inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground disabled:opacity-50" data-testid="abs-warehouse-save">
        {{ form.processing ? 'بيتضاف…' : 'أضف المخزن واربطه بالمتجر' }}
      </button>
    </form>
  </AppLayout>
</template>

<script setup>
import axios from 'axios';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { useNotification } from '@/composables/useNotification';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchableSelect from '@/Components/ui/SearchableSelect.vue';

const props = defineProps({
  store: { type: Object, required: true },
  governorates: { type: Array, default: () => [] },
  loadError: { type: String, default: null },
  contact: { type: Object, default: () => ({}) },
});

const back = route('admin.store.edit', props.store.id) + '?tab=abs';
const fields = [
  { key: 'location_name', label: 'اسم المخزن', required: true, dir: 'auto' },
  { key: 'street_name', label: 'الشارع', required: true, dir: 'auto' },
  { key: 'building_number', label: 'رقم المبنى', required: true, dir: 'auto' },
  { key: 'floor', label: 'الدور', required: false, dir: 'auto' },
  { key: 'apartment', label: 'الشقة', required: false, dir: 'auto' },
  { key: 'landmark', label: 'علامة مميزة', required: false, dir: 'auto' },
  { key: 'zip_code', label: 'الرمز البريدي', required: false, dir: 'ltr' },
  { key: 'latitude', label: 'خط العرض', required: false, dir: 'ltr' },
  { key: 'longitude', label: 'خط الطول', required: false, dir: 'ltr' },
  { key: 'first_name', label: 'الاسم الأول للمسؤول', required: true, dir: 'auto' },
  { key: 'last_name', label: 'اسم العائلة', required: true, dir: 'auto' },
  { key: 'phone', label: 'موبايل المسؤول (11 رقم)', required: true, dir: 'ltr' },
];
const [first, ...rest] = (props.contact.name || '').trim().split(/\s+/);
const form = useForm({
  ...Object.fromEntries(fields.map(f => [f.key, ''])),
  first_name: first || '',
  last_name: rest.join(' '),
  phone: (props.contact.phone || '').replace(/^\+2/, ''),
  district_id: null,
  replace: false,
});

const place = reactive({ governorate: null, city: null, district: null });
const cities = ref([]);
const districts = ref([]);
const placeError = ref('');

/* Each list depends on the one above it; a slow answer for an older choice is dropped. */
async function load(params, into, stillWanted) {
  placeError.value = '';
  try {
    const { data } = await axios.get(route('admin.abs.places', params));
    if (stillWanted()) into.value = data.options || [];
  } catch (e) {
    placeError.value = e?.response?.data?.message || 'القايمة ما اتحمّلتش، اختار تاني.';
  }
}
function governorateChanged(id) {
  place.city = place.district = form.district_id = null;
  cities.value = districts.value = [];
  if (id) load({ governorate_id: id }, cities, () => place.governorate === id);
}
function cityChanged(id) {
  place.district = form.district_id = null;
  districts.value = [];
  if (id) load({ city_id: id }, districts, () => place.city === id);
}
const lists = computed(() => [
  { key: 'governorate', label: 'المحافظة', options: props.governorates, changed: governorateChanged },
  { key: 'city', label: 'المدينة', options: cities.value, changed: cityChanged },
  { key: 'district', label: 'الحي', options: districts.value, changed: (id) => { form.district_id = id; } },
]);

const submit = () => {
  if (form.processing) return;
  form.post(route('admin.store.abs-warehouse.store', props.store.id), {
    preserveScroll: true,
    onSuccess: (page) => {
      const flash = page.props.flash || {};
      if (flash.error) useNotification().error(flash.error);
      else if (flash.success) useNotification().success(flash.success);
    },
  });
};
</script>
