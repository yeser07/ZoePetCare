import { ref } from 'vue';

const isDarkMode = ref(false);

const applyTheme = (dark: boolean) => {
  const theme = dark ? 'dark' : 'light';
  document.documentElement.setAttribute('data-bs-theme', theme);
  localStorage.setItem('zoe_theme', theme);
  isDarkMode.value = dark;
};

const toggleTheme = () => {
  applyTheme(!isDarkMode.value);
};

const initTheme = () => {
  const savedTheme = localStorage.getItem('zoe_theme');
  if (savedTheme) {
    applyTheme(savedTheme === 'dark');
  } else {
    // Check OS preference
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(prefersDark);
  }
};

export function useTheme() {
  return { isDarkMode, toggleTheme, initTheme };
}
