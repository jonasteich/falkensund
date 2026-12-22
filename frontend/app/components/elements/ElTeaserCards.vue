<script setup lang="ts">
import type { ImageFile, Link } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, columns: string, cards: { id: number, title: string, text: string, icon: string, image: ImageFile | null, badge: string, link: Link | null }[] } }>()
const tag = useItemHeading(() => props.content.header)
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <ul class="plain-list cards" :style="{ '--count': Number(content.columns) || 3 }">
    <li v-for="card in content.cards" :key="card.id" :class="{ linked: card.link, pictured: card.image }">
      <ResponsiveImage v-if="card.image" :image="card.image" sizes="(min-width: 62rem) 38rem, 100vw" />
      <div class="body">
        <CommodityIcon :name="card.icon" />
        <div>
          <p v-if="card.badge" class="badge">{{ card.badge }}</p>
          <component :is="tag" class="item-title"><SmartLink :to="card.link">{{ card.title }}</SmartLink></component>
          <p v-if="card.text">{{ card.text }}</p>
        </div>
      </div>
    </li>
  </ul>
</template>

<style scoped>
.cards { display: grid; gap: 2.25rem clamp(1.5rem, 3vw, 2.5rem); }
li { position: relative; }
li.linked:hover .item-title a { text-decoration-thickness: 3px; }
li.linked:hover img { filter: brightness(1.06); }
img { width: 100%; aspect-ratio: 16 / 9; object-fit: cover; object-position: 50% 60%; border-radius: 4px; margin-bottom: 1.1rem; }
.body { display: flex; gap: 1rem; }
li:not(.pictured) .body { padding-top: 1.25rem; border-top: 2px solid currentColor; height: 100%; }
.item-title a { color: inherit; }
/* The whole card is the target, the name of the link stays the title */
.item-title a::after { content: ''; position: absolute; inset: 0; }
.item-title + p { margin-top: 0.4rem; }
.badge { width: fit-content; margin-bottom: 0.4rem; padding: 0.05rem 0.6rem; background: var(--signal); color: #06292b; font-weight: 700; font-size: var(--step--1); }
@media (min-width: 40rem) { .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 62rem) { .cards { grid-template-columns: repeat(var(--count), minmax(0, 1fr)); } }
</style>
