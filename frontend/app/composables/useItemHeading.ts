/** Titles of items sit one level below the heading of their element. Without a heading they move up, so no level is skipped. */
export function useItemHeading(header: MaybeRefOrGetter<string | null | undefined>) {
  const pageTitle = inject<Ref<string | null | undefined>>('pageTitle', ref(null))
  return computed<'h2' | 'h3'>(() => (toValue(header) && toValue(header) !== pageTitle.value ? 'h3' : 'h2'))
}
