<template>
  <AppLayout>
    <div class="p-3 sm:p-4 md:p-6 space-y-4" data-testid="sheet-editor">
      <!-- Header -->
      <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold">{{ sheetDesign ? 'Sheet design' : (t.title || 'Print sheet editor') }}</h1>
          <label v-if="sheetDesign" class="mt-1 flex items-center gap-2 text-xs"><span class="text-muted-foreground">Name</span>
            <input v-model="designName" type="text" maxlength="120" class="h-10 w-64 max-w-full rounded-md border border-border bg-background px-2 text-sm" data-testid="design-name" /></label>
          <p class="text-xs text-muted-foreground mt-1">
            <template v-if="!sheetDesign">{{ card.batch_name || `Batch #${card.id}` }} · </template>{{ t.hint || 'Drag a card, a cut line or the pin mark with the mouse, or type centimetres. One Save keeps everything.' }}
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <Link v-if="sheetDesign" :href="route('admin.card-sheets.index')" class="inline-flex h-10 items-center gap-1 rounded-md border border-slate-500 bg-slate-600 px-4 text-sm font-medium text-white hover:bg-slate-700" data-testid="sheet-back">← Back</Link>
          <Link v-else :href="route('admin.membership-card-patches.show', card.id)" class="inline-flex h-10 items-center gap-1 rounded-md border border-slate-500 bg-slate-600 px-4 text-sm font-medium text-white hover:bg-slate-700" data-testid="sheet-back">← {{ t.back || 'Back to the batch' }}</Link>
          <button type="button" class="h-10 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" data-testid="sheet-reset" @click="resetAll">{{ t.reset || 'Back to the standard layout' }}</button>
          <button v-if="!sheetDesign" type="button" :disabled="exporting" class="h-10 min-w-[8rem] rounded-md border border-blue-700 bg-blue-600 px-4 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60 cursor-pointer" data-testid="sheet-export" :title="'Builds the PDF from what is on the screen (saved or not), keeps a copy on the server and shows where it is'" @click="exportTest('both')">
            {{ exporting === 'both' ? `Exporting… ${exportProgress}%` : 'Export test PDF' }}
          </button>
          <button v-if="!sheetDesign" type="button" :disabled="!!exporting" class="h-10 min-w-[8rem] rounded-md border border-blue-700 px-4 text-sm font-medium text-blue-700 hover:bg-blue-50 disabled:opacity-60 cursor-pointer" data-testid="sheet-export-mirror" :title="'Same test PDF, but each card (and back) is turned left-to-right inside its own spot. The page itself is not mirrored.'" @click="exportTest('mirrorcards')">
            {{ exporting === 'mirrorcards' ? `Exporting… ${exportProgress}%` : 'Export mirrored-cards PDF' }}
          </button>
          <button type="button" :disabled="saving || !dirty || !canSave" :title="canSave ? '' : (t.no_permission || 'You can view the layout but not save it')" class="h-10 min-w-[8rem] rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer" data-testid="sheet-save" @click="save">
            {{ saving ? (t.saving || 'Saving…') : (t.save || 'Save layout') }}
          </button>
        </div>
      </div>

      <!-- Named templates: keep several sheet designs, load one into the editor, then Save makes it the one every PDF uses. -->
      <div v-if="!sheetDesign" class="rounded-xl border border-border bg-card p-3 sm:p-4 space-y-3" data-testid="sheet-templates">
        <h2 class="text-sm font-semibold">{{ t.templates || 'Sheet templates' }}</h2>
        <div class="flex flex-wrap items-end gap-2">
          <label class="text-xs space-y-1 min-w-[12rem] flex-1"><span class="block text-muted-foreground">{{ t.template_pick || 'Saved templates' }}</span>
            <select v-model="pickedTemplate" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base" data-testid="template-select">
              <option value="">{{ sheetTemplates.length ? (t.template_choose || 'Choose a template…') : (t.template_none || 'No templates yet') }}</option>
              <option v-for="tpl in sheetTemplates" :key="tpl.id" :value="tpl.id">{{ tpl.name }}</option>
            </select></label>
          <button type="button" :disabled="!pickedTemplate" class="h-11 rounded-md border border-border px-3 text-sm hover:bg-muted disabled:opacity-50 cursor-pointer" data-testid="template-load" @click="loadTemplate">{{ t.template_load || 'Load into the editor' }}</button>
          <button type="button" :disabled="!pickedTemplate || !canSave" class="h-11 rounded-md border border-border px-3 text-sm hover:bg-muted disabled:opacity-50 cursor-pointer" data-testid="template-delete" @click="deleteTemplate">{{ t.template_delete || 'Delete' }}</button>
        </div>
        <div class="flex flex-wrap items-end gap-2">
          <label class="text-xs space-y-1 min-w-[12rem] flex-1"><span class="block text-muted-foreground">{{ t.template_name || 'Save the current design as a new template' }}</span>
            <input v-model="templateName" type="text" maxlength="120" :placeholder="t.template_name_ph || 'Template name'" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base" data-testid="template-name" /></label>
          <button type="button" :disabled="!templateName.trim() || !canSave || savingTemplate" class="h-11 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer" data-testid="template-save" @click="saveTemplate">{{ t.template_save || 'Save as template' }}</button>
        </div>
        <p class="text-xs text-muted-foreground">{{ t.template_hint || 'Loading a template only fills the editor. Press “Save layout” to make it the layout every PDF uses.' }}</p>
      </div>

      <!-- FIRST: the card's real size (front and back). Everything below is measured from these. -->
      <div class="rounded-xl border border-border bg-card p-3 sm:p-4 space-y-3" data-testid="sheet-sizes">
        <h2 class="text-sm font-semibold">{{ t.sizes || 'Card size (cm)' }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="side_ in SIZES" :key="side_.key" class="space-y-2" :data-testid="'size-' + side_.key">
            <div class="text-xs font-medium text-muted-foreground">{{ side_.key === 'front' ? (t.front || 'Front') : (t.back_side || 'Back') }}</div>
            <div class="flex flex-wrap items-end gap-2">
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.width || 'Width' }}</span>
                <input v-model.number="print[side_.w]" type="number" step="0.05" min="1" class="h-11 w-28 rounded-md border border-border bg-background px-2 text-base tabular-nums" :disabled="side_.key === 'back'" :data-testid="'size-' + side_.key + '-w'" /></label>
              <span class="pb-3 text-muted-foreground">×</span>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.height || 'Height' }}</span>
                <input v-model.number="print[side_.h]" type="number" step="0.05" min="1" class="h-11 w-28 rounded-md border border-border bg-background px-2 text-base tabular-nums" :disabled="side_.key === 'back'" :data-testid="'size-' + side_.key + '-h'" /></label>
              <button type="button" :disabled="side_.key === 'back' || !aspect[side_.key]" class="h-11 rounded-md border border-border px-3 text-xs hover:bg-muted disabled:opacity-40 cursor-pointer" :data-testid="'size-' + side_.key + '-match'" @click="matchHeight(side_)">{{ t.match || 'Match the artwork' }}</button>
            </div>
            <p class="text-xs text-muted-foreground tabular-nums" dir="ltr">
              <template v-if="aspect[side_.key]">artwork {{ aspect[side_.key].w }}×{{ aspect[side_.key].h }} px · ratio {{ aspect[side_.key].ratio.toFixed(3) }} · now {{ ratioNow(side_).toFixed(3) }}
                <span :class="Math.abs(ratioNow(side_) / aspect[side_.key].ratio - 1) > 0.01 ? 'value-warning' : 'value-positive'">({{ stretchLabel(side_) }})</span></template>
              <template v-else>…</template>
            </p>
          </div>
        </div>
      </div>

      <!-- The rule, always visible -->
      <div class="flex flex-wrap items-center gap-2 text-xs" data-testid="sheet-count">
        <span class="chip tabular-nums" :class="L.perPage === L.wanted ? 'chip-positive' : 'chip-negative'">{{ L.perPage }} {{ t.per_sheet || 'cards per sheet' }}</span>
        <span v-if="L.perPage !== L.wanted" class="value-negative">{{ t.rule_broken || `The sheet is set to ${L.wanted} cards but only ${L.perPage} fit — reduce the top strip or the card size, or choose fewer cards.` }}</span>
        <span v-if="L.fitted" class="value-warning">{{ t.fitted || "The card is taller than its row, so the cards overlap on the sheet." }}</span>
        <span v-if="L.tooWide" class="value-negative">{{ t.too_wide || "Two cards are wider than the paper: reduce the width." }}</span>
        <span v-if="dirty" class="chip chip-warning">{{ t.unsaved || 'Not saved yet' }}</span>
        <span v-else class="chip chip-neutral">{{ t.saved || 'Saved' }}</span>
      </div>

      <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_26rem] gap-4 items-start">
        <!-- The A4 sheet -->
        <div class="rounded-xl border border-border bg-card p-3 space-y-3">
          <!-- Which side of the paper: the back is the same card turned over, so moving one moves the other -->
          <div class="flex flex-wrap items-center gap-2" data-testid="sheet-side">
            <div class="inline-flex overflow-hidden rounded-md border border-border">
              <button type="button" class="h-10 px-4 text-sm" :class="side === 'front' ? 'bg-primary text-primary-foreground' : 'bg-background'" data-testid="side-front" @click="side = 'front'">{{ t.front || 'Front' }}</button>
              <button type="button" class="h-10 px-4 text-sm" :class="side === 'back' ? 'bg-primary text-primary-foreground' : 'bg-background'" data-testid="side-back" @click="side = 'back'">{{ t.back_side || 'Back' }}</button>
            </div>
            <!-- How big the sheet is on screen: "Real size" shows 1 cm as 1 cm (96 dpi), so the cards measure what the settings say -->
            <div class="inline-flex overflow-hidden rounded-md border border-border" data-testid="sheet-zoom">
              <button v-for="z in ZOOMS" :key="z.k" type="button" class="h-10 px-3 text-sm" :class="zoom === z.k ? 'bg-primary text-primary-foreground' : 'bg-background'" :data-testid="'zoom-' + z.k" @click="zoom = z.k">{{ z.l }}</button>
            </div>
            <span class="chip chip-neutral tabular-nums" dir="ltr" data-testid="sheet-sizes-now">{{ L.w }} × {{ L.h }} cm · {{ zoomLabel }}</span>
            <span v-if="side === 'back'" class="text-xs text-muted-foreground">{{ t.back_hint || 'Each back is centred in its card and moves with it — drag a back and the card moves the same way.' }}</span>
          </div>
          <div ref="stage" class="w-full overflow-auto" data-testid="sheet-stage">
            <div class="relative select-none bg-white shadow" :class="zoom === 'fit' ? 'mx-auto' : ''" :style="{ width: pageW * scale + 'px', height: pageH * scale + 'px' }" data-testid="sheet-page" @pointerdown.self="clearSelection">
              <!-- cut lines: drag one (a 12 px strip around each is the handle) -->
              <template v-if="cfg.guides">
                <div v-for="(y, i) in shapes.hLines" :key="'h' + i" class="absolute left-0 right-0 cursor-row-resize touch-none" :style="{ top: y * scale - 6 + 'px', height: '12px' }" :data-testid="'line-h-' + i"
                     @pointerdown.stop="startLine('h', i, $event)" @pointermove="onLine" @pointerup="endLine" @pointercancel="endLine">
                  <div class="absolute left-0 right-0 top-1/2 pointer-events-none" :style="lineCss('top')"></div>
                </div>
                <div v-for="(x, i) in shapes.vLines" :key="'v' + i" class="absolute top-0 bottom-0 cursor-col-resize touch-none" :style="{ left: x * scale - 6 + 'px', width: '12px' }" :data-testid="'line-v-' + i"
                     @pointerdown.stop="startLine('v', i, $event)" @pointermove="onLine" @pointerup="endLine" @pointercancel="endLine">
                  <div class="absolute top-0 bottom-0 left-1/2 pointer-events-none" :style="lineCss('left')"></div>
                </div>
              </template>
              <!-- pin mark: drag it too -->
              <div class="absolute cursor-move touch-none rounded-full border border-gray-500" :style="{ left: (shapes.pin.x - shapes.pin.r) * scale + 'px', top: (shapes.pin.y - shapes.pin.r) * scale + 'px', width: shapes.pin.r * 2 * scale + 'px', height: shapes.pin.r * 2 * scale + 'px' }" data-testid="sheet-pin"
                   @pointerdown.stop="startPin($event)" @pointermove="onPin" @pointerup="endPin" @pointercancel="endPin">
                <div class="absolute left-1/2 top-[20%] bottom-[20%] border-l border-gray-500 pointer-events-none"></div>
                <div class="absolute top-1/2 left-[20%] right-[20%] border-t border-gray-500 pointer-events-none"></div>
              </div>
              <!-- the FRONTS -->
              <template v-if="side === 'front'">
                <div v-for="(r, i) in rects" :key="'c' + i" class="absolute overflow-hidden cursor-move touch-none" :class="group.includes(i) ? 'ring-2 ring-primary' : 'ring-1 ring-black/10'" :style="boxStyle(r)" :data-testid="'sheet-card-' + i"
                     @pointerdown="startDrag(i, $event)" @pointermove="onDrag" @pointerup="endDrag" @pointercancel="endDrag">
                  <div class="pointer-events-none h-full w-full">
                    <CardPreview v-if="printed[i]" :membership="printed[i]" :template="template" :partner="partner" :overrides="cardOverrides" :contact="contact" display-width="100%" />
                    <div v-else class="flex h-full items-center justify-center bg-muted/40 text-[10px] text-muted-foreground">{{ i + 1 }}</div>
                  </div>
                  <div v-if="showBox" class="absolute inset-0 pointer-events-none border-2 border-red-600 bg-red-500/30" :data-testid="'front-box-' + i">
                    <span class="absolute bottom-0.5 right-0.5 rounded bg-red-700 px-1 text-[10px] leading-4 text-white tabular-nums" dir="ltr">{{ round(r.w) }}×{{ round(r.h) }} cm · x {{ round(r.x) }} · y {{ round(r.y) }}</span>
                  </div>
                  <span class="absolute left-1 top-1 rounded bg-black/60 px-1 text-[10px] leading-4 text-white pointer-events-none">{{ i + 1 }}</span>
                </div>
              </template>
              <!-- the BACKS: the small back picture centred in the (dashed) footprint of its card, exactly behind its front -->
              <template v-else>
                <div v-for="(b, i) in backs" :key="'k' + i" class="absolute cursor-move touch-none" :style="boxStyle(b.outer)" :data-testid="'sheet-back-' + i"
                     @pointerdown="startDrag(i, $event)" @pointermove="onDrag" @pointerup="endDrag" @pointercancel="endDrag">
                  <div class="absolute inset-0 border border-dashed" :class="group.includes(i) ? 'border-primary bg-primary/5' : 'border-sky-500/70 bg-sky-500/5'"></div>
                  <img :src="backSrc" alt="" draggable="false" class="absolute object-fill pointer-events-none ring-1 ring-black/20" :style="{ left: (b.x - b.outer.x) * scale + 'px', top: (b.y - b.outer.y) * scale + 'px', width: b.w * scale + 'px', height: b.h * scale + 'px' }" />
                  <div v-if="showBox" class="absolute pointer-events-none border-2 border-red-600 bg-red-500/30" :style="{ left: (b.x - b.outer.x) * scale + 'px', top: (b.y - b.outer.y) * scale + 'px', width: b.w * scale + 'px', height: b.h * scale + 'px' }" :data-testid="'back-box-' + i">
                    <span class="absolute bottom-0.5 right-0.5 rounded bg-red-700 px-1 text-[10px] leading-4 text-white tabular-nums" dir="ltr">{{ round(b.w) }}×{{ round(b.h) }} cm · x {{ round(b.x) }} · y {{ round(b.y) }}</span>
                  </div>
                  <span class="absolute left-1 top-1 rounded bg-black/60 px-1 text-[10px] leading-4 text-white pointer-events-none">{{ i + 1 }}</span>
                </div>
              </template>
              <!-- the empty CUT FRAME: its own layer above the cards, so it is never clipped when it is bigger than a card -->
              <template v-if="cutFrame">
                <div v-for="(r, i) in rects" :key="'cf' + i" class="absolute pointer-events-none border-2 border-dashed border-blue-600" :style="cutStyle(r)" :data-testid="'cut-frame-' + i"></div>
              </template>
            </div>
          </div>
        </div>

        <!-- Controls -->
        <div class="space-y-4">
          <div class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="sheet-globals">
            <h2 class="text-sm font-semibold">{{ t.sheet || 'Sheet' }}</h2>
            <div class="grid grid-cols-2 gap-3">
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.per_page || 'Cards per sheet' }}</span>
                <select v-model.number="cfg.per_page" :disabled="!!sheetDesign?.locked" :title="sheetDesign?.locked ? 'This sheet is made for this count — it cannot be changed here' : ''" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base" data-testid="g-per-page"><option :value="10">10</option><option :value="8">8</option></select></label>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.top_reserve || 'Top strip (pin) cm' }}</span>
                <input v-model.number="cfg.top_reserve" type="number" step="0.05" min="0.2" max="6" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-top" /></label>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.side_margin || 'Side margin cm' }}</span>
                <input v-model.number="cfg.side_margin" type="number" step="0.05" min="0" max="5" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-side" /></label>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.pin_x || 'Pin mark X cm' }}</span>
                <input :value="round(frontShapes.pin.x)" type="number" step="0.05" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-pin-x" @change="setPinX($event.target.value)" /></label>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.pin_y || 'Pin mark Y cm' }}</span>
                <input v-model.number="cfg.pin_y" type="number" step="0.05" min="0.1" max="5" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-pin" /></label>
            </div>
            <div class="grid grid-cols-2 gap-3" data-testid="sheet-spacing">
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">Space between rows (cm, − less / + more)</span>
                <input v-model.number="cfg.gap_y" type="number" step="0.05" min="-3" max="3" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-gap-y" /></label>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">Space between columns (cm, − less / + more)</span>
                <input v-model.number="cfg.gap_x" type="number" step="0.05" min="-5" max="5" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-gap-x" /></label>
            </div>
            <div class="flex flex-wrap gap-2" data-testid="sheet-stick">
              <button type="button" class="h-9 rounded-md border border-border px-3 text-xs hover:bg-muted cursor-pointer" data-testid="stick-rows" @click="stickRows">Stick the rows together</button>
              <button type="button" class="h-9 rounded-md border border-border px-3 text-xs hover:bg-muted cursor-pointer" data-testid="stick-cols" @click="stickCols">Stick the columns together</button>
            </div>
            <label class="flex items-center gap-2 text-sm min-h-[40px]"><input v-model="cfg.guides" type="checkbox" class="h-5 w-5" /> {{ t.guides || 'Cut lines' }}</label>
            <div v-if="cfg.guides" class="space-y-3" data-testid="sheet-line-style">
              <div class="grid grid-cols-2 gap-1">
                <button type="button" :class="cfg.line_mode === 'long' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground'" class="text-xs px-2 py-1.5 rounded border font-medium cursor-pointer" data-testid="lines-long" @click="cfg.line_mode = 'long'">Lengthwise only</button>
                <button type="button" :class="cfg.line_mode === 'both' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground'" class="text-xs px-2 py-1.5 rounded border font-medium cursor-pointer" data-testid="lines-both" @click="cfg.line_mode = 'both'">Also between the cards</button>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <label class="text-xs space-y-1"><span class="block text-muted-foreground">Line thickness (mm)</span>
                  <input v-model.number="cfg.line_mm" type="number" step="0.05" min="0.05" max="2" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-line-mm" /></label>
                <label class="text-xs space-y-1"><span class="block text-muted-foreground">Line darkness (% — 100 = black)</span>
                  <input v-model.number="cfg.line_dark" type="number" step="5" min="5" max="100" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="g-line-dark" /></label>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-2" data-testid="sheet-arrange">
              <button type="button" class="h-11 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground cursor-pointer" data-testid="align-cards" :title="'Puts every card back exactly in its place in the grid (straight rows and columns, standard size). Only the selected cards when several are selected.'" @click="alignCards">{{ group.length > 1 ? `Align ${group.length} selected cards` : 'Align all cards' }}</button>
              <button type="button" class="h-11 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" data-testid="select-all" @click="selectAll">Select all</button>
              <button type="button" class="h-11 rounded-md border border-border px-3 text-sm hover:bg-muted disabled:opacity-50 cursor-pointer" data-testid="select-none" :disabled="!group.length" @click="clearSelection">Clear</button>
            </div>
            <label class="flex items-center gap-2 text-sm min-h-[40px]"><input v-model="showBox" type="checkbox" class="h-5 w-5" data-testid="show-box" /> Show a red see-through box on every card: its size and place on the sheet (front and back)</label>
            <label class="flex items-center gap-2 text-sm min-h-[40px]"><input v-model="cutFrame" type="checkbox" class="h-5 w-5" data-testid="cut-frame" /> Show an empty cut frame on every card (the size of your cutter)</label>
            <div v-if="cutFrame" class="flex flex-wrap items-end gap-2" data-testid="cut-frame-size">
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">Frame width cm</span>
                <input v-model.number="cutW" type="number" step="0.05" min="0.5" class="h-11 w-28 rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="cut-w" /></label>
              <span class="pb-3 text-muted-foreground">×</span>
              <label class="text-xs space-y-1"><span class="block text-muted-foreground">Frame height cm</span>
                <input v-model.number="cutH" type="number" step="0.05" min="0.5" class="h-11 w-28 rounded-md border border-border bg-background px-2 text-base tabular-nums" data-testid="cut-h" /></label>
              <p class="w-full text-xs text-muted-foreground">The frame is centred on each card and follows it when you move it. Screen only: it is not in the PDF. The size is remembered.</p>
            </div>
            <label class="flex items-center gap-2 text-sm min-h-[40px]"><input v-model="multi" type="checkbox" class="h-5 w-5" data-testid="multi-select" /> Select several cards: tap each one (or hold Ctrl / Shift and click). Selected cards move together.</label>
            <label class="flex items-center gap-2 text-sm min-h-[40px]"><input v-model="moveAll" type="checkbox" class="h-5 w-5" data-testid="move-all" /> {{ t.move_all || 'Drag / nudge moves ALL cards together' }}</label>
          </div>

          <!-- Cut lines: typed positions -->
          <div v-if="cfg.guides" class="rounded-xl border border-border bg-card p-3 space-y-2" data-testid="sheet-lines">
            <h2 class="text-sm font-semibold">{{ t.lines || 'Cut lines (cm)' }}</h2>
            <div class="grid grid-cols-2 gap-2">
              <label v-for="(y, i) in frontShapes.hLines" :key="'hl' + i" class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.line_h || 'Row line' }} {{ i + 1 }} · Y</span>
                <input :value="round(y)" type="number" step="0.05" class="h-10 w-full rounded-md border border-border bg-background px-2 tabular-nums" :data-testid="'lf-h-' + i" @change="setLine('h', i, $event.target.value)" /></label>
              <label v-for="(x, i) in frontShapes.vLines" :key="'vl' + i" class="text-xs space-y-1"><span class="block text-muted-foreground">{{ t.line_v || 'Column line' }} {{ i + 1 }} · X</span>
                <input :value="round(x)" type="number" step="0.05" class="h-10 w-full rounded-md border border-border bg-background px-2 tabular-nums" :data-testid="'lf-v-' + i" @change="setLine('v', i, $event.target.value)" /></label>
            </div>
          </div>

          <!-- Selected card: nudge -->
          <div v-if="selected !== null" class="rounded-xl border border-border bg-card p-3 space-y-2" data-testid="sheet-selected">
            <div class="text-sm font-semibold">{{ group.length > 1 ? `${group.length} cards selected (they move together)` : `${t.card || "Card"} ${selected + 1}` }}<span v-if="printed[selected]" class="ms-2 text-xs text-muted-foreground tabular-nums" dir="ltr">{{ printed[selected].membership_number }}</span></div>
            <div class="grid grid-cols-3 gap-2 w-40">
              <span></span><button type="button" class="h-11 rounded-md border border-border" @click="nudge(0, -STEP)">↑</button><span></span>
              <button type="button" class="h-11 rounded-md border border-border" @click="nudge(-STEP, 0)">←</button>
              <button type="button" class="h-11 rounded-md border border-border text-xs" @click="resetCard(selected)">{{ t.reset_short || 'reset' }}</button>
              <button type="button" class="h-11 rounded-md border border-border" @click="nudge(STEP, 0)">→</button>
              <span></span><button type="button" class="h-11 rounded-md border border-border" @click="nudge(0, STEP)">↓</button><span></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Every card: position and size, in cm -->
      <div class="rounded-xl border border-border bg-card overflow-x-auto" data-testid="sheet-table">
        <table class="w-full text-sm">
          <thead class="bg-muted/40">
            <tr>
              <th class="px-3 py-2 text-left font-medium">#</th>
              <th class="px-3 py-2 text-left font-medium">{{ t.number || 'Number' }}</th>
              <th class="px-3 py-2 text-left font-medium">X (cm)</th>
              <th class="px-3 py-2 text-left font-medium">Y (cm)</th>
              <th class="px-3 py-2 text-left font-medium">{{ t.width || 'Width' }} (cm)</th>
              <th class="px-3 py-2 text-left font-medium">{{ t.height || 'Height' }} (cm)</th>
              <th class="px-3 py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(r, i) in rects" :key="'row' + i" class="border-t border-border" :class="group.includes(i) ? 'bg-primary/5' : ''" @click="pickRow(i, $event)">
              <td class="px-3 py-1.5 tabular-nums">{{ i + 1 }}</td>
              <td class="px-3 py-1.5 font-mono text-xs" dir="ltr">{{ printed[i]?.membership_number || '—' }}</td>
              <td v-for="f in FIELDS" :key="f" class="px-2 py-1">
                <input :value="round(r[f])" type="number" step="0.05" class="h-10 w-24 rounded-md border border-border bg-background px-2 tabular-nums" :data-testid="'f-' + f + '-' + i" @change="setField(i, f, $event.target.value)" @focus="selected = i; group = [i]" />
              </td>
              <td class="px-2 py-1"><button type="button" class="text-xs underline" @click.stop="resetCard(i)">{{ t.reset_short || 'reset' }}</button></td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="error" class="panel-danger p-2 text-sm">{{ error }}</p>
    </div>
    <div v-if="exportPreview" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-3" data-testid="sheet-export-preview" @click.self="closeExportPreview">
      <div class="w-full max-w-4xl max-h-[95vh] flex flex-col rounded-xl bg-card text-card-foreground shadow-xl">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-border">
          <h2 class="text-sm font-semibold truncate">Test PDF · {{ exportPreview.name }}</h2>
          <button type="button" class="text-muted-foreground hover:text-foreground" @click="closeExportPreview">✕</button>
        </div>
        <div class="px-4 pt-3 space-y-2 text-xs">
          <p class="text-muted-foreground" data-testid="sheet-export-note">
            <template v-if="exportPreview.reused">Nothing has changed since this file was made{{ exportPreview.created_at ? ` (${exportPreview.created_at.replace('T', ' ').slice(0, 16)})` : '' }}, so it is shown again and no new PDF was built. Change the layout, the design or a number and press Export again to make a new one.</template>
            <template v-else>Built from the layout on this screen, saved or not. A copy is kept on the server, in a private folder. Nothing is downloaded until you press Download.</template>
          </p>
          <div class="grid gap-1 sm:grid-cols-[6rem_1fr]">
            <span class="text-muted-foreground">Folder</span>
            <code class="break-all font-mono" dir="ltr" data-testid="sheet-export-folder">{{ exportPreview.folder }}</code>
            <span class="text-muted-foreground">File name</span>
            <code class="break-all font-mono" dir="ltr" data-testid="sheet-export-name">{{ exportPreview.name }}</code>
            <span class="text-muted-foreground">Full path</span>
            <code class="break-all font-mono" dir="ltr" data-testid="sheet-export-path">{{ exportPreview.path }}</code>
          </div>
        </div>
        <div class="flex-1 min-h-0 p-3">
          <iframe :src="exportPreview.url" title="Test PDF preview" class="w-full h-[60vh] rounded-md border border-border bg-white"></iframe>
        </div>
        <div class="flex justify-end gap-2 px-4 py-3 border-t border-border">
          <button type="button" class="h-9 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="closeExportPreview">Close</button>
          <button type="button" data-testid="sheet-export-download" class="h-9 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 cursor-pointer" @click="downloadExportPreview">Download {{ exportPreview.name }}</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { AppLayout } from '@/Pages/Admin/Layout/Layout.js';
