<template>
  <div class="min-w-0" @keydown.esc="open = false">
    <p class="text-xs text-muted-foreground mb-1">{{ label }}</p>
    <button type="button" class="flex h-10 w-full items-center gap-2 rounded-md border border-border bg-background px-2 text-sm" :aria-expanded="open" data-testid="promo-owner" @click="open = !open">
      <img v-if="chosen?.image" :src="chosen.image" alt="" class="size-7 shrink-0 rounded object-cover" />
      <span class="min-w-0 truncate">{{ chosen ? chosen.name : emptyLabel }}</span>
      <span class="ms-auto">▾</span>
    </button>
    <div v-if="open" class="mt-1 rounded-md border border-border bg-background p-1">
      <input v-model="q" type="search" :placeholder="placeholder" class="h-8 w-full rounded-md border border-border bg-background px-2 text-sm" @keydown.enter.prevent="shown.length && pick(shown[0].id)" />
      <div class="mt-1 max-h-52 overflow-y-auto">
        <button type="button" class="block w-full rounded px-2 py-1.5 text-start text-sm hover:bg-muted/40" @click="pick('')">{{ emptyLabel }}</button>
        <button v-for="item in shown" :key="item.id" type="button" class="flex w-full items-center gap-2 rounded px-2 py-1 text-start text-sm hover:bg-muted/40" @click="pick(item.id)">
          <img v-if="item.image" :src="item.image" alt="" class="size-7 shrink-0 rounded object-cover" loading="lazy" />
          <span v-else class="size-7 shrink-0 rounded border border-dashed border-border" />
          <span class="min-w-0 truncate">{{ item.name }}</span>
        </button>
      </div>
    </div>
    <a v-if="chosen" :href="route('admin.store.edit', chosen.id)" target="_blank" rel="noopener" class="mt-1 inline-block text-xs text-foreground underline">{{ openLabel }} {{ chosen.name }}</a>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  modelValue: { type: [Number, String], default: '' },
  items: { type: Array, default: () => [] },
  label: { type: String, default: '' },
  emptyLabel: { type: String, default: '' },
  openLabel: { type: String, default: '' },
  placeholder: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);
const q = ref('');
const open = ref(false);
const chosen = computed(() => props.items.find((i) => i.id === props.modelValue) || null);
const shown = computed(() => props.items.filter((i) => i.name.toLowerCase().includes(q.value.trim().toLowerCase())).slice(0, 100));
const pick = (id) => { emit('update:modelValue', id); open.value = false; q.value = ''; };
</script>
