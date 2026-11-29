<!-- Staff record money a «paid» relative handed over: the backend moves their date and files the payment. -->
<template>
  <Teleport to="body">
    <div
      v-if="member"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
      @click.self="$emit('close')"
      @keydown.esc="$emit('close')"
    >
      <form class="w-full max-w-md max-h-[90vh] overflow-y-auto space-y-4 p-4 bg-card text-card-foreground rounded-xl border border-border shadow-xl" @submit.stop.prevent="submit">
        <h3 class="text-sm font-semibold">{{ t.member?.relative_record_payment || 'Record payment' }} — {{ member.name }}</h3>
        <FormSelect v-model="plan" :label="t.member?.relative_fee_plan || 'Plan'" :options="planOptions" :error="errors.plan" />
        <FormInput v-model="amount" type="number" min="0" step="0.01" :label="t.member?.relative_amount || 'Amount paid (EGP)'" :error="errors.amount" required />
        <FormInput v-model="notes" :label="t.member?.relative_notes || 'Notes'" :error="errors.notes" maxlength="255" />
        <p v-if="errors.error" class="text-sm text-destructive">{{ errors.error }}</p>
        <div class="flex flex-wrap justify-end gap-3">
          <button type="button" class="rounded-md border border-input h-9 px-4 text-sm font-medium text-white" @click="$emit('close')">{{ t.common?.cancel || 'Cancel' }}</button>
          <button type="submit" :disabled="busy || amount === ''" class="rounded-md bg-primary text-primary-foreground h-9 px-4 text-sm font-medium disabled:opacity-50">
            {{ t.member?.relative_record_payment || 'Record payment' }}
          </button>
        </div>
      </form>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { FormInput, FormSelect } from '@/Components/form';
import { useNotification } from '@/composables/useNotification';

const props = defineProps({
  member: { type: Object, default: null },
  userSlug: { type: String, required: true },
  membershipSlug: { type: String, default: null },
});
const emit = defineEmits(['close']);

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const notification = useNotification();

const plan = ref('year');
const amount = ref('');
const notes = ref('');
const busy = ref(false);
const errors = ref({});

const priceOf = (key) => props.member?.plans?.find((p) => p.key === key)?.price ?? '';
watch(() => props.member, (member) => {
  if (!member) return;
  plan.value = member.fee_plan || 'year';
  amount.value = priceOf(plan.value);
  notes.value = '';
  errors.value = {};
});
watch(plan, (key) => { amount.value = priceOf(key); });

const planOptions = computed(() => [
  { value: 'month', label: t.value.member?.relative_plan_month || 'Monthly' },
  { value: 'year', label: t.value.member?.relative_plan_year || 'Yearly' },
]);

const submit = () => {
  if (busy.value) return;
  busy.value = true;
  errors.value = {};
  router.post(
    route('admin.user.membership.family-member.payment', [props.userSlug, props.membershipSlug, props.member.id]),
    { plan: plan.value, amount: amount.value, notes: notes.value || null },
    {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        notification.success(t.value.member?.relative_payment_saved || 'Payment recorded');
        emit('close');
        router.reload({ only: ['member'] });
      },
      onError: (pageErrors) => { errors.value = pageErrors; },
      onFinish: () => { busy.value = false; },
    },
  );
};
</script>
