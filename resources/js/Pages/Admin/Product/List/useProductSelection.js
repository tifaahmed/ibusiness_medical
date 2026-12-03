import { ref } from 'vue';

// Module level on purpose: the ticks survive paging and filtering the list.
const selecting = ref(false);
const selectedIds = ref([]);
let lastClicked = null;

export function useProductSelection() {
    const setMany = (ids, on) => {
        const set = new Set(selectedIds.value);
        ids.forEach((id) => (on ? set.add(id) : set.delete(id)));
        selectedIds.value = [...set];
    };

    // Shift + click ticks everything between the last row clicked and this one.
    const toggleRow = (id, pageIds, shift = false) => {
        const on = !selectedIds.value.includes(id);
        const from = pageIds.indexOf(lastClicked);
        const to = pageIds.indexOf(id);
        const ids = shift && from !== -1 ? pageIds.slice(Math.min(from, to), Math.max(from, to) + 1) : [id];
        setMany(ids, on);
        lastClicked = id;
    };

    const clear = () => {
        selectedIds.value = [];
        lastClicked = null;
    };

    const toggleMode = () => {
        selecting.value = !selecting.value;
        if (!selecting.value) clear();
    };

    return { selecting, selectedIds, setMany, toggleRow, clear, toggleMode };
}
