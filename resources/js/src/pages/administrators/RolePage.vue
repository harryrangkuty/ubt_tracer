<script>
const columns = [
  {
    title: 'Nama Role',
    dataIndex: 'name',
    key: 'name',
  },
  {
    title: 'Aksi',
    dataIndex: 'action',
    key: 'action',
    width: 150,
  },
];

export default {
  props: {
    title: String,
    constant: {
      type: Object,
      default: () => ({}),
    },
  },

  data() {
    return {
      columns,

      form: {
        id: null,
        name: null,
      },

      selectedRole: {
        id: null,
        name: null,
      },

      treeData: [],
      checkedKeys: [],
      expandedKeys: [],

      showPermissionModal: false,
      savingPermissions: false,
      searchQuery: '',

      permColumns: [
        {
          title: 'Struktur Menu',
          dataIndex: 'title',
          key: 'title',
          width: '40%',
        },
        {
          title: 'Hak Akses Khusus',
          dataIndex: 'permissions',
          key: 'permissions',
        },
      ],
    };
  },

  computed: {
    breadcrumbItems() {
      return [
        {
          label: 'Dashboard',
          link: '/',
          icon: 'bi:grid',
        },
        {
          label: 'Akses Role',
          icon: 'solar:shield-keyhole-bold',
        },
      ];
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

          const matchPerm =
            node.menu_permissions &&
            node.menu_permissions.some(
              (p) =>
                p.name.toLowerCase().includes(query) ||
                this.formatShortPermissionName(p.name)
                  .toLowerCase()
                  .includes(query)
            );

          let filteredChildren = [];

          if (node.children && node.children.length > 0) {
            filteredChildren = filterNodes(node.children);
          }

          if (matchTitle || matchPerm) {
            result.push(node);
          } else if (filteredChildren.length > 0) {
            result.push({
              ...node,
              children: filteredChildren,
            });
          }
        }

        return result;
      };

      return filterNodes(this.treeData);
    },
  },

  mounted() {
    this.readData();
  },

  methods: {
    togglePermission(id, checked) {
      const key = 'perm-' + id;

      if (checked) {
        if (!this.checkedKeys.includes(key)) {
          this.checkedKeys.push(key);
        }
      } else {
        this.checkedKeys = this.checkedKeys.filter(
          (k) => k !== key
        );
      }
    },

    async readData(v) {
      let params = v ?? {
        total: this._pagination.total,
        page: this._pagination.current,
      };

      const vm = this;

      vm.loadingTrue();

      params = {
        req: 'table',
        results: 10,
        ...params,
        ...vm.filter,
      };

      try {
        const response = await vm.axios.get(
          vm.readRoute,
          { params }
        );

        if (response && response.data) {
          const pagination = {
            ...vm._pagination,
          };

          pagination.total = response.data.models.total;

          vm.models = response.data.models.data;
          vm._pagination = pagination;
        }
      } catch (e) {
        vm.$onAjaxError(e);
      } finally {
        vm.loadingFalse();
      }
    },

    newData() {
      const vm = this;

      Object.assign(
        vm.$data.form,
        vm.$options.data().form
      );

      vm.$nextTick(() => {
        vm.showModal = true;
      });
    },

    editData(m) {
      this.form = {
        ...this.lodash.cloneDeep(m),
      };

      this.showModal = true;
    },

    async writeData() {
      const vm = this;

      vm.loadingTrue();

      const form = {
        req: 'write',
        ...vm.form,
      };

      try {
        const response = await vm.axios.post(
          vm.writeRoute,
          form
        );

        if (response && response.data) {
          vm.openNotification(
            'Berhasil menyimpan data',
            'success'
          );

          vm.readData();
          vm.showModal = false;
        }
      } catch (e) {
        vm.$onAjaxError(e);
      } finally {
        vm.loadingFalse();
      }
    },

    async selectRole(id, name) {
      const vm = this;

      vm.selectedRole = {
        id,
        name,
      };

      vm.loadingStatus = true;
      vm.showPermissionModal = true;

      try {
        const params = {
          req: 'menu_tree_permissions',
          id: id
        };
        const response = await vm.axios.get(vm.readRoute, { params });

        if (response && response.data) {
          vm.checkedKeys =
            response.data.role_permissions.map(
              (id) => `perm-${id}`
            );

          vm.treeData = vm.buildTreeData(
            response.data.menus,
            response.data.orphan_permissions
          );
        }
      } catch (e) {
        vm.$onAjaxError(e);
      } finally {
        vm.loadingStatus = false;
      }
    },

    buildTreeData(flatMenus, orphanPermissions) {
      const map = {};
      const roots = [];
      this.expandedKeys = [];

      flatMenus.forEach((menu) => {
        const key = `menu-${menu.id}`;
        this.expandedKeys.push(key);

        map[menu.id] = {
          title: menu.title,
          key,
          menu_permissions: menu.permissions || [],
          children: [],
        };
      });

      flatMenus.forEach((menu) => {
        if (
          menu.parent_id &&
          map[menu.parent_id]
        ) {
          map[menu.parent_id].children.push(
            map[menu.id]
          );
        } else {
          roots.push(map[menu.id]);
        }
      });

      if (
        orphanPermissions &&
        orphanPermissions.length > 0
      ) {
        roots.push({
          title: 'Permissions Lainnya (Tidak Tertaut Menu)',
          key: 'orphan-root',
          menu_permissions: orphanPermissions.map(
            (p) => ({
              ...p,
              isOrphan: true,
            })
          ),
          isOrphan: true,
          children: [],
        });
      }

      return roots;
    },

    toggleExpand(key) {
      const index = this.expandedKeys.indexOf(key);

      if (index > -1) {
        this.expandedKeys.splice(index, 1);
      } else {
        this.expandedKeys.push(key);
      }
    },

    formatAction(action) {
      const map = {
        view: 'View',
        create: 'Add',
        add: 'Add',
        update: 'Edit',
        edit: 'Edit',
        delete: 'Delete',
        destroy: 'Delete',
        export: 'Export',
        import: 'Import',
        print: 'Print',
        approve: 'Approve',
      };

      return (
        map[action.toLowerCase()] ||
        (action.charAt(0).toUpperCase() +
          action.slice(1))
      );
    },

    formatShortPermissionName(name) {
      if (!name || typeof name !== 'string') {
        return name;
      }

      if (!name.includes('.')) {
        return (
          name.charAt(0).toUpperCase() +
          name.slice(1)
        );
      }

      const parts = name.split('.');
      return this.formatAction(parts.pop());
    },

    formatLongPermissionName(name) {
      if (!name || typeof name !== 'string') {
        return name;
      }

      if (!name.includes('.')) {
        return (
          name.charAt(0).toUpperCase() +
          name.slice(1)
        );
      }

      const parts = name.split('.');
      const action = parts.pop();

      let resource = parts
        .join(' ')
        .replace(/-/g, ' ');

      resource = resource
        .split(' ')
        .map(
          (w) =>
            w.charAt(0).toUpperCase() +
            w.slice(1)
        )
        .join(' ');

      return `${this.formatAction(action)} ${resource}`;
    },

    async saveRolePermissions() {
      if (!this.selectedRole.id) {
        return;
      }

      this.savingPermissions = true;

      const keys = Array.isArray(this.checkedKeys)
        ? this.checkedKeys
        : this.checkedKeys.checked;

      const permissionIds = keys
        .filter(
          (key) =>
            key &&
            key.toString().startsWith('perm-')
        )
        .map((key) =>
          parseInt(
            key.replace('perm-', ''),
            10
          )
        );

      try {
        const response = await this.axios.post(
          this.writeRoute,
          {
            req: 'sync_permissions',
            id: this.selectedRole.id,
            permissions: permissionIds,
          }
        );

        if (response && response.data) {
          this.openNotification(
            'Akses Role berhasil disimpan',
            'success'
          );

          this.showPermissionModal = false;
        }
      } catch (e) {
        this.$onAjaxError(e);
      } finally {
        this.savingPermissions = false;
      }
    },
  },
};
</script>

