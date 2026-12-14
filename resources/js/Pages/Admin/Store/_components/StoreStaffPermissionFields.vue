<template>
  <div class="space-y-2">
    <select v-model="form.role" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm" @change="onRole">
      <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
    </select>
    <label v-if="form.role === 'super_admin'" class="flex items-center gap-2 text-xs">
      <input v-model="form.replace_super_admin" type="checkbox" /> Replace the current super admin (he becomes an owner)
    </label>
    <div v-if="form.role !== 'super_admin'" class="grid gap-1">
      <label v-for="p in permissions" :key="p.key" class="flex items-center gap-2 text-xs">
        <input v-model="form.permissions" type="checkbox" :value="p.key" />
        <span>{{ p.en }} <span class="text-muted-foreground">— {{ p.ar }}</span></span>
      </label>
    </div>
    <p v-else class="text-xs text-muted-foreground">Super admin always has every permission, including managing the team.</p>
  </div>
</template>

<script setup>
const props = defineProps({
  form: { type: Object, required: true },
  permissions: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
});

function onRole() {
  const all = props.permissions.map((p) => p.key);
  props.form.permissions = props.form.role === 'staff' ? ['products.view', 'orders.view'] : all.filter((k) => k !== 'staff.manage');
}
</script>
