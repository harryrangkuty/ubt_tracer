// Mixin CRUD standar untuk halaman admin (pola SIA: /read?req=table, /write req=write|delete)
export default {
  data() {
    return {
      rows: [],
      loading: false,
      saving: false,
      showForm: false,
      form: {},
      query: { search: null },
      pagination: { current: 1, pageSize: 20, total: 0, showSizeChanger: true, showTotal: (t) => `${t} data`, pageSizeOptions: ['10', '20', '50', '100'] },
      sorter: {},
    };
  },
  methods: {
    defaultForm() { return {}; },
    tableReq() { return 'table'; },
    async fetch(page = null) {
      if (page) this.pagination.current = page;
      this.loading = true;
      try {
        const { data } = await this.axios.get(this.readRoute, {
          params: {
            req: this.tableReq(),
            page: this.pagination.current,
            per_page: this.pagination.pageSize,
            sort_field: this.sorter.field,
            sort_order: this.sorter.order,
            ...this.query,
          },
        });
        this.rows = data.models.data;
        this.pagination.total = data.models.total;
        this.afterFetch?.(data);
      } catch (e) {
        this.$onAjaxError(e);
      } finally {
        this.loading = false;
      }
    },
    onTableChange(p, f, s) {
      this.pagination.current = p.current;
      this.pagination.pageSize = p.pageSize;
      this.sorter = { field: s?.field, order: s?.order };
      this.fetch();
    },
    search() { this.fetch(1); },
    create(extra = {}) {
      this.resetValidation();
      this.form = { ...this.defaultForm(), ...extra };
      this.showForm = true;
    },
    edit(row) {
      this.resetValidation();
      this.form = { ...this.defaultForm(), ...this.lodash.cloneDeep(row) };
      this.showForm = true;
    },
    async save(payload = null, req = 'write') {
      this.saving = true;
      try {
        await this.axios.post(this.writeRoute, { req, ...(payload || this.form) });
        this.openNotification('Data berhasil disimpan.', 'success');
        this.showForm = false;
        this.fetch();
        return true;
      } catch (e) {
        try { this.$onAjaxError(e); } catch (_) { /* validasi */ }
        return false;
      } finally {
        this.saving = false;
      }
    },
    async remove(id, req = 'delete') {
      try {
        await this.axios.post(this.writeRoute, { req, id });
        this.openNotification('Data berhasil dihapus.', 'success');
        this.fetch();
      } catch (e) {
        this.openNotification(e.response?.data?.message || 'Gagal menghapus data.', 'error');
      }
    },
    async post(req, payload = {}, success = 'Berhasil.') {
      try {
        const { data } = await this.axios.post(this.writeRoute, { req, ...payload });
        if (success) this.openNotification(data?.message || success, 'success');
        return data;
      } catch (e) {
        try { this.$onAjaxError(e); } catch (_) { /* validasi */ }
        throw e;
      }
    },
    errorOf(field) { return this.validation?.[field]; },
  },
};
