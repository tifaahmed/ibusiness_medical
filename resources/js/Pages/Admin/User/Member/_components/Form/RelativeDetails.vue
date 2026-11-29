<!-- Everything about one relative's card: number, state, fee, dates and money. Values come from the backend as they are. -->
<template>
  <div class="mb-2 space-y-1.5 text-xs text-white/80">
    <div class="flex flex-wrap items-center gap-1.5">
      <span class="chip chip-neutral">{{ t.member?.membership_number || 'Membership number' }}: <bdi class="font-mono">{{ member.membership_number }}</bdi></span>
      <span class="chip" :class="stateClass">{{ t.member?.[`relative_state_${member.state}`] || member.state }}</span>
      <span v-if="member.fee_type === 'free'" class="chip chip-positive">{{ t.member?.relative_fee_free || 'Free' }}</span>
      <span v-else-if="member.fee_type === 'paid'" class="chip chip-info">
        {{ t.member?.relative_fee_paid || 'Paid' }} · {{ planLabel(member.fee_plan) }}
      </span>
      <span v-else class="chip chip-neutral">{{ t.member?.relative_fee_system || 'System default' }}</span>
    </div>
    <p v-if="member.plans?.length" class="flex flex-wrap gap-x-3">
      <span v-for="plan in member.plans" :key="plan.key">{{ planLabel(plan.key) }}: <b class="text-white">{{ plan.price }} {{ egp }}</b></span>
    </p>
    <p>
      {{ t.member?.relative_until || 'Until' }}:
      <b v-if="member.expiration_date" class="text-white">{{ member.expiration_date }}</b>
      <b v-else-if="member.fee_type === 'paid'" class="value-warning">{{ t.member?.relative_not_paid_yet || 'Not paid yet' }}</b>
      <b v-else class="text-white">{{ t.member?.relative_follows_primary || 'With the main card' }}</b>
    </p>
    <p>
      {{ t.member?.relative_added_on || 'Added on' }} {{ member.created_at?.slice(0, 10) }}
      · {{ member.added_by === 'member' ? (t.member?.relative_added_by_member || 'from the app/website') : (t.member?.relative_added_by_admin || 'by staff') }}
    </p>
    <details v-if="member.payments?.length || member.orders?.length">
      <summary class="cursor-pointer font-semibold text-white">
        {{ t.member?.relative_payments || 'Payments' }} ({{ (member.payments?.length || 0) + (member.orders?.length || 0) }})
      </summary>
      <ul class="mt-1 space-y-1">
        <li v-for="payment in member.payments" :key="`p-${payment.id}`" class="flex flex-wrap gap-1.5">
          <span class="chip chip-positive">{{ payment.amount }} {{ egp }}</span>
          <span>{{ payment.from_date }} → {{ payment.to_date }}</span>
          <span v-if="payment.notes">{{ payment.notes }}</span>
        </li>
        <li v-for="order in member.orders" :key="order.code" class="flex flex-wrap gap-1.5">
          <span class="chip chip-info"><bdi>{{ order.code }}</bdi></span>
          <span>{{ order.amount }} {{ egp }} · {{ planLabel(order.plan) }} · {{ order.date }}</span>
          <span class="chip" :class="order.status === 'accepted' ? 'chip-positive' : order.status === 'pending' ? 'chip-warning' : 'chip-negative'">
            {{ order.status }}
          </span>
        </li>
      </ul>
    </details>
    <button v-if="member.fee_type === 'paid'" type="button" class="chip chip-positive cursor-pointer" @click.stop="$emit('pay', member)">
      + {{ t.member?.relative_record_payment || 'Record payment' }}
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({ member: { type: Object, required: true } });
defineEmits(['pay']);

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const egp = computed(() => t.value.member?.egp || 'EGP');

const planLabel = (key) => (key === 'month' ? (t.value.member?.relative_plan_month || 'Monthly') : (t.value.member?.relative_plan_year || 'Yearly'));
const stateClass = computed(() => ({ active: 'chip-positive', trial: 'chip-warning', pending: 'chip-warning', inactive: 'chip-neutral' }[props.member.state] || 'chip-negative'));
</script>
