<template>
  <div ref="box" :style="{ width, minHeight: seen ? undefined : '5.5rem' }" class="rounded border border-border bg-muted/20">
    <button v-if="seen && card.template" type="button" class="block w-full cursor-zoom-in" title="Open the card bigger" @click="open = true">
      <CardPreview :membership="card.membership" :template="card.template" :partner="card.partner" :overrides="card.overrides" :values="card.values" :display-width="width" />
    </button>
    <div v-else-if="seen" class="p-2 text-[11px] text-muted-foreground">No design</div>
  </div>

  <!-- The same card, bigger, in a pop-up (click outside, ✕ or Esc closes it) -->
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[1100] flex items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" data-testid="card-popup" @click.self="open = false">
      <div class="w-full max-w-[24rem] rounded-xl border border-border bg-card p-3 shadow-2xl space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="text-sm font-semibold font-mono truncate" dir="ltr">{{ card.membership?.membership_number }}</span>
          <button type="button" class="h-8 w-8 shrink-0 rounded-md bg-red-600 text-white hover:bg-red-700 cursor-pointer" aria-label="Close" data-testid="card-popup-close" @click="open = false">✕</button>
        </div>
        <CardPreview :membership="card.membership" :template="card.template" :partner="card.partner" :overrides="card.overrides" :values="card.values" display-width="100%" />
      </div>
    </div>
  </Teleport>
</template>

<script setup>
// The card of one member, drawn only once its row scrolls into view (a list can hold hundreds, and each card is a canvas).
import { onBeforeUnmount, ref, watch } from 'vue';
import { useElementVisibility } from '@vueuse/core';
import CardPreview from '../../MembershipCard/_components/CardPreview.vue';

defineProps({ card: { type: Object, required: true }, width: { type: String, default: '10rem' } });
const box = ref(null);
const visible = useElementVisibility(box);
const seen = ref(false);
watch(visible, (v) => { if (v) seen.value = true; }, { immediate: true });

const open = ref(false);
const onKey = (e) => { if (e.key === 'Escape') open.value = false; };
watch(open, (v) => { if (v) window.addEventListener('keydown', onKey); else window.removeEventListener('keydown', onKey); });
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>
