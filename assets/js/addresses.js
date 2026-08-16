/**
 * PanelShop — shared address CRUD (dashboard + checkout)
 */
(function () {
  const ICON_EDIT = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';
  const ICON_DELETE = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>';

  function getProvinces() {
    return window.panelshopDashboard?.provinces || window.panelshopCheckout?.provinces || {};
  }

  function provinceName(code) {
    const provinces = getProvinces();
    return provinces[code] || code || '';
  }

  function normalizeState(state) {
    const provinces = getProvinces();
    const raw = String(state || '').trim();
    if (!raw) return '';
    if (provinces[raw]) return raw;
    const entry = Object.entries(provinces).find(([, name]) => name === raw);
    return entry ? entry[0] : raw;
  }

  async function fetchAddresses() {
    try {
      return await PanelShop.ajax('panelshop_get_addresses', {});
    } catch (e) {
      return await PanelShop.api('GET', 'user/addresses');
    }
  }

  async function saveAddress(data, editId) {
    const payload = { ...data };
    if (editId) payload.id = editId;

    try {
      return await PanelShop.ajax('panelshop_save_address', payload);
    } catch (e) {
      if (editId) {
        await PanelShop.api('PUT', `user/addresses/${editId}`, data);
        return { success: true, address: { ...data, id: editId } };
      }
      const res = await PanelShop.api('POST', 'user/addresses', data);
      return res;
    }
  }

  async function deleteAddress(id) {
    try {
      return await PanelShop.ajax('panelshop_delete_address', { id });
    } catch (e) {
      return await PanelShop.api('DELETE', `user/addresses/${id}`);
    }
  }

  function validateAddress(data) {
    if (!data.label || !data.first_name || !data.last_name || !data.phone || !data.state || !data.city || !data.address_1) {
      return 'لطفاً همه فیلدهای الزامی را پر کنید.';
    }
    const postcodeErr = PanelShop.validatePostcode(data.postcode);
    if (postcodeErr) return postcodeErr;
    return null;
  }

  function normalizeAddressPayload(data) {
    return {
      ...data,
      state: normalizeState(data.state),
      postcode: PanelShop.normalizePostcode(data.postcode),
    };
  }

  function filterAddresses(list) {
    return (list || []).filter((a) => a && a.address_1);
  }

  PanelShop.Addresses = {
    ICON_EDIT,
    ICON_DELETE,
    EMPTY_HINT: 'آدرس خود را وارد کنید',
    provinceName,
    normalizeState,
    fetch: fetchAddresses,
    save: saveAddress,
    remove: deleteAddress,
    validate: validateAddress,
    normalize: normalizeAddressPayload,
    filter: filterAddresses,

    confirmDelete() {
      return PanelShop.confirm({
        title: 'حذف آدرس',
        message: 'آیا از حذف این آدرس مطمئن هستید؟',
        confirmLabel: 'بله، حذف شود',
        cancelLabel: 'انصراف',
        danger: true,
      });
    },
  };
})();
