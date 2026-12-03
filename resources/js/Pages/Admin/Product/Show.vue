<template>
  <ProductLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb
        title="View Product"
        :breadcrumbs="[
          { label: 'Products', link: route('admin.product.list'), active: false },
          { label: getTranslatedName(product.name), link: '#', active: true },
        ]"
      />

      <div class="max-w-7xl mx-auto mt-2">
        <div v-if="canViewVisitors" class="mb-3 flex gap-1 border-b border-border">
          <button
            v-for="tab in [{ key: 'details', label: 'Details' }, { key: 'visitors', label: 'Visitors' }]"
            :key="tab.key"
            type="button"
            class="px-4 py-2 text-sm font-medium -mb-px border-b-2 cursor-pointer"
            :class="activeTab === tab.key ? 'border-primary text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'"
            @click="activeTab = tab.key"
          >{{ tab.label }}</button>
        </div>

        <ProductVisitorsTab v-if="canViewVisitors && activeTab === 'visitors'" :slug="product.slug" />

        <div v-show="activeTab === 'details'" class="space-y-3">
          <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
            <div class="p-3 border-b border-border">
              <h2 class="text-lg font-semibold">Product Information</h2>
            </div>
            <div class="p-3">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2 space-y-3">
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">Name</label>
                    <p v-if="!translationPairs(product.name).length" class="mt-0.5 text-sm value-muted">{{ EMPTY }}</p>
                    <div class="mt-0.5 space-y-1">
                      <p
                        v-for="pair in translationPairs(product.name)"
                        :key="`name-${pair.lang}`"
                        class="text-sm font-medium"
                        :dir="pair.lang === 'AR' ? 'rtl' : 'ltr'"
                      >
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold border border-border bg-muted/50 text-muted-foreground me-1 align-middle">{{ pair.lang }}</span>
                        {{ pair.text }}
                      </p>
                    </div>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">Short Description</label>
                    <p v-if="!translationPairs(product.short_subject).length" class="mt-0.5 text-sm value-muted">{{ EMPTY }}</p>
                    <div class="mt-0.5 space-y-1">
                      <p
                        v-for="pair in translationPairs(product.short_subject)"
                        :key="`short-${pair.lang}`"
                        class="text-sm"
                        :dir="pair.lang === 'AR' ? 'rtl' : 'ltr'"
                      >
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold border border-border bg-muted/50 text-muted-foreground me-1 align-middle">{{ pair.lang }}</span>
                        {{ pair.text }}
                      </p>
                    </div>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">Description</label>
                    <p v-if="!descriptionPairs.length" class="mt-0.5 text-sm value-muted">{{ EMPTY }}</p>
                    <div class="mt-0.5 space-y-2">
                      <div
                        v-for="pair in descriptionPairs"
                        :key="`desc-${pair.lang}`"
                        :dir="pair.lang === 'AR' ? 'rtl' : 'ltr'"
                      >
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold border border-border bg-muted/50 text-muted-foreground align-middle">{{ pair.lang }}</span>
                        <!-- The editor stores rich text, so it is rendered as
                             markup here instead of showing the raw tags. -->
                        <div
                          class="prose prose-sm prose-invert max-w-none text-sm mt-1 [&_img]:rounded-lg [&_img]:border [&_img]:border-border"
                          v-html="pair.text"
                        ></div>
                      </div>
                    </div>
                  </div>
                  <div class="flex gap-4 flex-wrap">
                    <div>
                      <label class="text-xs font-medium text-muted-foreground">New Price</label>
                      <p class="text-sm font-semibold mt-0.5 value-positive">{{ formatPrice(product.new_price) || EMPTY }}</p>
                    </div>
                    <div>
                      <label class="text-xs font-medium text-muted-foreground">Old Price</label>
                      <p class="text-sm font-medium mt-0.5 value-muted" :class="{ 'line-through': product.old_price }">{{ formatPrice(product.old_price) || EMPTY }}</p>
                    </div>
                    <div>
                      <label class="text-xs font-medium text-muted-foreground">Cost Price</label>
                      <p class="text-sm font-medium mt-0.5">{{ formatPrice(product.cost_price) || EMPTY }}</p>
                    </div>
                    <div>
                      <label class="text-xs font-medium text-muted-foreground">Profit Price</label>
                      <p class="text-sm font-medium mt-0.5" :class="formatPrice(product.profit_price) ? 'value-positive' : 'value-muted'">{{ formatPrice(product.profit_price) || EMPTY }}</p>
                    </div>
                  </div>
                  <div v-if="product.product_type">
                    <label class="text-xs font-medium text-muted-foreground">Product Type</label>
                    <p class="text-sm font-medium mt-0.5">
                      <span class="chip chip-accent">{{ getTranslatedName(product.product_type.name) }}</span>
                    </p>
                  </div>
                  <div v-if="adminNote">
                    <label class="text-xs font-medium text-muted-foreground">Admin Note</label>
                    <!-- Internal only: never shown to a customer, so it reads as
                         a remark set aside rather than part of the product. -->
                    <p class="panel-note mt-1 text-sm whitespace-pre-wrap">{{ adminNote }}</p>
                  </div>
                  <div v-if="product.tags?.length">
                    <label class="text-xs font-medium text-muted-foreground">Tags</label>
                    <div class="flex flex-wrap gap-1 mt-1">
                      <span
                        v-for="tag in product.tags"
                        :key="tag.id"
                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                        :style="tag.color ? { backgroundColor: tag.color + '20', color: tag.color } : {}"
                      >
                        {{ tag.icon }} {{ tag.name }}
                      </span>
                    </div>
                  </div>
                </div>
                <div class="space-y-3">
                  <div v-if="product.large_image">
                    <label class="text-xs font-medium text-muted-foreground">Large Image</label>
                    <img
                      :src="product.large_image"
                      :alt="getTranslatedName(product.name)"
                      class="mt-1 w-full rounded-lg border border-border object-cover cursor-zoom-in transition hover:opacity-90"
                      @click="openLightbox(product.large_image)"
                    />
                  </div>
                  <div v-if="product.small_image">
                    <label class="text-xs font-medium text-muted-foreground">Small Image</label>
                    <img
                      :src="product.small_image"
                      :alt="getTranslatedName(product.name)"
                      class="mt-1 w-24 h-24 rounded-lg border border-border object-cover cursor-zoom-in transition hover:opacity-90"
                      @click="openLightbox(product.small_image)"
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
            <div v-for="card in infoCards" :key="card.title" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm min-w-0">
              <div class="p-3 border-b border-border">
                <h2 class="text-lg font-semibold">{{ card.title }}</h2>
              </div>
              <dl class="p-3 space-y-2">
                <div v-for="row in card.rows" :key="row.label" class="flex flex-wrap items-start justify-between gap-2">
                  <dt class="text-xs font-medium text-muted-foreground">{{ row.label }}</dt>
                  <dd class="text-sm min-w-0 max-w-full break-words text-end">
                    <span v-if="row.chip" class="chip" :class="row.chip">{{ row.value }}</span>
                    <Link v-else-if="row.link && row.value" :href="row.link" class="underline" dir="auto">{{ row.value }}</Link>
                    <span v-else-if="row.value" dir="auto">{{ row.value }}</span>
                    <span v-else class="value-muted">{{ EMPTY }}</span>
                  </dd>
                </div>
              </dl>
            </div>
          </div>

          <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
            <div class="p-3 border-b border-border">
              <h2 class="text-lg font-semibold">SEO</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-3 gap-4">
              <div class="md:col-span-2 space-y-3 min-w-0">
                <div v-for="field in seoFields" :key="field.label">
                  <label class="text-xs font-medium text-muted-foreground">{{ field.label }}</label>
                  <p v-if="!field.pairs.length" class="mt-0.5 text-sm value-muted">{{ EMPTY }}</p>
                  <p v-for="pair in field.pairs" :key="pair.lang" class="mt-0.5 text-sm break-words" :dir="pair.lang === 'AR' ? 'rtl' : 'ltr'">
                    <span class="chip chip-neutral me-1">{{ pair.lang }}</span>
                    {{ pair.text }}
                  </p>
                </div>
                <div>
                  <label class="text-xs font-medium text-muted-foreground">Canonical URL</label>
                  <p v-if="product.canonical_url" class="mt-0.5 text-sm break-all" dir="ltr">{{ product.canonical_url }}</p>
                  <p v-else class="mt-0.5 text-sm value-muted">{{ EMPTY }}</p>
                </div>
              </div>
              <div>
                <label class="text-xs font-medium text-muted-foreground">Share Image</label>
                <img v-if="product.og_image" :src="product.og_image" alt="Share image" class="mt-1 w-full rounded-lg border border-border object-cover cursor-zoom-in" @click="openLightbox(product.og_image)" />
                <p v-else class="mt-0.5 text-sm value-muted">Not uploaded (the product picture is used)</p>
              </div>
            </div>
          </div>

          <div v-if="product.gallery?.length" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
            <div class="p-3 border-b border-border">
              <h2 class="text-lg font-semibold">Gallery</h2>
            </div>
            <div class="p-3">
              <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                <img
                  v-for="img in galleryImages"
                  :key="img.url"
                  :src="img.url"
                  :alt="img.alt"
                  class="w-full h-32 rounded-lg border border-border object-cover cursor-zoom-in transition hover:opacity-90"
                  @click="openLightbox(img.url)"
                />
              </div>
            </div>
          </div>

          <div class="flex flex-col sm:flex-row gap-2 justify-end pt-2">
            <Link
              :href="route('admin.product.list')"
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 px-3 py-1.5"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                <path d="M15 18l-6-6 6-6"></path>
              </svg>
              Back to List
            </Link>
            <button
              v-if="product.slug"
              type="button"
              @click="copyAppLink"
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all border bg-background shadow-xs hover:bg-muted dark:bg-input/30 dark:border-input h-8 px-3 py-1.5"
              title="Paste it in Push notifications → Link"
            >
              {{ copied ? 'Copied ✓' : 'Copy app link' }}
            </button>
            <Link
              v-if="product.slug"
              :href="route('admin.product.edit', product.slug)"
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-8 px-3 py-1.5"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
              </svg>
              Edit Product
            </Link>
          </div>
        </div>
      </div>
    </div>

    <ImageLightbox :images="lightboxImages" v-model:index="lightboxIndex" />
  </ProductLayout>
