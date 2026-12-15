<script>
import ApplicationMenuNode from './ApplicationMenuNode.vue';

export default {
  components: {
    ApplicationMenuNode
  },

  props: {
    title: String,
    constant: Object,
  },

  data() {
    return {
      showModal: false,
      searchQuery: '',

      form: {
        id: null,
        type: 'menu',
        parent_id: null,
        title: null,
        key: null,
        url: null,
        permissions: [],
        icon: null,
        order: 0,
        is_active: true,
        auto_crud: true,
        key_manually_edited: false
      },

      filter: {
        status: 'aktif',
        search: null,
      },

      treeData: [],
      availablePermissions: [],
      savingOrder: false
    };
  },

  computed: {
    breadcrumbItems() {
      return [
        {
          label: 'Dashboard',
          link: '/',
          icon: 'bi:grid'
        },
        {
          label: `${this.title}`,
          icon: 'solar:folder-linear'
        }
      ];
    },

    filteredPermissions() {
      const all = this.constant.permissions;

      if (!this.form.key) {
        return all;
      }

      const key = this.normalizePermissionKey(this.form.key).toLowerCase();

      return all.filter(p => {
        const permissionKey = p.name
          .split('.')
          .slice(0, -1)
          .join('.')
          .toLowerCase();

        return (
          permissionKey.includes(key) ||
          key.includes(permissionKey)
        );
      });
    },

    filteredTreeData() {
      if (!this.searchQuery) {
        return this.treeData;
      }

      const query = this.searchQuery.toLowerCase();

      const filterNodes = (nodes) => {
        const result = [];

        for (const node of nodes) {
          const matchTitle =
            node.title &&
            node.title.toLowerCase().includes(query);

          const matchKey =
            node.key &&
            node.key.toLowerCase().includes(query);

          let filteredChildren = [];

          if (node.children && node.children.length > 0) {
            filteredChildren = filterNodes(node.children);
          }

          if (matchTitle || matchKey) {
            result.push(node);
          } else if (filteredChildren.length > 0) {
            result.push({
              ...node,
              children: filteredChildren
            });
          }
        }

        return result;
      };

      return filterNodes(this.treeData);
    },

    allAttachedPermissionIds() {
      const ids = new Set();

      const walk = (nodes) => {
        nodes.forEach(n => {
          (n.permissions || []).forEach(p => {
            ids.add(p.id);
          });

          if (n.children && n.children.length) {
            walk(n.children);
          }
        });
      };

      walk(this.treeData);

      return ids;
    },

    /**
     * Key yang digunakan untuk membuat permission.
     *
     * Contoh:
     * procurements/report/monitoring
     *
     * menjadi:
     * procurements.report.monitoring
     */
    normalizedPermissionKey() {
      return this.normalizePermissionKey(this.form.key);
    },

    /**
     * Preview CRUD permissions.
     */
    crudPermissionNames() {
      if (!this.normalizedPermissionKey) {
        return [];
      }

      return [
        `${this.normalizedPermissionKey}.view`,
        `${this.normalizedPermissionKey}.create`,
        `${this.normalizedPermissionKey}.update`,
        `${this.normalizedPermissionKey}.delete`,
      ];
    }
  },

  mounted() {
    this.availablePermissions = this.constant.permissions || [];
    this.readData();
  },

  watch: {
    'form.type'(val, oldVal) {
      if (val !== oldVal) {
        this.form.parent_id = null;
        this.form.title = null;
        this.form.key = null;
        this.form.url = null;
        this.form.permissions = [];
        this.form.icon = null;
        this.form.order = 0;
        this.form.is_active = true;
        this.form.auto_crud = true;
      }
    },
  },

  methods: {

    /**
     * Normalisasi Unique Key menjadi format permission Spatie.
     *
     * Input:
     * procurements/report/monitoring
     *
     * Output:
     * procurements.report.monitoring
     *
     * Juga menangani:
     * procurements//report///monitoring
     * /procurements/report/monitoring/
     * procurements.report.monitoring
     */
    normalizePermissionKey(key) {
      if (!key || typeof key !== 'string') {
        return '';
      }

      return key
        .trim()
        .replace(/\//g, '.')
        .replace(/[^a-zA-Z0-9._-]+/g, '.')
        .replace(/\.{2,}/g, '.')
        .replace(/^\.+|\.+$/g, '')
        .toLowerCase();
    },

    /**
     * Auto generate key berdasarkan title.
     *
     * Contoh:
     * "Monitoring Procurement"
     *
     * menjadi:
     * monitoring_procurement
     */
    onTitleInput() {
      if (
        !this.form.id &&
        !this.form.key_manually_edited &&
        this.form.title
      ) {
        this.form.key = this.form.title
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '_')
          .replace(/(^_|_$)/g, '');
      }
    },

    /**
     * Format action permission menjadi label manusia.
     */
    formatAction(action) {
      const map = {
        'view': 'View',
        'create': 'Add',
        'add': 'Add',
        'update': 'Edit',
        'edit': 'Edit',
        'delete': 'Delete',
        'destroy': 'Delete',
        'export': 'Export',
        'import': 'Import',
        'print': 'Print',
        'approve': 'Approve'
      };

      return map[action.toLowerCase()] ||
        (action.charAt(0).toUpperCase() + action.slice(1));
    },

    /**
     * Format permission menjadi nama yang readable.
     *
     * Contoh:
     * procurements.report.monitoring.create
     *
     * menjadi:
     * Add Procurements Report Monitoring
     */
    formatLongPermissionName(name) {
      if (!name || typeof name !== 'string') {
        return name;
      }

      if (!name.includes('.')) {
        return name.charAt(0).toUpperCase() + name.slice(1);
      }

      const parts = name.split('.');
      const action = parts.pop();

      let resource = parts
        .join(' ')
        .replace(/-/g, ' ')
        .replace(/_/g, ' ');

      resource = resource
        .split(' ')
        .map(w =>
          w.charAt(0).toUpperCase() + w.slice(1)
        )
        .join(' ');

      return `${this.formatAction(action)} ${resource}`;
    },

    async readData() {
      const vm = this;

      vm.loadingTrue();

      const params = {
        req: "tree",
        ...vm.filter
      };

      try {
        const response = await vm.axios.get(
          vm.readRoute,
          { params }
        );

        if (response && response.data) {
          vm.loadingFalse();

          // Build tree from flat list
          vm.treeData = vm.buildTree(response.data);
        }
      } catch (e) {
        vm.$onAjaxError(e);
      }
    },

    buildTree(flatData) {
      const map = {};
      const roots = [];

      flatData.forEach(node => {
        map[node.id] = {
          ...node,
          children: [],
          _selectedPermission: null
        };
      });

      flatData.forEach(node => {
        if (node.parent_id) {
          if (map[node.parent_id]) {
            map[node.parent_id].children.push(
              map[node.id]
            );
          } else {
            roots.push(map[node.id]);
          }
        } else {
          roots.push(map[node.id]);
        }
      });

      return roots;
    },

    newData() {
      const vm = this;

      Object.assign(
        vm.$data.form,
        vm.$options.data().form
      );

      vm.$nextTick(function () {
        vm.showModal = true;
      });
    },

    editData(m) {
      const vm = this;

      vm.form = vm.lodash.cloneDeep(m);

      vm.form.permissions = m.permissions
        ? m.permissions.map(p => p.id)
        : [];

      vm.$nextTick(function () {
        vm.showModal = true;
      });
    },

    async writeData() {
      const vm = this;

      vm.loadingTrue();

      /**
       * Normalisasi key sebelum dikirim ke backend.
       *
       * Contoh:
       * procurements/report/monitoring
       *
       * menjadi:
       * procurements.report.monitoring
       *
       * HANYA untuk permission generation.
       *
       * form.key tetap dikirim sebagai key menu.
       */
      const form = {
        req: 'write',
        ...vm.form,

        // Permission key hasil normalisasi
        permission_key: vm.normalizedPermissionKey,
      };

      try {
        const response = await vm.axios.post(
          vm.writeRoute,
          form
        );

        if (response && response.data) {

          if (!form.id) {
            vm.openNotification(
              'Berhasil menambahkan menu',
              'success'
            );
          } else {
            vm.openNotification(
              'Berhasil mengubah menu',
              'success'
            );
          }

          /**
           * Add any auto-created permissions
           * to local state so they appear
           * in dropdowns without reload.
           */
          if (
            response.data.permissions &&
            response.data.permissions.length > 0
          ) {
            response.data.permissions.forEach(p => {

              if (
                !vm.availablePermissions.find(
                  exist => exist.id === p.id
                )
              ) {
                vm.availablePermissions.push(p);
              }

              if (
                !vm.constant.permissions.find(
                  exist => exist.id === p.id
                )
              ) {
                vm.constant.permissions.push(p);
              }
            });
          }

          vm.readData();
          vm.showModal = false;
        }
      } catch (e) {
        vm.$onAjaxError(e);
      }
    },

    async deleteData(id) {
      const vm = this;

      const param = {
        req: 'delete',
        id
      };

      try {
        const response = await vm.axios.post(
          vm.writeRoute,
          param
        );

        if (response && response.data) {
          vm.readData();

          vm.openNotification(
            "Data berhasil dihapus",
            "success"
          );
        }
      } catch (e) {
        vm.$onAjaxError(e);
      }
    },

    async attachPermissions({
      menuId,
      permissions
    }) {
      const vm = this;

      vm.loadingTrue();

      try {
        const res = await vm.axios.post(
          vm.writeRoute,
          {
            req: 'attach_permissions',
            menu_id: menuId,
            permissions: permissions
          }
        );

        if (
          res &&
          res.data.status === 'success'
        ) {
          vm.openNotification(
            'Permissions berhasil ditautkan',
            'success'
          );

          vm.readData();
        }
      } catch (e) {
        vm.$onAjaxError(e);
      }
    },

    async detachPermission({
      menuId,
      permIds
    }) {
      const vm = this;

      vm.loadingTrue();

      try {
        const res = await vm.axios.post(
          vm.writeRoute,
          {
            req: 'detach_permission',
            menu_id: menuId,
            permission_ids: permIds
          }
        );

        if (
          res &&
          res.data.status === 'success'
        ) {
          vm.openNotification(
            'Permission berhasil dilepas',
            'success'
          );

          vm.readData();
        }
      } catch (e) {
        vm.$onAjaxError(e);
      }
    },

    async saveSortOrder() {
      const menus = [];

      const lists = document.querySelectorAll(
        '.menu-builder-container .sortable-list'
      );

      lists.forEach(list => {
        let parentId =
          list.getAttribute('data-parent-id');

        if (parentId === 'root') {
          parentId = null;
        }

        const items = list.querySelectorAll(
          ':scope > .menu-node-item'
        );

        items.forEach((item, index) => {
          const id =
            item.getAttribute('data-id');

          if (id) {
            menus.push({
              id: id,
              parent_id: parentId,
              order: index + 1
            });
          }
        });
      });

      if (menus.length === 0) {
        return;
      }

      this.savingOrder = true;

      try {
        const response = await this.axios.post(
          this.writeRoute,
          {
            req: 'reorder',
            menus: menus
          }
        );

        if (response && response.data) {
          this.openNotification(
            "Urutan menu disimpan",
            "success"
          );
        }
      } catch (e) {
        this.$onAjaxError(e);

        // Revert to server state on error
        this.readData();
      } finally {
        this.savingOrder = false;
      }
    }
  }
};
</script>

