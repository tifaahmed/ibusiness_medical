// A membership number is typed as digits only: dashes, spaces, "+" and letters never enter the box
// (Arabic digits become 0-9). Re-fires `input` so v-model takes the cleaned value.
export const cleanCardNumber = (value) => String(value ?? '')
  .replace(/[\u0660-\u0669]/g, (d) => String(d.charCodeAt(0) - 0x0660))
  .replace(/[\u06F0-\u06F9]/g, (d) => String(d.charCodeAt(0) - 0x06f0))
  .replace(/[^0-9]/g, '');

export const cardNumber = {
  mounted(el) {
    const input = el.matches('input') ? el : el.querySelector('input');
    if (!input) return;
    input.setAttribute('inputmode', 'numeric');
    input.addEventListener('input', (event) => {
      if (event.isComposing) return;
      const clean = cleanCardNumber(input.value);
      if (clean === input.value) return;
      input.value = clean;
      input.dispatchEvent(new Event('input', { bubbles: true }));
    });
  },
};