</template>

<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import ProductLayout from "./ProductLayout.vue";
import ImageLightbox from "@/Components/ui/ImageLightbox.vue";
import { Breadcrumb } from "@/Pages/Admin/Layout/Layout.js";
import { computed, ref } from "vue";
import ProductVisitorsTab from "@/Pages/Admin/Visitors/_components/ProductVisitorsTab.vue";

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
});

const page = usePage();
const activeTab = ref('details');
const canViewVisitors = computed(() => (page.props.authUserPermissions || []).includes('view visitors'));
const canViewStores = computed(() => ['manage stores', 'manage own stores', 'view stores'].some((name) => (page.props.authUserPermissions || []).includes(name)));
const locale = page.props.locale || 'ar';

const getTranslatedName = (name) => {
  if (typeof name === 'string') return name;
  if (typeof name === 'object' && name !== null) {
    return name[locale] || name['ar'] || name['en'] || Object.values(name)[0] || '';
  }
  return '';
};

/* Both locales side by side — admins proofread translations, so hiding the
   other language behind the current locale hides exactly what they came to
   check. Plain strings (legacy rows) have no second locale to show. */
const translationPairs = (value) => {
  if (typeof value === 'string' && value.trim() !== '') {
    return [{ lang: 'AR', text: value }];
  }
  if (typeof value === 'object' && value !== null) {
    return [
      { lang: 'AR', text: (value.ar || '').trim() },
      { lang: 'EN', text: (value.en || '').trim() },
    ].filter(pair => pair.text !== '');
  }
  return [];
};

