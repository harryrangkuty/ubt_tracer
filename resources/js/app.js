import { Icon } from '@iconify/vue';
import '../sass/app.scss';

import { createApp } from 'vue/dist/vue.esm-bundler';
import Antd from 'ant-design-vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import mixins from './mixin';
// vue echarts
import VueECharts from 'vue-echarts';
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { BarChart, LineChart, PieChart, RadarChart, GaugeChart, FunnelChart } from 'echarts/charts';
import {
  GridComponent, TooltipComponent, LegendComponent, TitleComponent, DatasetComponent, MarkLineComponent, DataZoomComponent,
} from 'echarts/components';
import ResizableTable from './src/components/ResizableTable.vue';

use([
  CanvasRenderer, BarChart, LineChart, PieChart, RadarChart, GaugeChart, FunnelChart,
  GridComponent, TooltipComponent, LegendComponent, TitleComponent, DatasetComponent, MarkLineComponent, DataZoomComponent,
]);

dayjs.locale('id');

const app = createApp({});

app.mixin(mixins);

// daftarkan semua komponen .vue secara global (nama file -> <nama-file>)
const files = import.meta.glob('./src/**/*.vue', { eager: true });

for (const path in files) {
  app.component(path.split('/').pop().split('.')[0], files[path].default);
}

app.component('Icon', Icon);
app.component('v-chart', VueECharts);

app.use(Antd);
// untuk a table resizable
app.component('ATable', ResizableTable);

app.mount('#vue-app');
