// The OpenAPI theme draws its tab scroll arrows as empty buttons; screen readers need their names.
// The tabs render after hydration, so new arrows are labelled as they appear.
function label(root: ParentNode): void {
  root.querySelectorAll<HTMLButtonElement>('button.openapi-tabs__arrow:not([aria-label])').forEach((button) => {
    button.setAttribute('aria-label', button.classList.contains('left') ? 'Scroll tabs left' : 'Scroll tabs right');
  });
}

if (typeof window !== 'undefined') {
  new MutationObserver(() => {
    label(document);
  }).observe(document.documentElement, { childList: true, subtree: true });
}

export function onRouteDidUpdate(): void {
  label(document);
}
