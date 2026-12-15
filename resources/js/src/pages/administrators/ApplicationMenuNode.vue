<script>
import Sortable from 'sortablejs';

export default {
  name: 'ApplicationMenuNode',
  props: {
    nodes: {
      type: Array,
      required: true
    },
    parentId: {
      type: [Number, String],
      default: 'root'
    },
    availablePermissions: {
      type: Array,
      default: () => []
    },
    attachedPermissionIds: { type: Set, default: () => new Set() }
  },
  emits: ['edit', 'delete', 'attach-permissions', 'detach-permission', 'sort-updated'],
  data() {
    return {
      expanded: [],
      sortableInstance: null
    };
  },
  mounted() {
    this.initSortable();
  },
  beforeUnmount() {
    if (this.sortableInstance) {
      this.sortableInstance.destroy();
    }
  },
  watch: {
    nodes: {
      handler() {
        this.$nextTick(() => {
          this.initSortable();
        });
      },
      deep: true
    }
  },
  methods: {
    formattedAvailablePermissions() {
      return this.availablePermissions
        .filter(p => !this.attachedPermissionIds.has(p.id))
        .map(p => ({ id: p.id, name: p.name, label: p.name, value: p.id }));
    },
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
      return map[action.toLowerCase()] || (action.charAt(0).toUpperCase() + action.slice(1));
    },
    formatLongPermissionName(name) {
      if (!name || typeof name !== 'string') return name;
      if (!name.includes('.')) return name.charAt(0).toUpperCase() + name.slice(1);

      const parts = name.split('.');
      const action = parts.pop();
      let resource = parts.join(' ').replace(/-/g, ' ');
      resource = resource.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');

      return `${this.formatAction(action)} ${resource}`;
    },
    filterPermissionOption(input, option) {
      return option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0 ||
        option.name.toLowerCase().indexOf(input.toLowerCase()) >= 0;
    },
    toggleExpand(id) {
      const idx = this.expanded.indexOf(id);
      if (idx > -1) {
        this.expanded.splice(idx, 1);
      } else {
        this.expanded.push(id);
      }
    },
    attachPerm(node) {
      if (!node._selectedPermissions || node._selectedPermissions.length === 0) return;
      this.$emit('attach-permissions', { menuId: node.id, permissions: node._selectedPermissions });
      node._selectedPermissions = []; // reset
    },
    initSortable() {
      if (this.sortableInstance) {
        this.sortableInstance.destroy();
      }
      const el = this.$refs['group-' + this.parentId];
      if (el) {
        this.sortableInstance = Sortable.create(el, {
          group: 'menu-tree', // allows dragging between different levels
          animation: 250,
          handle: '.drag-area', // Whole card acts as handle
          scroll: true, // Enable auto-scroll
          scrollSensitivity: 100, // Distance in px from edge to start scrolling
          scrollSpeed: 20, // Speed of scrolling
          forceFallback: true, // often helps with smooth scrolling cross-browser
          fallbackClass: 'sortable-fallback',
          ghostClass: 'sortable-ghost',
          dragClass: 'sortable-drag',
          onEnd: (evt) => {
            if (evt.oldIndex === evt.newIndex && evt.from === evt.to) return;
            // Fire event to parent to re-calculate and save order
            this.$emit('sort-updated');
          }
        });
      }
    },
    toggleDeleteSelect(node, permId, checked) {
      if (!node._selectedToDelete) node._selectedToDelete = [];
      if (checked) {
        if (!node._selectedToDelete.includes(permId)) node._selectedToDelete.push(permId);
      } else {
        node._selectedToDelete = node._selectedToDelete.filter(id => id !== permId);
      }
    },
    detachSelected(node) {
      this.$emit('detach-permission', { menuId: node.id, permIds: [...node._selectedToDelete] });
      node._selectedToDelete = [];
    },
    getPermissionLabel(val) {
      if (isNaN(parseFloat(val)) || !isFinite(val)) return val; // freshly typed custom permission
      const found = this.availablePermissions.find(p => String(p.id) === String(val));
      return found ? found.name : val;
    },
    removeSelectedPermission(node, val) {
      node._selectedPermissions = (node._selectedPermissions || []).filter(v => v !== val);
    }
  }
}
</script>

