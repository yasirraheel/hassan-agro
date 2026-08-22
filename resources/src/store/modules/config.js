const savedDark = typeof localStorage !== 'undefined' ? localStorage.getItem('theme_dark') === 'true' : false;
const savedLayout = typeof localStorage !== 'undefined' ? (localStorage.getItem('theme_layout') || 'large-sidebar') : 'large-sidebar';
const savedRtl = typeof localStorage !== 'undefined' ? localStorage.getItem('theme_rtl') === 'true' : false;

const state = {
  themeMode: {
    dark: savedDark,
    light: !savedDark,
    semi_dark: false,
    theme_color: 'lite-purple',
    layout: savedLayout,
    rtl: savedRtl,
  },
};

const getters = {
  getThemeMode: (state) => state.themeMode,
};

const actions = {
  changeThemeMode({ commit }) {
    commit('toggleThemeMode');
  },
  changeThemeLayout({ commit }, data) {
    commit('toggleThemeLayout', data);
  },
  changeThemeRtl({ commit }) {
    commit('toggleThemeRtl');
  },
};

const mutations = {
  toggleThemeMode: (state) => {
    state.themeMode.dark = !state.themeMode.dark;
    state.themeMode.light = !state.themeMode.dark;
    try {
      localStorage.setItem('theme_dark', state.themeMode.dark ? 'true' : 'false');
    } catch (e) {}
  },
  setDarkMode: (state, darkMode) => {
    state.themeMode.dark = !!darkMode;
    state.themeMode.light = !darkMode;
    try {
      localStorage.setItem('theme_dark', state.themeMode.dark ? 'true' : 'false');
    } catch (e) {}
  },
  toggleThemeLayout(state, data) {
    state.themeMode.layout = data;
    try {
      localStorage.setItem('theme_layout', data);
    } catch (e) {}
  },
  toggleThemeRtl(state) {
    state.themeMode.rtl = !state.themeMode.rtl;
    try {
      localStorage.setItem('theme_rtl', state.themeMode.rtl ? 'true' : 'false');
    } catch (e) {}
  },
};

export default {
  namespaced: true,
  state,
  getters,
  actions,
  mutations,
};
