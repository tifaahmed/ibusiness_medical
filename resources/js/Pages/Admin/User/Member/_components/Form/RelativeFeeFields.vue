<!-- A relative's card number and fee choice (free / paid, plan, their own prices). Edits `form` in place. -->
<template>
  <fieldset class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 rounded-lg border border-border p-3">
    <legend class="px-1 text-sm font-semibold text-white">{{ t.member?.relative_card_and_fee || 'Card and fee' }}</legend>
    <div>
      <FormInput
        v-card-number v-model="form.membership_number"
        :label="t.member?.membership_number || 'Membership number'"
        inputmode="numeric"
        maxlength="20"
        :error="errors.membership_number"
        :placeholder="t.member?.relative_number_auto || 'Blank = automatic'"
      />
      <p v-if="originalNumber && String(form.membership_number) !== String(originalNumber)" role="alert" class="mt-1 text-xs value-warning">
        {{ t.member?.relative_number_warning || 'The old number stops working, and cards already printed with it no longer open.' }}
      </p>
    </div>
    <FormSelect
      v-model="form.fee_type"
      :label="t.member?.relative_fee_type || 'Membership of this relative'"
      :options="typeOptions"
      :error="errors.fee_type"
    />
    <p class="md:col-span-2 text-xs text-white/80">{{ typeHelp }}</p>
    <template v-if="form.fee_type === 'paid'">
      <FormSelect v-model="form.fee_plan" :label="t.member?.relative_fee_plan || 'Plan'" :options="planOptions" :error="errors.fee_plan" />
      <FormInput
        v-model="form.monthly_price"
        type="number"
        min="1"
        step="0.01"
        :label="t.member?.relative_monthly_price || 'Monthly price (EGP)'"
        :placeholder="priceHint(defaults.monthly)"
        :error="errors.monthly_price"
      />
      <FormInput
        v-model="form.year_price"
        type="number"
        min="1"
        step="0.01"
        :label="t.member?.relative_year_price || 'Yearly price (EGP)'"
        :placeholder="priceHint(defaults.year)"
        :error="errors.year_price"
      />
    </template>
  </fieldset>
</template>

<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { FormInput, FormSelect } from '@/Components/form';

const props = defineProps({
  form: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
  originalNumber: { type: String, default: '' },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const defaults = computed(() => page.props.relativeFeeDefaults || { monthly: 5, year: 60 });

const typeOptions = computed(() => [
  { value: 'system', label: t.value.member?.relative_fee_system || 'System default' },
  { value: 'free', label: t.value.member?.relative_fee_free || 'Free' },
  { value: 'paid', label: t.value.member?.relative_fee_paid || 'Paid' },
]);
const planOptions = computed(() => [
  { value: 'month', label: t.value.member?.relative_plan_month || 'Monthly' },
  { value: 'year', label: t.value.member?.relative_plan_year || 'Yearly' },
]);
const typeHelp = computed(() => ({
  free: t.value.member?.relative_fee_free_help || 'No money is ever asked. The membership lasts as long as the main card and ends with it.',
  paid: t.value.member?.relative_fee_paid_help || 'Works only once paid (app or recorded here), and always ends when the main card ends.',
}[props.form.fee_type] || t.value.member?.relative_fee_system_help || 'Nothing chosen: the relative behaves as before, with the prices in Settings.'));

const priceHint = (value) => (t.value.member?.relative_price_default || 'Blank = :price').replace(':price', value);
</script>