<template>
  <Breadcrumb :items="breadcrumbItems" :showBackButton="true" />

  <a-card class="card card-white">
    <a-row class="flex justify-between items-center mb-4 pb-4 border-b border-gray-100">
      <a-col :xs="24" :sm="12">
        <h1 class="text-lg font-bold mb-0 text-gray-800">
          Manajemen Role & Hak Akses
        </h1>

        <p class="text-xs text-gray-500 m-0 mt-1">
          Kelola daftar role dan tentukan hak akses
          masing-masing role.
        </p>
      </a-col>

      <a-col :xs="24" :sm="12" class="flex justify-end mt-4 sm:mt-0 gap-2">
        <a-input-search v-model:value="filter.search" placeholder="Cari Role..." class="w-full sm:w-64"
          @search="readData" allow-clear />

        <a-button type="primary"
          class="bg-blue-600 hover:bg-blue-700 flex items-center justify-center text-white font-medium border-0 shadow-md h-10 px-5 rounded-lg"
          @click="newData">
          <Icon icon="solar:add-square-bold" class="mr-2 text-xl" />
          Tambah Role
        </a-button>
      </a-col>
    </a-row>

    <a-table :data-source="models" :columns="columns" :pagination="_pagination" :loading="loadingStatus"
      @change="handleTableChange" class="custom-table" rowKey="id">
      <template #bodyCell="{ column, record }">
        <template v-if="column.dataIndex === 'name'">
          <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-600">
              <Icon icon="solar:users-group-rounded-bold" class="text-lg" />
            </div>

            <span class="font-semibold text-gray-800">
              {{ record.name }}
            </span>
          </div>
        </template>

        <template v-if="column.dataIndex === 'action'">
          <div class="flex gap-2">
            <a-button size="small" type="primary" ghost class="flex items-center rounded-md"
              @click="selectRole(record.id, record.name)">
              <Icon icon="solar:shield-keyhole-bold" class="mr-1" />
              Kelola Akses
            </a-button>

            <a-button size="small" type="text" class="text-green-600 hover:bg-green-50 rounded-md"
              @click="editData(record)">
              <Icon icon="solar:pen-bold" class="text-lg" />
            </a-button>
          </div>
        </template>
      </template>
    </a-table>
  </a-card>

  <!-- Modal Tambah/Ubah Role -->
  <a-modal v-model:open="showModal" :title="form.id ? 'Ubah Role' : 'Tambah Role'" width="500px" @ok="writeData"
    :mask-closable="false" :destroy-on-close="true" :bodyStyle="{ padding: '24px' }">
    <a-form ref="form" name="basic" layout="vertical">
      <a-form-item label="Nama Role" data-column="name" required>
        <a-input v-model:value="form.name" placeholder="Contoh: Staff Keuangan" size="large" class="rounded-lg" />
      </a-form-item>
    </a-form>
  </a-modal>

  <!-- Modal Kelola Akses -->
  <a-modal v-model:open="showPermissionModal" :title="'Kelola Hak Akses: ' + selectedRole.name" width="900px"
    @ok="saveRolePermissions" :confirmLoading="savingPermissions" :mask-closable="false">
    <div class="mb-4 flex justify-between items-center bg-blue-50/50 p-4 rounded-lg border border-blue-100">
      <div>
        <div class="font-bold text-blue-800">
          Daftar Hak Akses Menu
        </div>

        <div class="text-xs text-blue-600">
          Centang kotak untuk memberikan izin akses
          pada menu terkait.
        </div>
      </div>

      <a-input-search v-model:value="searchQuery" placeholder="Filter Menu/Akses..." class="w-64" allow-clear />
    </div>

    <div class="max-h-[60vh] overflow-y-auto custom-scrollbar border rounded-lg">
      <a-table :dataSource="filteredTreeData" :columns="permColumns" :pagination="false" rowKey="key" size="middle"
        v-model:expandedRowKeys="expandedKeys" :expandRowByClick="true">
        <template #bodyCell="{ column, record }">
          <template v-if="column.dataIndex === 'title'">
            <div class="flex items-center gap-2">
              <Icon :icon="record.isOrphan
                  ? 'solar:archive-bold'
                  : record.children &&
                    record.children.length
                    ? 'solar:folder-with-files-bold'
                    : 'solar:widget-5-bold'
                " :class="record.isOrphan
                    ? 'text-purple-500'
                    : 'text-blue-500'
                  " class="text-lg" />

              <span class="font-bold text-gray-700">
                {{ record.title }}
              </span>
            </div>
          </template>

          <template v-if="column.dataIndex === 'permissions'">
            <div v-if="
              record.menu_permissions &&
              record.menu_permissions.length > 0
            " class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
              <a-checkbox v-for="p in record.menu_permissions" :key="p.id" :checked="checkedKeys.includes('perm-' + p.id)
                " @change="
                  togglePermission(
                    p.id,
                    $event.target.checked
                  )
                  " @click.stop>
                <span class="text-sm">
                  {{
                    p.isOrphan
                      ? formatLongPermissionName(p.name)
                      : formatShortPermissionName(p.name)
                  }}
                </span>
              </a-checkbox>
            </div>

            <span v-else class="text-xs text-gray-400 italic">
              Tidak ada akses spesifik (hanya
              header/grup)
            </span>
          </template>
        </template>
      </a-table>
    </div>
  </a-modal>
</template>

<style>
.role-menu-tree .ant-tree-switcher {
  display: none !important;
}

.role-menu-tree .ant-tree-checkbox {
  margin-top: 14px;
  margin-right: 8px;
}
</style>