<template>
  <Breadcrumb
    :items="breadcrumbItems"
    :showBackButton="true"
  />

  <a-card>
    <a-row
      class="flex flex-wrap items-start justify-between mb-4 pb-4 border-b-2 gap-y-4"
    >
      <a-col
        :xs="24"
        :sm="24"
        :md="10"
      >
        <h1 class="text-lg font-bold mb-1 text-gray-800">
          {{ title }}
        </h1>
      </a-col>

      <a-col
        :xs="24"
        :sm="24"
        :md="14"
        class="flex justify-end"
      >
        <a-row
          class="flex flex-wrap gap-2 justify-start md:justify-end w-full md:w-auto items-center"
        >
          <a-col class="w-full md:w-auto">
            <a-input-search
              v-model:value="searchQuery"
              placeholder="Cari Menu (Judul / Key)..."
              class="w-full md:w-64"
              allow-clear
            />
          </a-col>

          <a-col class="w-full md:w-auto">
            <a-button
              type="primary"
              class="bg-blue-600 hover:bg-blue-700 flex items-center justify-center text-white font-medium border-0 shadow-md transition-all duration-300 w-full h-10 px-5 rounded-lg"
              @click="newData"
            >
              <Icon
                icon="solar:add-square-bold"
                class="mr-2 text-xl"
              />
              Tambah Menu Baru
            </a-button>
          </a-col>
        </a-row>
      </a-col>
    </a-row>

    <!-- TREE VIEW -->
    <a-spin
      :spinning="loadingStatus || savingOrder"
    >
      <div
        class="menu-builder-container bg-slate-50 p-6 rounded-lg min-h-[400px] border border-slate-200 shadow-inner"
      >
        <application-menu-node
          :nodes="filteredTreeData"
          parent-id="root"
          :available-permissions="availablePermissions"
          :attached-permission-ids="allAttachedPermissionIds"
          @edit="editData"
          @delete="deleteData"
          @attach-permissions="attachPermissions"
          @detach-permission="detachPermission"
          @sort-updated="saveSortOrder"
        />

        <div
          v-if="
            filteredTreeData.length === 0 &&
            searchQuery
          "
          class="text-center p-8 text-gray-500"
        >
          Pencarian "{{ searchQuery }}" tidak ditemukan.
        </div>
      </div>
    </a-spin>
  </a-card>

  <!-- MODAL ADD / EDIT MENU -->
  <a-modal
    v-model:open="showModal"
    :title="form.id ? 'Ubah Menu' : 'Tambah Menu'"
    width="700px"
    @ok="writeData"
    :mask-closable="false"
    :bodyStyle="{ padding: '24px' }"
  >
    <a-form
      layout="vertical"
      class="w-full"
    >
      <div
        class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4"
      >

        <!-- TYPE -->
        <a-form-item
          v-if="!form.id"
          label="Jenis Menu"
          class="col-span-1 md:col-span-2 mb-0"
        >
          <a-radio-group
            v-model:value="form.type"
            class="flex gap-4"
          >
            <a-radio value="menu">
              <div class="flex items-center gap-1">
                <Icon
                  icon="solar:widget-5-bold"
                  class="text-blue-500"
                />
                Menu Standar
              </div>
            </a-radio>

            <a-radio value="header">
              <div class="flex items-center gap-1">
                <Icon
                  icon="solar:folder-with-files-bold"
                  class="text-purple-500"
                />
                Header / Pemisah
              </div>
            </a-radio>
          </a-radio-group>
        </a-form-item>

        <!-- TITLE -->
        <a-form-item
          label="Judul"
          required
          class="col-span-1 md:col-span-2 mb-0"
        >
          <a-input
            v-model:value="form.title"
            @input="onTitleInput"
            placeholder="Contoh: Manajemen User"
            size="large"
            class="rounded-lg"
          />
        </a-form-item>

        <!-- HEADER INFO -->
        <div
          v-if="form.type === 'header'"
          class="col-span-1 md:col-span-2 mt-2"
        >
          <a-alert
            type="info"
            show-icon
            message="Header berfungsi sebagai pengelompokan menu (kategori). Tidak bisa di-klik dan tidak memiliki permission khusus."
            class="rounded-lg"
          />
        </div>

        <!-- MENU FIELDS -->
        <template v-if="form.type === 'menu'">

          <!-- PARENT -->
          <a-form-item
            label="Parent Menu"
            class="mb-0"
          >
            <a-select
              v-model:value="form.parent_id"
              allow-clear
              @update:value="value => form.parent_id = value ?? null"
              placeholder="Jadikan Root (Paling Luar)"
              size="large"
              class="w-full"
            >
              <a-select-option
                v-for="m in constant.parentMenus"
                :key="m.id"
                :value="m.id"
              >
                {{ m.title }}
              </a-select-option>
            </a-select>
          </a-form-item>

          <!-- ICON -->
          <a-form-item
            label="Icon"
            class="mb-0"
          >
            <a-input
              v-model:value="form.icon"
              placeholder="solar:users-group-rounded-bold"
              size="large"
              class="rounded-lg"
            >
              <template #prefix>
                <Icon
                  :icon="
                    form.icon ||
                    'solar:question-circle-bold'
                  "
                  class="text-gray-400"
                />
              </template>
            </a-input>
          </a-form-item>

          <!-- ROUTE -->
          <a-form-item
            label="Route Name / URL"
            class="col-span-1 md:col-span-2 mb-0"
          >
            <a-input
              v-model:value="form.url"
              placeholder="Contoh: administrator.users.index"
              size="large"
              class="rounded-lg"
            />
          </a-form-item>

          <!-- UNIQUE KEY -->
          <a-form-item
            class="col-span-1 md:col-span-2 mb-0"
          >
            <template #label>
              <div class="flex items-center gap-1">
                Unique Key

                <span class="text-red-500">
                  *
                </span>

                <a-tooltip
                  title="Digunakan sebagai referensi di dalam kode. Jika menggunakan /, otomatis akan dikonversi menjadi . saat membuat permission Spatie."
                >
                  <Icon
                    icon="solar:info-circle-outline"
                    class="text-gray-400"
                  />
                </a-tooltip>
              </div>
            </template>

            <a-input
              v-model:value="form.key"
              @input="
                form.key_manually_edited = true
              "
              placeholder="Contoh: procurements/report/monitoring"
              size="large"
              class="rounded-lg"
            />

            <!-- NORMALIZED PREVIEW -->
            <div
              v-if="form.key"
              class="mt-2 text-xs text-gray-500"
            >
              Permission namespace:

              <code
                class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono"
              >
                {{ normalizedPermissionKey }}
              </code>
            </div>
          </a-form-item>

        </template>

        <!-- COMMON -->
        <a-form-item
          label="Status Aktif"
          class="mb-0 flex flex-col justify-center"
        >
          <a-switch
            v-model:checked="form.is_active"
            checked-children="Aktif"
            un-checked-children="Nonaktif"
          />
        </a-form-item>

        <!-- AUTO CRUD -->
        <a-form-item
          v-if="!form.id && form.type === 'menu'"
          class="col-span-1 md:col-span-2 mb-0"
        >
          <a-checkbox
            v-model:checked="form.auto_crud"
            :disabled="!form.key"
          >
            Otomatis Buat & Tautkan CRUD Permissions

            <code
              v-if="crudPermissionNames.length"
              class="ml-1"
            >
              ({{ crudPermissionNames.join(', ') }})
            </code>
          </a-checkbox>

          <div
            v-if="!form.key"
            class="text-xs text-red-500 mt-1"
          >
            <Icon
              icon="solar:danger-triangle-bold"
              class="mr-1"
            />

            Isi Unique Key terlebih dahulu untuk
            mengaktifkan fitur ini.
          </div>
        </a-form-item>

      </div>
    </a-form>
  </a-modal>
</template>

<style>
.menu-node-item {
  transition: all 0.2s;
}

.drag-area {
  cursor: grab;
}

.drag-area:active {
  cursor: grabbing;
}

.sortable-ghost {
  opacity: 0.4;
  background: #f8fafc !important;
  border: 2px dashed #a855f7 !important;
}

.sortable-drag {
  opacity: 1 !important;
  box-shadow:
    0 10px 15px -3px rgba(0, 0, 0, 0.1),
    0 4px 6px -2px rgba(0, 0, 0, 0.05) !important;
}
</style>  