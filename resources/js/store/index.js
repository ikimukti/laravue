import Vue from 'vue';
import Vuex from 'vuex';
import getters from './getters';

Vue.use(Vuex);

// Vite: pengganti require.context webpack untuk auto-load modul vuex.
const modulesFiles = import.meta.glob('./modules/*.js', { eager: true });

const modules = Object.keys(modulesFiles).reduce((modules, modulePath) => {
  // set './app.js' => 'app'
  const moduleName = (modulePath.replace(/^\.\/modules\/(.*)\.\w+$/, '$1')).replace(/-([a-z])/g, g => g[1].toUpperCase());
  modules[moduleName] = modulesFiles[modulePath].default;
  return modules;
}, {});

const store = new Vuex.Store({
  modules,
  getters,
});

export default store;
