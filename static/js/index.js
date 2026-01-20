window.setAOS = function () {
  const elements = document.querySelectorAll("[data-aos]");
  elements.forEach((el) => {
    const rect = el.getBoundingClientRect();
    const windowHeight =
      window.innerHeight || document.documentElement.clientHeight;
    if (rect.top < windowHeight - 20 && rect.bottom > 0) {
      const delay = el.getAttribute("data-aos-delay");
      if (delay) {
        el.style.setProperty("--aos-delay", `${delay}ms`);
        if (!el.classList.contains("aos-animate")) {
          setTimeout(() => el.classList.add("aos-animate"), delay);
        }
      } else {
        el.classList.add("aos-animate");
      }
    } else {
      el.classList.remove("aos-animate");
    }
  });
};

window.onload = function () {
  setIsMobileCookie();
  window.setAOS();
  window.addEventListener("scroll", window.setAOS);
  window.addEventListener("resize", window.setAOS);
};

function setIsMobileCookie() {
  var isMobile = window.innerWidth <= 768 ? "1" : "0";
  var current = document.cookie.replace(
    /(?:(?:^|.*;\s*)isMobile\s*\=\s*([^;]*).*$)|^.*$/,
    "$1"
  );
  if (current !== isMobile) {
    document.cookie = "isMobile=" + isMobile + "; path=/";
    location.reload();
  }
}
window.addEventListener("resize", setIsMobileCookie);
