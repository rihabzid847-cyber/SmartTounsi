// حفظ و استرجاع الثيم
document.addEventListener("DOMContentLoaded", function () {
    const theme = localStorage.getItem("st_theme") || "light";

    if (theme !== "light") {
        document.documentElement.setAttribute("data-theme", theme);
    }
});