import CardPreview from './_components/CardPreview.vue';
import { cardPrintedNumber, loadImage } from './_components/cardRenderer.js';
import { PAGE_W, PAGE_H, normalizeSheet, sheetLayout, slotRect, backRect, guideShapes } from './_components/sheetGeometry.js';
import { buildBackPdf } from './_components/PdfBuilder.js';
import { useNotification } from '@/composables/useNotification';

const props = defineProps({
  card: { type: Object, required: true },
  partner: { type: Object, default: null },
  cardTemplate: { type: Object, default: null },
  cardPrint: { type: Object, default: () => ({ width: 8.5, height: 5.5, back_width: 8, back_height: 5, sheet: {} }) },
  canSave: { type: Boolean, default: false },
  cutFrame: { type: Object, default: () => ({ on: false, width: 9.5, height: 6.5 }) }, // remembered on the server
  sheetTemplates: { type: Array, default: () => [] },
  /** Set when a named sheet design (Sheets page) is being edited instead of a batch's layout: { id, name }. */
  sheetDesign: { type: Object, default: null },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin?.sheet_editor || {});

const pageW = PAGE_W;
const pageH = PAGE_H;
const STEP = 0.05; // dragging and nudging snap to half a millimetre
const FIELDS = ['x', 'y', 'w', 'h'];
const SIZES = [{ key: 'front', w: 'width', h: 'height' }, { key: 'back', w: 'back_width', h: 'back_height' }];

// ---- the layout being edited (a copy of what is saved) -----------------------------------------------------------
const SLOTS = 12;
const padArr = (arr, n) => Array.from({ length: n }, (_, i) => Number(arr?.[i]) || 0);
const fromSaved = (sheet) => {
  const n = normalizeSheet(sheet);
  const cards = Array.from({ length: SLOTS }, (_, i) => ({ dx: 0, dy: 0, w: null, h: null, ...(n.cards[i] || {}) }));
  return { top_reserve: n.top_reserve, side_margin: n.side_margin, pin_y: n.pin_y, pin_dx: n.pin_dx, gap_x: n.gap_x, gap_y: n.gap_y, line_mode: n.line_mode, line_mm: n.line_mm, line_dark: n.line_dark, guides: n.guides, per_page: n.per_page, h_lines: padArr(n.h_lines, 12), v_lines: padArr(n.v_lines, 4), cards };
};
const printFrom = (p) => { const width = Number(p?.width) || 8.5; const height = Number(p?.height) || 5.5; return { width, height, back_width: width, back_height: height }; }; // the back is always the front's size
const cfg = reactive(fromSaved(props.cardPrint.sheet));
const print = reactive(printFrom(props.cardPrint)); // the card sizes — the FIRST thing on the page
watch(() => [print.width, print.height], ([w, h]) => { print.back_width = w; print.back_height = h; }); // back = front, always
const snapshot = () => ({ top_reserve: cfg.top_reserve, side_margin: cfg.side_margin, pin_y: cfg.pin_y, pin_dx: cfg.pin_dx, gap_x: cfg.gap_x, gap_y: cfg.gap_y, line_mode: cfg.line_mode, line_mm: cfg.line_mm, line_dark: cfg.line_dark, guides: cfg.guides, per_page: cfg.per_page, h_lines: [...cfg.h_lines], v_lines: [...cfg.v_lines], cards: cfg.cards.map((c) => ({ dx: c.dx, dy: c.dy, w: c.w, h: c.h })) });
const payload = () => ({ ...normalizeSheet(snapshot()), print: { ...print } });
const saved = ref(JSON.stringify({ ...normalizeSheet(snapshot()), print: { ...print } }));
const designName = ref(props.sheetDesign?.name || '');
const savedName = ref(props.sheetDesign?.name || '');
const dirty = computed(() => JSON.stringify(payload()) !== saved.value || (!!props.sheetDesign && designName.value !== savedName.value));

// The same maths the PDF uses (sheetGeometry.js): what you see here is what prints.
const printNow = () => ({ ...props.cardPrint, ...print });

// ---- test export: the PDF exactly as the batch would print it, using the layout on screen (saved or not) -------------
const exporting = ref(false); // false, or the mode being built ('both' | 'mirrorcards')
const exportProgress = ref(0);
async function exportTest(mode = 'both') {
  if (exporting.value || !printed.value.length) return;
  exporting.value = mode;
  exportProgress.value = 0;
  try {
    // Everything the PDF is drawn from. If it matches the last export, that file is shown again and no PDF is built.
    // `geometry` changes when the drawing rules change, so an export made by an older build is never shown again.
    const inputs = JSON.stringify({
      geometry: 2,
      mode,
      layout: payload(),
      print: printNow(),
      template: props.cardTemplate,
      partner: partner.value?.image ?? null,
      overrides: cardOverrides.value,
      contact: contact.value,
      numbers: printed.value.map((m) => m.membership_number),
    });
    const { data: check } = await window.axios.post(route('admin.membership-card-patches.sheet-exports.check', props.card.id), { inputs });
    if (check.matched) {
      exportPreview.value = check.export;
      return;
    }

    const blob = await buildBackPdf(
      printed.value,
      partner.value,
      props.cardTemplate,
      { ...printNow(), sheet: snapshot() },
      mode,
      (p) => { exportProgress.value = Math.round(p * 100); },
      () => cardOverrides.value,
      contact.value,
    );
    const fd = new FormData();
    fd.append('inputs', inputs);
    fd.append('pdf', new File([blob], 'sheet-test.pdf', { type: 'application/pdf' }));
    const { data } = await window.axios.post(route('admin.membership-card-patches.sheet-exports.store', props.card.id), fd);
    exportPreview.value = data.export;
  } catch (e) {
    useNotification().error(e?.response?.data?.message || e?.message || 'Could not build the test PDF');
  } finally {
    exporting.value = false;
  }
}

// The server copy: { name, folder, path, url, download_url }. Closing the popup keeps the file on the server.
const exportPreview = ref(null);
function closeExportPreview() {
  exportPreview.value = null;
}
function downloadExportPreview() {
  const p = exportPreview.value;
  if (!p) return;
  window.location.href = p.download_url;
}
const L = computed(() => sheetLayout({ ...printNow(), sheet: snapshot() }));
const rects = computed(() => Array.from({ length: L.value.perPage }, (_, i) => slotRect(L.value, i, false)));
// The back of each card, exactly as the PDF places it (sheetGeometry.backRect): the small back centred in its card's mirrored footprint.
const backs = computed(() => Array.from({ length: L.value.perPage }, (_, i) => backRect(L.value, i, printNow())));
const backSrc = computed(() => props.cardTemplate?.back_url || '/images/cards/card-backside.png');
const shapes = computed(() => guideShapes(L.value, side.value === 'back')); // what is drawn on the side on screen
const frontShapes = computed(() => guideShapes(L.value, false)); // the typed fields always speak "front"
const baseLayout = computed(() => sheetLayout({ ...printNow(), sheet: { ...snapshot(), cards: [], h_lines: [], v_lines: [], pin_dx: 0 } }));
const baseShapes = computed(() => guideShapes(baseLayout.value, false));
// How a cut line looks on screen: the same thickness (mm) and darkness (%) the PDF prints with.
const lineCss = (edge) => ({ [edge === 'top' ? 'borderTop' : 'borderLeft']: `${Math.max(1, (cfg.line_mm / 10) * scale.value)}px solid rgb(${L.value.lineGray}, ${L.value.lineGray}, ${L.value.lineGray})` });
// "Stick together": no space left between the cards of the rows / of the columns (cut lines keep running between them).
const stickRows = () => { cfg.gap_y = -round(baseLayout.value.cellH - baseLayout.value.h + cfg.gap_y * 0); };
const stickCols = () => { cfg.gap_x = -round(PAGE_W - 2 * cfg.side_margin - 2 * L.value.w); };
const baseRect = (i) => slotRect(baseLayout.value, i, false); // where the grid itself would put a card

// ---- the card sizes against the real artwork's proportions ---------------------------------------------------------
const aspect = reactive({ front: null, back: null });
const ratioNow = (s) => print[s.w] / print[s.h];
const stretchLabel = (s) => {
  const k = ratioNow(s) / aspect[s.key].ratio - 1;
  return Math.abs(k) <= 0.01 ? 'proportions match' : `${k > 0 ? 'wider' : 'taller'} than the artwork by ${(Math.abs(k) * 100).toFixed(1)}%`;
};
function matchHeight(s) { if (aspect[s.key]) print[s.h] = Math.round((print[s.w] / aspect[s.key].ratio) * 100) / 100; }
async function measureArtwork() {
  for (const [key, url] of [['front', props.cardTemplate?.card_empty_url], ['back', backSrc.value]]) {
    try {
      const img = url ? await loadImage(url) : null;
      if (img && img.naturalWidth > 0) aspect[key] = { w: img.naturalWidth, h: img.naturalHeight, ratio: img.naturalWidth / img.naturalHeight };
    } catch (e) { /* the hint just stays blank */ }
  }
}

// ---- the cards' real design (stable objects: handed to CardPreview, which repaints when their CONTENT changes) ------
const template = computed(() => props.cardTemplate);
const partner = computed(() => (props.card.partner_logo_url ? { ...(props.partner || {}), image: props.card.partner_logo_url } : props.partner));
const cardOverrides = computed(() => props.card.layout_overrides || null);
const contact = computed(() => props.card.layout_overrides?.contact_text ?? null);
const printed = computed(() => props.card.memberships.map((m) => ({
  ...m,
  membership_number: cardPrintedNumber(m.membership_number, { displayPrefix: props.card.display_prefix, groups: props.card.display_groups }),
  stored_number: m.membership_number,
})));

// ---- the stage: pixels per cm follow the width available -------------------------------------------------------
const stage = ref(null);
const PX_PER_CM = 96 / 2.54; // a CSS inch is 96 px, so this is real size on a normal screen
const ZOOMS = [{ k: 'fit', l: 'Fit' }];
// Always "Fit": the whole A4 is squeezed into the column.
const zoom = ref('fit');
const fitScale = ref(24);
// px per cm: "fit" squeezes the whole A4 into the column; the others show the sheet at that multiple of real size (scroll to move around)
const scale = computed(() => (zoom.value === 'fit' ? fitScale.value : zoom.value * PX_PER_CM));
const zoomLabel = computed(() => (zoom.value === 'fit' ? `fit to the screen (${(fitScale.value / PX_PER_CM * 100).toFixed(0)}% of real size)` : `${Math.round(zoom.value * 100)}% of real size`));
let ro = null;
const fit = () => {
  const w = stage.value?.clientWidth || 0;
  if (w > 0) fitScale.value = Math.min(w / PAGE_W, 40);
};
onMounted(() => {
  fit();
  if (typeof ResizeObserver !== 'undefined' && stage.value) { ro = new ResizeObserver(fit); ro.observe(stage.value); }
  measureArtwork();
});
onBeforeUnmount(() => ro && ro.disconnect());
const boxStyle = (r) => ({ left: r.x * scale.value + 'px', top: r.y * scale.value + 'px', width: r.w * scale.value + 'px', height: r.h * scale.value + 'px' });

// ---- editing -------------------------------------------------------------------------------------------------------
const selected = ref(null);
const group = ref([]); // every selected card (indexes); they are dragged and nudged together
const cutFrame = ref(!!props.cutFrame.on); // empty dashed frame = the cutter's size, centred on every card (screen only; remembered)
const cutW = ref(Number(props.cutFrame.width) || 9.5);
const cutH = ref(Number(props.cutFrame.height) || 6.5);
let cutTimer = null;
watch([cutFrame, cutW, cutH], () => {
  if (!props.canSave) return;
  clearTimeout(cutTimer);
  cutTimer = setTimeout(() => {
    if (!(Number(cutW.value) >= 0.5) || !(Number(cutH.value) >= 0.5)) return;
    router.post(props.sheetDesign ? route('admin.card-sheets.cut-frame') : route('admin.membership-card-patches.sheet.cut-frame', props.card.id), { on: cutFrame.value, width: Number(cutW.value), height: Number(cutH.value) }, { preserveScroll: true, preserveState: true, only: ['cutFrame'] });
  }, 600);
});
const cutStyle = (r) => {
  const w = Math.max(0.5, Number(cutW.value) || 0.5), h = Math.max(0.5, Number(cutH.value) || 0.5);
  return { left: (r.x + (r.w - w) / 2) * scale.value + 'px', top: (r.y + (r.h - h) / 2) * scale.value + 'px', width: w * scale.value + 'px', height: h * scale.value + 'px' };
};
const showBox = ref(true); // red see-through box over every card with its size and place
const multi = ref(false); // tap-to-add mode, for touch screens where there is no Ctrl key
const moveAll = ref(false);
const clearSelection = () => { selected.value = null; group.value = []; };
const selectAll = () => { group.value = cfg.cards.map((_, k) => k).slice(0, L.value.perPage); selected.value = group.value[0] ?? null; };
function pickRow(i, e) {
  if (multi.value || e.ctrlKey || e.metaKey || e.shiftKey) toggleInGroup(i);
  else { selected.value = i; group.value = [i]; }
}
function toggleInGroup(i) {
  if (group.value.includes(i)) { group.value = group.value.filter((k) => k !== i); if (selected.value === i) selected.value = group.value.at(-1) ?? null; }
  else { group.value = [...group.value, i]; selected.value = i; }
}
// Who moves when card i is moved: everyone (checkbox), else the selected group when i is in it, else just i.
const movers = (i) => (moveAll.value ? cfg.cards.map((_, k) => k) : group.value.length > 1 && group.value.includes(i) ? group.value : [i]);
// Puts the cards back on the grid: straight rows and columns, standard size. Several selected = only those.
function alignCards() {
  const list = group.value.length > 1 ? group.value : cfg.cards.map((_, k) => k);
  list.forEach((k) => resetCard(k));
}
const side = ref('front'); // which side of the sheet is on screen
// On the back the sheet is turned over, so dragging something to the right moves it to the LEFT in front terms.
const dirSign = () => (side.value === 'back' ? -1 : 1);
const round = (v) => Math.round(v * 100) / 100;
const snap = (v) => Math.round(v / STEP) * STEP;

let drag = null;
function startDrag(i, e) {
  if (multi.value || e.ctrlKey || e.metaKey || e.shiftKey) { toggleInGroup(i); return; }
  if (!group.value.includes(i)) group.value = [i];
  selected.value = i;
  drag = { i, sx: e.clientX, sy: e.clientY, base: cfg.cards.map((c) => ({ dx: c.dx, dy: c.dy })) };
  e.currentTarget.setPointerCapture?.(e.pointerId);
}
function onDrag(e) {
  if (!drag) return;
  const ddx = snap(((e.clientX - drag.sx) / scale.value) * dirSign());
  const ddy = snap((e.clientY - drag.sy) / scale.value);
  const targets = movers(drag.i);
  targets.forEach((k) => { cfg.cards[k].dx = round(drag.base[k].dx + ddx); cfg.cards[k].dy = round(drag.base[k].dy + ddy); });
}
function endDrag(e) {
  if (drag) e.currentTarget.releasePointerCapture?.(e.pointerId);
  drag = null;
}
function nudge(dx, dy) {
  if (selected.value === null) return;
  dx *= dirSign();
  const targets = movers(selected.value);
  targets.forEach((k) => { cfg.cards[k].dx = round(cfg.cards[k].dx + dx); cfg.cards[k].dy = round(cfg.cards[k].dy + dy); });
}
// A typed X / Y / width / height for one card. X and Y are absolute on the sheet; they are kept as an offset from the grid's own spot.
function setField(i, f, raw) {
  const v = Number(raw);
  if (!Number.isFinite(v)) return;
  const c = cfg.cards[i];
  const b = baseRect(i);
  if (f === 'x') c.dx = round(v - b.x);
  else if (f === 'y') c.dy = round(v - b.y);
  else if (f === 'w') c.w = v > 0 ? round(v) : null;
  else if (f === 'h') c.h = v > 0 ? round(v) : null;
}
function resetCard(i) { Object.assign(cfg.cards[i], { dx: 0, dy: 0, w: null, h: null }); }

// Cut lines and the pin mark: dragged on the sheet or typed. Stored as offsets from where the grid puts them.
let lineDrag = null;
function startLine(kind, i, e) {
  lineDrag = { kind, i, sx: e.clientX, sy: e.clientY, base: kind === 'h' ? cfg.h_lines[i] : cfg.v_lines[i] };
  e.currentTarget.setPointerCapture?.(e.pointerId);
}
function onLine(e) {
  if (!lineDrag) return;
  if (lineDrag.kind === 'h') cfg.h_lines[lineDrag.i] = round(lineDrag.base + snap((e.clientY - lineDrag.sy) / scale.value));
  else cfg.v_lines[lineDrag.i] = round(lineDrag.base + snap(((e.clientX - lineDrag.sx) / scale.value) * dirSign()));
}
function endLine(e) {
  if (lineDrag) e.currentTarget.releasePointerCapture?.(e.pointerId);
  lineDrag = null;
}
function setLine(kind, i, raw) {
  const v = Number(raw);
  if (!Number.isFinite(v)) return;
  if (kind === 'h') cfg.h_lines[i] = round(v - baseShapes.value.hLines[i]);
  else cfg.v_lines[i] = round(v - baseShapes.value.vLines[i]);
}
let pinDrag = null;
function startPin(e) {
  pinDrag = { sx: e.clientX, sy: e.clientY, dx: cfg.pin_dx, y: cfg.pin_y };
  e.currentTarget.setPointerCapture?.(e.pointerId);
}
function onPin(e) {
  if (!pinDrag) return;
  cfg.pin_dx = round(pinDrag.dx + snap(((e.clientX - pinDrag.sx) / scale.value) * dirSign()));
  cfg.pin_y = round(Math.max(0.1, pinDrag.y + snap((e.clientY - pinDrag.sy) / scale.value)));
}
function endPin(e) {
  if (pinDrag) e.currentTarget.releasePointerCapture?.(e.pointerId);
  pinDrag = null;
}
function setPinX(raw) {
  const v = Number(raw);
  if (Number.isFinite(v)) cfg.pin_dx = round(v - PAGE_W / 2);
}

function resetAll() {
  const d = fromSaved({});
  Object.assign(cfg, d); // the sheet back to the standard layout; the card SIZES are yours to keep
}

// ---- saving: ONE button keeps the card sizes, the position and size of every card, the lines and the pin ------------
const saving = ref(false);
const error = ref('');
function save() {
  if (saving.value) return;
  saving.value = true;
  error.value = '';
  const body = payload();
  const snap = JSON.stringify(body);
  const nameNow = designName.value;
  if (props.sheetDesign) body.name = nameNow;
  const send = props.sheetDesign ? (o) => router.put(route('admin.card-sheets.update', props.sheetDesign.id), body, o) : (o) => router.post(route('admin.membership-card-patches.sheet.save', props.card.id), body, o);
  send({
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { saved.value = snap; savedName.value = nameNow; useNotification().success('Sheet layout saved'); },
    onError: (e) => { error.value = Object.values(e)[0] || 'Could not save.'; useNotification().error('Could not save the layout'); },
    onFinish: () => { saving.value = false; },
  });
}
// ---- named templates -------------------------------------------------------------------------------------------------
const pickedTemplate = ref('');
const templateName = ref('');
const savingTemplate = ref(false);
function loadTemplate() {
  const tpl = props.sheetTemplates.find((x) => x.id === pickedTemplate.value);
  if (!tpl) return;
  Object.assign(cfg, fromSaved(tpl.layout));
  if (tpl.layout?.print) Object.assign(print, printFrom({ ...print, ...tpl.layout.print }));
  useNotification().success('Template loaded — press Save layout to use it');
}
function saveTemplate() {
  if (savingTemplate.value || !templateName.value.trim()) return;
  savingTemplate.value = true;
  router.post(route('admin.membership-card-patches.sheet.templates.store', props.card.id), { name: templateName.value.trim(), ...payload() }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { templateName.value = ''; useNotification().success('Template saved'); },
    onError: (e) => { useNotification().error(Object.values(e)[0] || 'Could not save the template'); },
    onFinish: () => { savingTemplate.value = false; },
  });
}
function deleteTemplate() {
  const tpl = props.sheetTemplates.find((x) => x.id === pickedTemplate.value);
  if (!tpl || !window.confirm(`Delete the template "${tpl.name}"?`)) return;
  router.delete(route('admin.membership-card-patches.sheet.templates.destroy', [props.card.id, tpl.id]), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { pickedTemplate.value = ''; useNotification().success('Template deleted'); },
  });
}
</script>

<style scoped>
/* A card is drawn to FILL its box, exactly as the PDF stretches the picture to the card's width × height. */
:deep(.ash-card-host) {
  height: 100%;
  max-width: none;
  border-radius: 0;
  box-shadow: none;
  aspect-ratio: auto !important;
}
</style>