/* Quill always leaves a wrapper behind — `<p><br></p>` for an untouched editor —
   so emptiness is judged on the text and embeds, not on the markup. */
const isBlankHtml = (html) => {
  const value = html || '';
  if (/<(img|iframe|video|table)\b/i.test(value)) return false;
  return value.replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim() === '';
};

const descriptionPairs = computed(() =>
  translationPairs(props.product.description).filter((pair) => !isBlankHtml(pair.text))
);

const EMPTY = 'Not filled';

const flag = (label, on) => ({ label, value: on ? 'Yes' : 'No', chip: on ? 'chip-positive' : 'chip-neutral' });

const infoCards = computed(() => {
  const p = props.product;
  const banner = p.banner_config || {};

  return [
    {
      title: 'Record',
      rows: [
        { label: 'ID', value: p.id },
        { label: 'Slug', value: p.slug },
        {
          label: 'Store',
          value: p.store ? getTranslatedName(p.store.title) : '',
          link: p.store?.slug && canViewStores.value ? route('admin.store.show', p.store.slug) : null,
        },
        { label: 'Created by', value: p.creator ? [p.creator.name, p.creator.email].filter(Boolean).join(' · ') : '' },
        { label: 'Created at', value: p.created_at },
        { label: 'Updated at', value: p.updated_at },
      ],
    },
    {
      title: 'Selling & visibility',
      rows: [
        flag('Visible in the shop', p.is_visible),
        flag('Product page opens', p.is_accessible),
        flag('Can be bought', p.is_purchasable),
        flag('Shown on iCafe', p.show_on_icafe),
        flag('Accepts loyalty points', p.points_payable),
        { label: 'Own points limit', value: p.points_max },
        { label: 'Points limit applied', value: p.points_payable ? (p.points_cap ?? 'No limit') : 'Points not accepted' },
      ],
    },
    {
      title: 'Banner',
      rows: [
        flag('Banner on', banner.enabled),
        { label: 'Message (AR)', value: banner.message_ar },
        { label: 'Message (EN)', value: banner.message_en },
        { label: 'Text colour', value: banner.text_color },
        { label: 'Background colour', value: banner.bg_color },
        { label: 'Shadow colour', value: banner.shadow_color },
        { label: 'Font size', value: banner.font_size },
        { label: 'Angle', value: banner.angle },
        { label: 'Days', value: banner.days },
      ],
    },
  ];
});

