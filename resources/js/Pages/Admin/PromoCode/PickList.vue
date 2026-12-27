<template>
  <div class="min-w-0">
    <p class="text-xs text-muted-foreground mb-1">{{ label }} <span v-if="modelValue.length" class="chip chip-accent">{{ modelValue.length }} {{ selectedWord }}</span></p>
    <input v-model="q" type="search" :placeholder="placeholder" class="h-8 w-full rounded-md border border-border bg-background px-2 text-sm" />
    <div class="mt-1 max-h-44 overflow-y-auto rounded-md border border-border divide-y divide-border">
      <label v-for="item in shown" :key="item.id" class="flex items-center gap-2 px-2 py-1 text-sm cursor-pointer">
        <input type="checkbox" :value="item.id" :checked="modelValue.includes(item.id)" @change="toggle(item.id)" />
        <img v-if="item.image" :src="item.image" alt="" class="size-7 shrink-0 rounded object-cover" loading="lazy" />
        <span v-else class="size-7 shrink-0 rounded border border-dashed border-border" />
        <span class="min-w-0 truncate">{{ item.name }}</span>
        <span v-if="item.hint" class="ms-auto text-xs text-muted-foreground truncate">{{ item.hint }}</span>
      </label>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  items: { type: Array, default: () => [] },
  label: { type: String, default: '' },
  placeholder: { type: String, default: '' },
  selectedWord: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);
const q = ref('');

// Ticked rows first, so what is chosen stays visible; the list is cut at 100 and narrowed by typing.
const shown = computed(() => {
  const needle = q.value.trim().toLowerCase();
  const rows = props.items.filter((i) => !needle || `${i.name} ${i.hint || ''}`.toLowerCase().includes(needle));
  return [...rows.filter((i) => props.modelValue.includes(i.id)), ...rows.filter((i) => !props.modelValue.includes(i.id))].slice(0, 100);
});
const toggle = (id) => emit('update:modelValue', props.modelValue.includes(id) ? props.modelValue.filter((v) => v !== id) : [...props.modelValue, id]);
</script>
