<template>
  <OrderListView :orders="orders" :filters="filters" :order-statuses="orderStatuses" :abs-configured="absConfigured" />
</template>

<script setup>
import OrderListView from "./List/OrderListView.vue";

const props = defineProps({
  orders: {
    type: Object,
    required: true
  },
  filters: {
    type: Object,
    default: () => ({
      search: '',
      payment_status: '',
      delivery_status: '',
      order_status: '',
      payment_type: '',
      created_from: '',
      created_to: ''
    })
  },
  absConfigured: { type: Boolean, default: false },
  orderStatuses: {
    type: Array,
    default: () => []
  }
});
</script>
