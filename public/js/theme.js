(function () {
  const key = "victoria-theme";
  const root = document.documentElement;

  try {
    if (localStorage.getItem(key) === "dark") root.dataset.theme = "dark";
  } catch (error) {
    console.error("Could not read the saved theme preference.", error);
  }

  document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.querySelector("[data-theme-toggle]");
    if (!toggle) return;

    toggle.checked = root.dataset.theme === "dark";
    toggle.addEventListener("change", function () {
      const theme = toggle.checked ? "dark" : "light";
      if (theme === "dark") root.dataset.theme = "dark";
      else delete root.dataset.theme;

      try {
        localStorage.setItem(key, theme);
      } catch (error) {
        console.error("Could not save the theme preference.", error);
      }
    });
  });
})();
