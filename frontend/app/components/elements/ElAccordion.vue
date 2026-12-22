<script setup lang="ts">
const props = defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, faqs: { id: number, question: string, answer: string }[], faqSchema: boolean } }>()

if (props.content.faqSchema) {
  useHead({
    script: [{
      key: `faq-${props.content.faqs[0]?.id}`,
      type: 'application/ld+json',
      // JSON.stringify leaves closing tags intact, therefore "<" is escaped
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        'mainEntity': props.content.faqs.map((faq) => ({ '@type': 'Question', 'name': faq.question, 'acceptedAnswer': { '@type': 'Answer', 'text': faq.answer } })),
      }).replaceAll('<', String.raw`\u003c`),
    }],
  })
}
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <div class="faqs">
    <details v-for="faq in content.faqs" :key="faq.id">
      <summary><span>{{ faq.question }}</span></summary>
      <RichText :html="faq.answer" class="answer" />
    </details>
  </div>
</template>

<style scoped>
.faqs { max-width: 52rem; border-bottom: 1px solid var(--line); }
details { border-top: 1px solid var(--line); }
summary { display: grid; grid-template-columns: 1fr 1.25rem; gap: 1.5rem; align-items: center; padding-block: 1.1rem; font: 600 var(--step-1)/1.3 var(--display); cursor: pointer; list-style: none; }
summary::-webkit-details-marker { display: none; }
summary::after { content: ''; width: 1.25rem; height: 1.25rem; background: linear-gradient(currentColor 0 0) center / 100% 3px no-repeat, linear-gradient(currentColor 0 0) center / 3px 100% no-repeat; }
details[open] summary::after { background: linear-gradient(currentColor 0 0) center / 100% 3px no-repeat; }
summary:hover span { text-decoration: underline; text-underline-offset: 0.2em; }
.answer { max-width: var(--measure); padding-bottom: 1.5rem; }
</style>