const seoFields = computed(() => [
  { label: 'Search title', pairs: translationPairs(props.product.meta_title) },
  { label: 'Search description', pairs: translationPairs(props.product.meta_description) },
  { label: 'Keywords', pairs: translationPairs(props.product.meta_keywords) },
]);

const formatPrice = (price) => {
  if (price === null || price === undefined || price === '') return '';
  return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(price);
};

/* The gallery accessor on the model answers { id, url } per row, so the src has
   to reach for .url — binding the row itself renders "[object Object]" and the
   picture never loads. */
const galleryImages = computed(() =>
  (props.product.gallery || []).map((img, i) => ({
    url: typeof img === 'string' ? img : img?.url,
    alt: `${getTranslatedName(props.product.name)} — ${i + 1}`,
  })).filter(img => img.url)
);

// Every picture on the page shares one viewer, so paging through it walks the
// product images as well as the gallery.
const lightboxImages = computed(() => {
  const name = getTranslatedName(props.product.name);
  const main = [
    props.product.large_image ? { url: props.product.large_image, alt: `${name} — large image` } : null,
    props.product.small_image ? { url: props.product.small_image, alt: `${name} — small image` } : null,
    props.product.og_image ? { url: props.product.og_image, alt: `${name} — share image` } : null,
  ].filter(Boolean);

  return [...main, ...galleryImages.value];
});

/* An internal remark, plain text rather than a translation blob — but a blank
   string, a "null" that survived a form round trip, and whitespace all mean the
   same thing here: there is no note to show. */
const adminNote = computed(() => {
  const note = props.product.admin_note;

  return typeof note === 'string' && note.trim() !== '' && note.trim() !== 'null' ? note : '';
});

const lightboxIndex = ref(null);

const openLightbox = (url) => {
  const at = lightboxImages.value.findIndex(img => img.url === url);
  if (at !== -1) lightboxIndex.value = at;
};
const copied = ref(false);
const copyAppLink = async () => {
  // The app opens this path when it is typed in Push notifications → Link.
  const link = `/products/${encodeURIComponent(props.product.slug)}`;
  try {
    await navigator.clipboard.writeText(link);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2000);
  } catch {
    window.prompt('Copy this app link:', link);
  }
};
</script>
