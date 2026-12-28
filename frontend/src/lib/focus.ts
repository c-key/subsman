/** Moves keyboard and screen reader focus to the heading of a newly opened view. */
export function focusHeading(node: HTMLElement) {
  node.tabIndex = -1;
  node.focus();
}
