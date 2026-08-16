/**
 * PanelShop product variation picker.
 */
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(bootVariationPickers, 0);
});

window.addEventListener('load', () => {
  bootVariationPickers();
});

function bootVariationPickers() {
  document.querySelectorAll('.panelshop-product-variations').forEach((root) => {
    if (root.dataset.psVariationInit === '1') return;
    const groupId = root.dataset.psProductGroup;
    const data = PanelShop.getProductContext(groupId)?.variationData;
    if (!data?.attributes?.length) return;
    initVariationPicker(root);
  });
}

function initVariationPicker(root) {
  if (root.dataset.psVariationInit === '1') return;
  root.dataset.psVariationInit = '1';

  const groupId = root.dataset.psProductGroup;
  const data = PanelShop.getProductContext(groupId)?.variationData;

  if (!data?.attributes?.length) return;

  const selected = {};

  function variationAttrKey(name) {
    return name.startsWith('attribute_') ? name : `attribute_${name}`;
  }

  function findCompleteVariation(sel) {
    return PanelShopVariations.findCompleteMatch(data.variations, sel, data.attributes);
  }

  function isOptionAvailable(partialSelection) {
    return PanelShopVariations.hasAvailableVariation(data.variations, partialSelection);
  }

  function isSelectionComplete() {
    return data.attributes.every((attr) => Boolean(selected[attr.name]));
  }

  function autoSelectSingleOptions() {
    data.attributes.forEach((attr) => {
      if (selected[attr.name] || attr.options.length !== 1) return;
      const opt = attr.options[0];
      const test = { ...selected, [attr.name]: opt.value };
      if (isOptionAvailable(test)) {
        selected[attr.name] = opt.value;
      }
    });
  }

  function resetOptionButtons() {
    root.querySelectorAll('[data-value]').forEach((btn) => {
      btn.classList.remove('is-selected', 'is-preview', 'is-unavailable');
      btn.removeAttribute('aria-pressed');
      btn.disabled = false;
    });
  }

  function updateAvailability() {
    data.attributes.forEach((attr) => {
      const groupEl = root.querySelector(`[data-attribute="${CSS.escape(attr.name)}"]`);
      if (!groupEl) return;

      attr.options.forEach((opt) => {
        const test = { ...selected, [attr.name]: opt.value };
        const btn = groupEl.querySelector(`[data-value="${CSS.escape(opt.value)}"]`);
        const available = isOptionAvailable(test);
        if (btn) {
          btn.classList.toggle('is-unavailable', !available);
          btn.disabled = !available;
        }
      });
    });
  }

  function updateHeadings() {
    data.attributes.forEach((attr) => {
      const groupEl = root.querySelector(`[data-attribute="${CSS.escape(attr.name)}"]`);
      if (!groupEl) return;
      const val = selected[attr.name];
      const opt = val ? attr.options.find((o) => o.value === val) : null;
      const textEl = groupEl.querySelector('.ps-variation-selected-text');
      const dotEl = groupEl.querySelector('.ps-variation-selected-dot');

      if (textEl) {
        if (opt) {
          textEl.textContent = opt.label;
        } else if (attr.options.length > 1) {
          textEl.textContent = 'انتخاب کنید';
        } else {
          textEl.textContent = '—';
        }
      }

      if (dotEl && opt && attr.type === 'color') {
        const btn = groupEl.querySelector(`[data-value="${CSS.escape(val)}"]`);
        dotEl.style.backgroundColor = btn?.dataset?.hex || opt.hex || '#94a3b8';
        dotEl.hidden = false;
      } else if (dotEl) {
        dotEl.hidden = true;
      }
    });
  }

  function buildPriceFromVariation(variation) {
    if (!variation) {
      return PanelShop.resolveProductPrice(null, groupId);
    }
    const regular = Number(variation.regular_price) || 0;
    const sale = Number(variation.price) || 0;
    const onSale = regular > sale && sale > 0;
    return {
      regular,
      sale,
      on_sale: onSale,
      discount: onSale ? Math.round(((regular - sale) / regular) * 100) : 0,
    };
  }

  function dispatchChange(variation) {
    document.dispatchEvent(
      new CustomEvent('panelshop:variation-change', {
        detail: {
          productGroup: groupId,
          variationId: variation?.variation_id || 0,
          selected: { ...selected },
          price: buildPriceFromVariation(variation),
          image: variation?.image || '',
          inStock: variation?.is_in_stock ?? false,
          stockQty:
            variation?.max_qty !== '' && variation?.max_qty != null
              ? parseInt(variation.max_qty, 10)
              : null,
        },
      })
    );
  }

  function reflectSelectionUI() {
    data.attributes.forEach((attr) => {
      const groupEl = root.querySelector(`[data-attribute="${CSS.escape(attr.name)}"]`);
      if (!groupEl) return;
      const val = selected[attr.name];

      groupEl.querySelectorAll('[data-value]').forEach((btn) => {
        const isSel = Boolean(val && btn.dataset.value === val);
        btn.classList.toggle('is-selected', isSel);
        btn.classList.remove('is-preview');
        btn.setAttribute('aria-pressed', isSel ? 'true' : 'false');
      });
    });
    updateHeadings();
    updateAvailability();
  }

  function setSelected(attrName, value) {
    selected[attrName] = value;
    reflectSelectionUI();

    if (isSelectionComplete()) {
      dispatchChange(findCompleteVariation(selected));
    } else {
      dispatchChange(null);
    }
  }

  root.querySelectorAll('.ps-variation-group').forEach((groupEl) => {
    const attrName = groupEl.dataset.attribute;
    groupEl.querySelectorAll('[data-value]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (btn.classList.contains('is-unavailable') || btn.disabled) return;
        setSelected(attrName, btn.dataset.value);
        btn.blur();
      });
    });
  });

  resetOptionButtons();
  autoSelectSingleOptions();
  reflectSelectionUI();

  if (isSelectionComplete()) {
    dispatchChange(findCompleteVariation(selected));
  } else {
    dispatchChange(null);
  }
}

const PanelShopVariations = {
  variationAttrKey(name) {
    return name.startsWith('attribute_') ? name : `attribute_${name}`;
  },

  matchesPartialSelection(variation, selected) {
    if (!variation?.attributes || !selected) return false;

    for (const [attrName, value] of Object.entries(selected)) {
      const key = this.variationAttrKey(attrName);
      const actual = variation.attributes[key];
      if (actual && actual !== value) {
        return false;
      }
    }

    return true;
  },

  hasAvailableVariation(variations, selected) {
    if (!variations?.length || !selected || !Object.keys(selected).length) {
      return false;
    }

    return variations.some(
      (variation) => variation.is_in_stock && this.matchesPartialSelection(variation, selected)
    );
  },

  findCompleteMatch(variations, selected, attributes) {
    if (!variations?.length || !attributes?.length || !selected) return null;

    for (const attr of attributes) {
      if (!selected[attr.name]) return null;
    }

    for (const variation of variations) {
      if (!this.matchesPartialSelection(variation, selected)) continue;

      let complete = true;
      for (const attr of attributes) {
        const key = this.variationAttrKey(attr.name);
        const expected = selected[attr.name];
        const actual = variation.attributes?.[key];
        if (!actual || actual !== expected) {
          complete = false;
          break;
        }
      }

      if (complete) return variation;
    }

    return null;
  },
};
