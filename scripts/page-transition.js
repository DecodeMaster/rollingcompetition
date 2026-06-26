window.addEventListener("load", () => {
  if (document.body.hasAttribute("data-wait-for-splash-video")) {
    return;
  }

  document.body.classList.add("is-loaded");
});

document.addEventListener("click", (event) => {
  const link = event.target.closest("a");

  if (!link || link.target || link.hasAttribute("download")) {
    return;
  }

  const rawHref = link.getAttribute("href") || "";

  if (!rawHref || rawHref.startsWith("#")) {
    return;
  }

  const url = new URL(link.href, window.location.href);
  const samePageHash = url.pathname === window.location.pathname && url.hash;

  if (url.origin !== window.location.origin || samePageHash) {
    return;
  }

  event.preventDefault();
  document.body.classList.add("is-leaving");

  window.setTimeout(() => {
    window.location.href = url.href;
  }, 620);
});