<template>
  <div class="menu-node-wrapper">
    <div :ref="'group-' + parentId" class="sortable-list" :data-parent-id="parentId">
      <div v-for="(node, index) in nodes" :key="node.id" class="menu-node-item" :data-id="node.id">
        <!-- header card -->
        <div
          class="drag-area flex flex-col rounded-lg border border-gray-200 bg-white shadow-sm mb-3 transition-all hover:shadow-md hover:border-purple-300"
          :class="{ 'border-purple-300 bg-purple-50/50': node.type === 'header' }">

          <div class="flex items-center justify-between px-5 py-3 cursor-pointer" @click="toggleExpand(node.id)">
            <div class="flex items-center flex-1 gap-x-4">
              <div class="flex items-center justify-center w-8 h-8 rounded-full cursor-grab active:cursor-grabbing"
                :class="node.type === 'header' ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-blue-600'">
                <Icon :icon="node.type === 'header' ? 'solar:folder-with-files-bold' : 'solar:widget-5-bold'"
                  class="text-lg" />
              </div>

              <div class="flex-1">
                <div class="flex items-center gap-2">
                  <span class="font-bold text-gray-800 text-[15px]">
                    {{ node.title }}
                  </span>
                  <a-tag :color="node.type === 'header' ? 'purple' : 'blue'"
                    class="!m-0 !px-2 rounded-md font-semibold text-[10px]">
                    {{ node.type === 'header' ? 'HEADER' : 'MENU' }}
                  </a-tag>
                  <a-tag v-if="!node.is_active" color="red" class="!m-0 font-semibold text-[10px]">Nonaktif</a-tag>
                </div>

                <div class="text-xs text-gray-500 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                  <span v-if="node.key" class="flex items-center gap-1">
                    <Icon icon="solar:key-minimalistic-bold" class="text-gray-400" />{{ node.key }}
                  </span>
                  <span v-if="node.url" class="flex items-center gap-1">
                    <Icon icon="solar:link-bold" class="text-gray-400" />{{ node.url }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Action buttons -->
            <div class="flex items-center gap-1 ml-4" @mousedown.stop @click.stop>
              <a-tooltip title="Edit">
                <a-button type="text" size="small" class="!text-green-500 hover:!bg-green-50"
                  @click.stop="$emit('edit', node)">
                  <Icon icon="solar:pen-bold" class="text-lg" />
                </a-button>
              </a-tooltip>

              <a-tooltip title="Hapus">
                <a-popconfirm title="Yakin menghapus menu?" @confirm="$emit('delete', node.id)">
                  <a-button type="text" size="small" class="!text-red-500 hover:!bg-red-50" @click.stop>
                    <Icon icon="solar:trash-bin-trash-bold" class="text-lg" />
                  </a-button>
                </a-popconfirm>
              </a-tooltip>
            </div>
          </div>
        </div>

        <div v-show="expanded.includes(node.id)" class="px-6 pb-4 border-l-2 border-dashed border-gray-300 ml-6 mb-4">
          <!-- Permissions Panel -->
          <div v-if="node.type !== 'header'" class="bg-gray-50 p-5 rounded-lg border border-gray-200 mb-5 shadow-inner">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-2">
                <Icon icon="solar:shield-keyhole-bold" class="text-orange-500 text-lg" />
                <div class="text-xs font-bold uppercase text-gray-600 tracking-wider">Permissions Akses</div>
              </div>

              <a-popconfirm v-if="node._selectedToDelete && node._selectedToDelete.length"
                :title="`Lepas ${node._selectedToDelete.length} permission dari menu ini?`"
                @confirm="detachSelected(node)">
                <a-button danger size="small">
                  <Icon icon="solar:trash-bin-trash-bold" class="mr-1 inline-block" /> Hapus Terpilih ({{
                    node._selectedToDelete.length }})
                </a-button>
              </a-popconfirm>
            </div>

            <div class="flex flex-wrap gap-2">
              <span v-if="!node.permissions || node.permissions.length === 0"
                class="text-xs text-gray-400 italic border border-gray-200 rounded-lg px-3 py-1">
                Tidak ada permission tertaut
              </span>
              <div v-for="p in node.permissions" :key="p.id"
                class="flex items-center gap-2 bg-white border border-orange-200 text-gray-700 px-3 py-1.5 rounded-lg shadow-sm text-sm cursor-pointer"
                @click="toggleDeleteSelect(node, p.id, !(node._selectedToDelete || []).includes(p.id))">
                <a-checkbox :checked="(node._selectedToDelete || []).includes(p.id)" @click.stop />
                <span class="font-medium">{{ p.name }}</span>
              </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 mt-3 items-start">
              <div class="flex-1 w-full">
                <div v-if="node._selectedPermissions && node._selectedPermissions.length"
                  class="flex flex-wrap gap-2 mb-2">
                  <a-tag v-for="permId in node._selectedPermissions" :key="permId" closable
                    @close="removeSelectedPermission(node, permId)">
                    {{ getPermissionLabel(permId) }}
                  </a-tag>
                </div>
                <a-select class="w-full" mode="tags" show-search :auto-clear-search-value="false"
                  v-model:value="node._selectedPermissions" v-model:search-value="node._searchQuery"
                  placeholder="Pilih atau ketik permission baru lalu Enter..."
                  :options="formattedAvailablePermissions()" :filter-option="filterPermissionOption">
                  <template #tagRender></template>
                </a-select>
              </div>
              <a-button type="primary" class="mt-1 sm:mt-0 flex items-center gap-1 rounded-lg px-4 shrink-0"
                @click="attachPerm(node)">
                <Icon icon="solar:link-circle-bold" /> Tautkan
              </a-button>
            </div>
          </div>

          <!-- Submenus -->
          <div class="flex items-center gap-2 mb-3">
            <Icon icon="solar:list-bold" class="text-blue-500 text-lg" />
            <div class="text-xs font-bold uppercase text-gray-600 tracking-wider">Sub Menu</div>
          </div>
          <application-menu-node :nodes="node.children || []" :parent-id="node.id"
            :available-permissions="availablePermissions" :attached-permission-ids="attachedPermissionIds"
            @edit="$emit('edit', $event)" @delete="$emit('delete', $event)"
            @attach-permissions="$emit('attach-permissions', $event)"
            @detach-permission="$emit('detach-permission', $event)" @sort-updated="$emit('sort-updated')" />
        </div>
      </div>
    </div>

    <!-- Area untuk drop jika list kosong -->
    <div v-if="!nodes || nodes.length === 0"
      class="p-6 border-2 border-dashed border-gray-200 bg-gray-50/50 text-center text-gray-400 rounded-lg transition hover:border-gray-300 flex flex-col items-center justify-center">
      <Icon icon="solar:import-bold" class="text-3xl mb-2 text-gray-300" />
      <span class="text-sm font-medium">Tarik menu ke area ini</span>
    </div>
  </div>
</template>
